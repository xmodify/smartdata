package rag

import (
	"context"
	"database/sql"
	"encoding/json"
	"sort"
	"strings"
	"sync"
	"time"
)

// SchemaVector is one embedded table schema / description in ai_knowledge_vectors.
type SchemaVector struct {
	ID         int64
	ModuleCode string
	Domain     string
	SourceKey  string
	Title      string
	Content    string
	EmbedModel string
	Vec        []float32
	norm       float64
}

// SchemaStore retrieves Top-K table schemas strictly scoped to a module_code + embed_model.
type SchemaStore interface {
	SearchSchemas(ctx context.Context, moduleCode, embedModel string, query []float32, topK int, minScore float64) ([]SchemaVector, error)
}

// MySQLSchemaStore reads ai_knowledge_vectors and caches them in memory per (module_code, embed_model).
type MySQLSchemaStore struct {
	DB    *sql.DB
	TTL   time.Duration
	mu    sync.Mutex
	cache map[string]*cachedSchemas
	nowFn func() time.Time
}

type cachedSchemas struct {
	items       []SchemaVector
	fingerprint string
	checkedAt   time.Time
}

// NewMySQLSchemaStore creates a schema vector store backed by SmartData MySQL.
func NewMySQLSchemaStore(db *sql.DB) *MySQLSchemaStore {
	return &MySQLSchemaStore{
		DB:    db,
		TTL:   10 * time.Second,
		cache: map[string]*cachedSchemas{},
		nowFn: time.Now,
	}
}

func (s *MySQLSchemaStore) fingerprint(ctx context.Context, moduleCode, embedModel string) (string, error) {
	q := `SELECT COUNT(*), COALESCE(MAX(id),0), COALESCE(UNIX_TIMESTAMP(MAX(updated_at)),0)
	      FROM ai_knowledge_vectors
	      WHERE module_code = ? AND embed_model = ? AND embedding IS NOT NULL`
	var n, maxID, ts int64
	if err := s.DB.QueryRowContext(ctx, q, moduleCode, embedModel).Scan(&n, &maxID, &ts); err != nil {
		return "", err
	}
	return strings.Join([]string{itoa(n), itoa(maxID), itoa(ts)}, "/"), nil
}

func (s *MySQLSchemaStore) load(ctx context.Context, moduleCode, embedModel string) ([]SchemaVector, error) {
	q := `SELECT id, module_code, domain, source_key, title, content, embed_model, embedding
	      FROM ai_knowledge_vectors
	      WHERE module_code = ? AND embed_model = ? AND embedding IS NOT NULL
	      ORDER BY id`
	rows, err := s.DB.QueryContext(ctx, q, moduleCode, embedModel)
	if err != nil {
		return nil, err
	}
	defer rows.Close()
	var out []SchemaVector
	for rows.Next() {
		var sv SchemaVector
		var emb []byte
		if err := rows.Scan(&sv.ID, &sv.ModuleCode, &sv.Domain, &sv.SourceKey, &sv.Title, &sv.Content, &sv.EmbedModel, &emb); err != nil {
			return nil, err
		}
		if err := json.Unmarshal(emb, &sv.Vec); err != nil || len(sv.Vec) == 0 {
			continue
		}
		sv.norm = norm(sv.Vec)
		out = append(out, sv)
	}
	return out, rows.Err()
}

// SearchSchemas returns Top-K most relevant schemas for the module (strictly isolated by module_code + embed_model).
func (s *MySQLSchemaStore) SearchSchemas(ctx context.Context, moduleCode, embedModel string, query []float32, topK int, minScore float64) ([]SchemaVector, error) {
	if s == nil || s.DB == nil || moduleCode == "" || embedModel == "" || len(query) == 0 {
		return nil, nil
	}
	key := moduleCode + "::" + embedModel
	s.mu.Lock()
	c := s.cache[key]
	s.mu.Unlock()

	if c == nil || s.nowFn().Sub(c.checkedAt) >= s.TTL {
		fp, err := s.fingerprint(ctx, moduleCode, embedModel)
		if err != nil {
			// Table may not exist yet before upgrade — degrade gracefully so fallback schema context still works.
			if strings.Contains(strings.ToLower(err.Error()), "doesn't exist") || strings.Contains(strings.ToLower(err.Error()), "no such table") {
				return nil, nil
			}
			return nil, err
		}
		if c == nil || c.fingerprint != fp {
			items, err := s.load(ctx, moduleCode, embedModel)
			if err != nil {
				return nil, err
			}
			c = &cachedSchemas{items: items, fingerprint: fp}
		}
		c.checkedAt = s.nowFn()
		s.mu.Lock()
		s.cache[key] = c
		s.mu.Unlock()
	}

	qn := norm(query)
	if qn == 0 || len(c.items) == 0 {
		return nil, nil
	}

	type scored struct {
		item  SchemaVector
		score float64
	}
	var ranked []scored
	for _, it := range c.items {
		if len(it.Vec) != len(query) || it.norm == 0 {
			continue
		}
		var dot float64
		for i := range query {
			dot += float64(query[i]) * float64(it.Vec[i])
		}
		sc := dot / (qn * it.norm)
		if sc >= minScore {
			ranked = append(ranked, scored{item: it, score: sc})
		}
	}
	sort.SliceStable(ranked, func(i, j int) bool { return ranked[i].score > ranked[j].score })
	if topK > 0 && len(ranked) > topK {
		ranked = ranked[:topK]
	}
	out := make([]SchemaVector, len(ranked))
	for i, r := range ranked {
		out[i] = r.item
	}
	return out, nil
}
