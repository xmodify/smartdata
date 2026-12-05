// Package dbexec runs validated, read-only SQL on the hospital databases.
package dbexec

import (
	"context"
	"database/sql"
	"errors"
	"fmt"
	"strconv"
	"strings"
	"time"

	_ "github.com/go-sql-driver/mysql" // MySQL / MariaDB driver

	"smartdata/ai-service/internal/api"
)

// Runner executes a SELECT on a named connection (mysql | hosxp | backoffice).
type Runner interface {
	Query(ctx context.Context, conn, query string, timeout time.Duration, maxRows int) ([]string, []api.Row, error)
}

// ErrUnknownConnection is returned for a connection name that has no pool.
var ErrUnknownConnection = errors.New("ไม่พบการเชื่อมต่อฐานข้อมูลที่ร้องขอ")

// ErrTimeout marks a query that was cut off by the statement time limit.
var ErrTimeout = errors.New("query timeout")

// Pools holds one connection pool per database.
type Pools struct {
	dbs map[string]*sql.DB
}

// Open creates the pools from DSNs. An empty DSN means "not configured".
func Open(dsns map[string]string, maxConns int) (*Pools, error) {
	p := &Pools{dbs: map[string]*sql.DB{}}
	for name, dsn := range dsns {
		if strings.TrimSpace(dsn) == "" {
			continue
		}
		db, err := sql.Open("mysql", dsn)
		if err != nil {
			return nil, fmt.Errorf("%s: %w", name, err)
		}
		db.SetMaxOpenConns(maxConns)
		db.SetMaxIdleConns(maxConns / 2)
		db.SetConnMaxLifetime(5 * time.Minute)
		p.dbs[name] = db
	}
	return p, nil
}

// DB returns the pool of a connection (nil when not configured).
func (p *Pools) DB(name string) *sql.DB { return p.dbs[name] }

// Close closes all pools.
func (p *Pools) Close() {
	for _, db := range p.dbs {
		_ = db.Close()
	}
}

// Ping checks every configured pool.
func (p *Pools) Ping(ctx context.Context) map[string]error {
	out := map[string]error{}
	for name, db := range p.dbs {
		c, cancel := context.WithTimeout(ctx, 3*time.Second)
		out[name] = db.PingContext(c)
		cancel()
	}
	return out
}

// Query runs query inside a READ ONLY transaction with a statement time limit.
func (p *Pools) Query(ctx context.Context, conn, query string, timeout time.Duration, maxRows int) ([]string, []api.Row, error) {
	db := p.dbs[conn]
	if db == nil {
		return nil, nil, ErrUnknownConnection
	}
	ctx, cancel := context.WithTimeout(ctx, timeout+2*time.Second)
	defer cancel()

	c, err := db.Conn(ctx)
	if err != nil {
		return nil, nil, err
	}
	defer c.Close()

	secs := int(timeout.Seconds())
	if secs < 1 {
		secs = 1
	}
	// MariaDB: max_statement_time (s); MySQL: max_execution_time (ms). Each server ignores the other, so errors are expected.
	_, _ = c.ExecContext(ctx, fmt.Sprintf("SET SESSION max_statement_time = %d", secs))
	_, _ = c.ExecContext(ctx, fmt.Sprintf("SET SESSION max_execution_time = %d", secs*1000))

	tx, err := c.BeginTx(ctx, &sql.TxOptions{ReadOnly: true})
	if err != nil {
		return nil, nil, err
	}
	defer func() { _ = tx.Rollback() }()

	rs, err := tx.QueryContext(ctx, query)
	if err != nil {
		return nil, nil, classify(err)
	}
	defer rs.Close()
	cols, rows, err := scan(rs, maxRows)
	return cols, rows, classify(err)
}

func classify(err error) error {
	if err == nil {
		return nil
	}
	m := strings.ToLower(err.Error())
	if errors.Is(err, context.DeadlineExceeded) || strings.Contains(m, "deadline exceeded") ||
		strings.Contains(m, "max_statement_time") ||
		strings.Contains(m, "max_execution_time") || strings.Contains(m, "interrupted") {
		return fmt.Errorf("%w: %v", ErrTimeout, err)
	}
	return err
}

func scan(rs *sql.Rows, maxRows int) ([]string, []api.Row, error) {
	names, err := rs.Columns()
	if err != nil {
		return nil, nil, err
	}
	types, err := rs.ColumnTypes()
	if err != nil {
		return nil, nil, err
	}
	keys := uniqueKeys(names)
	var out []api.Row
	for rs.Next() {
		raw := make([]sql.RawBytes, len(keys))
		dest := make([]any, len(keys))
		for i := range raw {
			dest[i] = &raw[i]
		}
		if err := rs.Scan(dest...); err != nil {
			return nil, nil, err
		}
		vals := make([]any, len(keys))
		for i := range raw {
			vals[i] = convert(types[i].DatabaseTypeName(), raw[i])
		}
		out = append(out, api.Row{Keys: keys, Vals: vals})
		if maxRows > 0 && len(out) >= maxRows {
			break
		}
	}
	if err := rs.Err(); err != nil {
		return nil, nil, err
	}
	return keys, out, nil
}

// uniqueKeys makes duplicate column names distinct (a, a_2, ...) so JSON objects never lose a column.
func uniqueKeys(names []string) []string {
	seen := map[string]int{}
	out := make([]string, len(names))
	for i, n := range names {
		seen[n]++
		if seen[n] > 1 {
			n = n + "_" + strconv.Itoa(seen[n])
		}
		out[i] = n
	}
	return out
}

// convert maps a text-protocol value to the Go type PHP/PDO would have produced.
func convert(dbType string, raw sql.RawBytes) any {
	if raw == nil {
		return nil
	}
	s := string(raw)
	t := strings.ToUpper(dbType)
	switch {
	case strings.Contains(t, "INT") && !strings.Contains(t, "POINT"):
		if strings.HasPrefix(t, "UNSIGNED") {
			if u, err := strconv.ParseUint(s, 10, 64); err == nil {
				return u
			}
		} else if i, err := strconv.ParseInt(s, 10, 64); err == nil {
			return i
		}
	case t == "FLOAT" || t == "DOUBLE":
		if f, err := strconv.ParseFloat(s, 64); err == nil {
			return f
		}
	}
	return s // DECIMAL, dates, text stay strings (exact values)
}
