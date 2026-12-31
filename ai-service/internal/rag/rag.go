// Package rag searches the hospital knowledge base (ai_knowledge_chunks) by cosine similarity.
// Scope is enforced here: a module only sees its own documents plus the shared 'global' ones.
package rag

import (
	"context"
	"database/sql"
	"encoding/json"
	"math"
	"sort"
	"strings"
	"sync"
	"time"
)

// Chunk is one embedded piece of a document.
type Chunk struct {
	ID    int64
	DocID int64
	Index int
	Text  string
	Page  *int
	Title string
	Vec   []float32
	norm  float64
}

// Match is a chunk with its similarity score.
type Match struct {
	Chunk Chunk
	Score float64
}

// Store provides the chunks visible to a scope.
type Store interface {
	Chunks(ctx context.Context, scope []string, docID *int64) ([]Chunk, error)
	Has(ctx context.Context, scope []string) (bool, error)
}

// Scope returns the document scopes a module may search: 'global' plus the module itself when the user may use it.
// allowed == nil means "no RBAC list supplied" (the module is trusted).
func Scope(moduleCode string, allowed []string) []string {
	scope := []string{"global"}
	if moduleCode == "" || moduleCode == "global" {
		return scope
	}
	if allowed != nil {
		ok := false
		for _, a := range allowed {
			if a == moduleCode {
				ok = true
				break
			}
		}
		if !ok {
			return scope
		}
	}
	return append(scope, moduleCode)
}

func norm(v []float32) float64 {
	var s float64
	for _, x := range v {
		s += float64(x) * float64(x)
	}
	return math.Sqrt(s)
}

// Cosine returns the cosine similarity of two equal-length vectors (0 when undefined).
func Cosine(a, b []float32) float64 {
	if len(a) != len(b) || len(a) == 0 {
		return 0
	}
	var dot float64
	for i := range a {
		dot += float64(a[i]) * float64(b[i])
	}
	na, nb := norm(a), norm(b)
	if na == 0 || nb == 0 {
		return 0
	}
	return dot / (na * nb)
}

// TopK ranks chunks by similarity to query, keeps those >= minScore and returns at most topK.
// Chunks embedded with a model of another dimension are skipped.
func TopK(query []float32, chunks []Chunk, topK int, minScore float64) []Match {
	return TopKHybrid("", query, chunks, topK, minScore)
}

// TopKHybrid blends cosine similarity with lightweight keyword matching (great for Thai codes, ICD-10, regulation numbers).
// When queryText is empty it behaves identically to TopK.
func TopKHybrid(queryText string, query []float32, chunks []Chunk, topK int, minScore float64) []Match {
	qn := norm(query)
	terms := extractTerms(queryText)
	var out []Match
	for _, c := range chunks {
		if len(c.Vec) != len(query) || len(c.Vec) == 0 {
			continue
		}
		cn := c.norm
		if cn == 0 {
			cn = norm(c.Vec)
		}
		if qn == 0 || cn == 0 {
			continue
		}
		var dot float64
		for i := range query {
			dot += float64(query[i]) * float64(c.Vec[i])
		}
		cos := dot / (qn * cn)
		kw := keywordScore(terms, c.Title+" "+c.Text)
		score := cos
		if len(terms) > 0 && kw > 0 {
			score = 0.78*cos + 0.22*kw
		}
		if cos >= minScore || (len(terms) > 0 && kw >= 0.6 && score >= minScore*0.85) {
			out = append(out, Match{Chunk: c, Score: math.Round(score*10000) / 10000})
		}
	}
	sort.SliceStable(out, func(i, j int) bool { return out[i].Score > out[j].Score })
	if topK > 0 && len(out) > topK {
		out = out[:topK]
	}
	return out
}

func extractTerms(q string) []string {
	q = strings.ToLower(strings.TrimSpace(q))
	if q == "" {
		return nil
	}
	f := strings.FieldsFunc(q, func(r rune) bool {
		return r == ' ' || r == '\t' || r == '\n' || r == ',' || r == '?' || r == '!' || r == '(' || r == ')' || r == '/' || r == '"' || r == '\''
	})
	seen := map[string]bool{}
	var out []string
	for _, t := range f {
		if len([]rune(t)) < 2 || seen[t] {
			continue
		}
		seen[t] = true
		out = append(out, t)
	}
	return out
}

func keywordScore(terms []string, text string) float64 {
	if len(terms) == 0 {
		return 0
	}
	hay := strings.ToLower(text)
	hits := 0
	for _, t := range terms {
		if strings.Contains(hay, t) {
			hits++
		}
	}
	return float64(hits) / float64(len(terms))
}

// MySQLStore reads chunks from the SmartData database (read-only) and caches them per scope.
type MySQLStore struct {
	DB    *sql.DB
	TTL   time.Duration // how often the cache fingerprint is re-checked
	mu    sync.Mutex
	cache map[string]*cached
	nowFn func() time.Time
}

type cached struct {
	chunks      []Chunk
	fingerprint string
	checkedAt   time.Time
}

// NewMySQLStore creates a store with a 5 second fingerprint re-check interval.
func NewMySQLStore(db *sql.DB) *MySQLStore {
	return &MySQLStore{DB: db, TTL: 5 * time.Second, cache: map[string]*cached{}, nowFn: time.Now}
}

func scopeKey(scope []string) string {
	s := append([]string(nil), scope...)
	sort.Strings(s)
	return strings.Join(s, ",")
}

func placeholders(n int) string { return strings.TrimSuffix(strings.Repeat("?,", n), ",") }

func args(scope []string) []any {
	a := make([]any, len(scope))
	for i, s := range scope {
		a[i] = s
	}
	return a
}

const scopeWhere = `c.embedding IS NOT NULL AND (d.module_code IN (%s) OR d.module_code IS NULL)`

func (s *MySQLStore) fingerprint(ctx context.Context, scope []string) (string, int64, error) {
	q := `SELECT COUNT(*), COALESCE(MAX(c.id),0), COALESCE(UNIX_TIMESTAMP(MAX(c.updated_at)),0), COALESCE(UNIX_TIMESTAMP(MAX(d.updated_at)),0)
	      FROM ai_knowledge_chunks c JOIN ai_knowledge_docs d ON d.id = c.doc_id WHERE ` + strings.Replace(scopeWhere, "%s", placeholders(len(scope)), 1)
	var n, maxID, cu, du int64
	if err := s.DB.QueryRowContext(ctx, q, args(scope)...).Scan(&n, &maxID, &cu, &du); err != nil {
		return "", 0, err
	}
	return strings.Join([]string{itoa(n), itoa(maxID), itoa(cu), itoa(du)}, "/"), n, nil
}

func itoa(n int64) string { b, _ := json.Marshal(n); return string(b) }

// Has reports whether the scope has at least one embedded chunk (so a question is worth embedding).
func (s *MySQLStore) Has(ctx context.Context, scope []string) (bool, error) {
	_, n, err := s.fingerprint(ctx, scope)
	return n > 0, err
}

// Chunks returns the embedded chunks of the scope (optionally one document), loading and caching them.
func (s *MySQLStore) Chunks(ctx context.Context, scope []string, docID *int64) ([]Chunk, error) {
	key := scopeKey(scope)
	s.mu.Lock()
	c := s.cache[key]
	s.mu.Unlock()

	if c == nil || s.nowFn().Sub(c.checkedAt) >= s.TTL {
		fp, _, err := s.fingerprint(ctx, scope)
		if err != nil {
			return nil, err
		}
		if c == nil || c.fingerprint != fp {
			chunks, err := s.load(ctx, scope)
			if err != nil {
				return nil, err
			}
			c = &cached{chunks: chunks, fingerprint: fp}
		}
		c.checkedAt = s.nowFn()
		s.mu.Lock()
		s.cache[key] = c
		s.mu.Unlock()
	}

	if docID == nil {
		return c.chunks, nil
	}
	var out []Chunk
	for _, ch := range c.chunks {
		if ch.DocID == *docID {
			out = append(out, ch)
		}
	}
	return out, nil
}

func (s *MySQLStore) load(ctx context.Context, scope []string) ([]Chunk, error) {
	q := `SELECT c.id, c.doc_id, c.chunk_index, c.content, c.embedding, c.page_number, d.title
	      FROM ai_knowledge_chunks c JOIN ai_knowledge_docs d ON d.id = c.doc_id WHERE ` +
		strings.Replace(scopeWhere, "%s", placeholders(len(scope)), 1) + ` ORDER BY c.id`
	rows, err := s.DB.QueryContext(ctx, q, args(scope)...)
	if err != nil {
		return nil, err
	}
	defer rows.Close()
	var out []Chunk
	for rows.Next() {
		var ch Chunk
		var emb []byte
		var page sql.NullInt64
		if err := rows.Scan(&ch.ID, &ch.DocID, &ch.Index, &ch.Text, &emb, &page, &ch.Title); err != nil {
			return nil, err
		}
		if err := json.Unmarshal(emb, &ch.Vec); err != nil || len(ch.Vec) == 0 {
			continue // unreadable embedding: skip, never fail the whole search
		}
		ch.norm = norm(ch.Vec)
		if page.Valid {
			p := int(page.Int64)
			ch.Page = &p
		}
		out = append(out, ch)
	}
	return out, rows.Err()
}
