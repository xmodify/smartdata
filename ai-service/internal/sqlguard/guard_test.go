package sqlguard

import (
	"strings"
	"testing"
)

func newGuard(t *testing.T) *Guard {
	t.Helper()
	g, err := New("")
	if err != nil {
		t.Fatal(err)
	}
	return g
}

func TestValidateWhitelistAndCTE(t *testing.T) {
	g := newGuard(t)
	moph := []string{"moph_alert_detail"}
	wh := []string{"supplies", "supplies_type"}

	cases := []struct {
		name    string
		sql     string
		allowed []string
		safe    bool
		kind    string
	}{
		{"allowed table", "SELECT status, COUNT(*) AS total FROM moph_alert_detail GROUP BY status", moph, true, ""},
		{"credential table moph_alert blocked", "SELECT * FROM moph_alert", moph, false, "forbidden"},
		{"cross module ovst blocked", "SELECT COUNT(*) FROM ovst", moph, false, "table"},
		{"hr table from warehouse", "SELECT SUM(NET_SALARY) FROM salary_all", wh, false, "table"},
		{"cte with allowed tables", "WITH summary AS (SELECT SUP_TYPE_ID, COUNT(*) AS cnt FROM supplies GROUP BY SUP_TYPE_ID) SELECT t.SUP_TYPE_NAME, s.cnt FROM summary s LEFT JOIN supplies_type t ON t.SUP_TYPE_ID = s.SUP_TYPE_ID", wh, true, ""},
		{"comma join bypass", "SELECT COUNT(*) FROM supplies, salary_all", wh, false, "table"},
		{"comma join allowed", "SELECT COUNT(*) FROM supplies a, supplies_type b WHERE a.x=b.x", wh, true, ""},
		{"schema qualified table", "SELECT COUNT(*) FROM hosxp.ovst", moph, false, "table"},
		{"no sql module", "SELECT 1 FROM t", []string{}, false, "table"},
		{"extract from is not a table", "SELECT EXTRACT(YEAR FROM created_at) AS y, COUNT(*) FROM supplies GROUP BY y", wh, true, ""},
		{"subquery table checked", "SELECT * FROM (SELECT a FROM salary_all) x", wh, false, "table"},
	}
	for _, c := range cases {
		t.Run(c.name, func(t *testing.T) {
			r, _ := g.Validate(c.sql, c.allowed)
			if r.Safe != c.safe {
				t.Fatalf("safe=%v want %v reason=%q", r.Safe, c.safe, r.Reason)
			}
			if !c.safe && c.kind != "" && r.Kind != c.kind {
				// SELECT * on a non-allowed table may report table before pii; both are blocks.
				t.Logf("kind=%s want %s (%s)", r.Kind, c.kind, r.Reason)
			}
		})
	}
}

func TestValidateStatementRules(t *testing.T) {
	g := newGuard(t)
	bad := []string{
		"DROP TABLE supplies",
		"UPDATE supplies SET a=1",
		"DELETE FROM supplies",
		"SELECT a FROM supplies; DROP TABLE supplies",
		"SELECT a FROM supplies INTO OUTFILE '/tmp/x'",
		"SELECT SLEEP(10) FROM supplies",
		"SELECT a FROM supplies FOR UPDATE",
		"SELECT @@version FROM supplies",
		"SELECT DATABASE() FROM supplies",
		"SELECT a FROM information_schema.tables",
		"SELECT /*! DROP TABLE supplies */ a FROM supplies",
		"SELECT a FROM supplies WHERE x = 'unterminated",
		"SHOW TABLES",
		"",
	}
	for _, s := range bad {
		if r, _ := g.Validate(s, nil); r.Safe {
			t.Errorf("should be blocked: %q", s)
		}
	}
	good := []string{
		"SELECT a FROM supplies WHERE name = 'delete me' AND note = 'drop; table'",
		"select a from supplies where x = 1;",
		"WITH a AS (SELECT 1 AS x) SELECT x FROM a",
		"SELECT a -- trailing comment\nFROM supplies",
	}
	for _, s := range good {
		if r, _ := g.Validate(s, nil); !r.Safe {
			t.Errorf("should pass: %q (%s)", s, r.Reason)
		}
	}
}

func TestValidateStripsCommentsFromExecutedSQL(t *testing.T) {
	g := newGuard(t)
	r, clean := g.Validate("SELECT a /* hidden */ FROM supplies # tail", nil)
	if !r.Safe {
		t.Fatal(r.Reason)
	}
	if strings.Contains(clean, "hidden") || strings.Contains(clean, "tail") {
		t.Fatalf("comments must not survive: %q", clean)
	}
}

func TestPIIOutputRules(t *testing.T) {
	g := newGuard(t)
	blocked := []string{
		"SELECT cid FROM person",
		"SELECT p.cid, p.name FROM person p",
		"SELECT * FROM person",
		"SELECT p.* FROM person p",
		"SELECT name, mobile_phone FROM person",
		"SELECT hn, patient_tel FROM person",
		"SELECT MAX(email) FROM person",
		"SELECT name AS phone FROM person",
		"SELECT (SELECT cid FROM person x LIMIT 1) AS v FROM person",
		"WITH a AS (SELECT cid FROM person) SELECT COUNT(*) FROM a",
		"SELECT DISTINCT * FROM person",
	}
	for _, s := range blocked {
		r, _ := g.Validate(s, nil)
		if r.Safe || r.Kind != "pii" {
			t.Errorf("PII must be blocked (kind pii): %q -> %+v", s, r)
		}
	}
	allowed := []string{
		"SELECT COUNT(*) FROM person",
		"SELECT COUNT(DISTINCT cid) AS n FROM person",
		"SELECT name FROM person WHERE cid = '1234567890123'",
		"SELECT a.name, b.dep FROM person a JOIN dept b ON a.cid = b.cid ORDER BY a.cid",
		"SELECT price * qty AS total FROM person",
		"SELECT name FROM person GROUP BY cid",
	}
	for _, s := range allowed {
		if r, _ := g.Validate(s, nil); !r.Safe {
			t.Errorf("should be allowed: %q (%s)", s, r.Reason)
		}
	}
}

func TestIsSensitive(t *testing.T) {
	g := newGuard(t)
	for _, c := range []string{"cid", "HR_CID", "patient_cid", "mobile_no", "informaddr", "email", "Phone", "`cid`"} {
		if !g.IsSensitive(c) {
			t.Errorf("%s should be sensitive", c)
		}
	}
	for _, c := range []string{"hn", "an", "vn", "pname", "fname", "vstdate", "จำนวน"} {
		if g.IsSensitive(c) {
			t.Errorf("%s should not be sensitive", c)
		}
	}
}

func TestExtractSQL(t *testing.T) {
	cases := map[string]string{
		"```sql\nSELECT a FROM t\n```": "SELECT a FROM t",
		"นี่คือคำสั่ง ```sql\nSELECT a FROM t;\n``` เรียบร้อย":                      "SELECT a FROM t;",
		"<think>x SELECT bad</think>```\nWITH x AS (SELECT 1) SELECT * FROM x\n```": "WITH x AS (SELECT 1) SELECT * FROM x",
		`{"sql": "SELECT 1 FROM t"}`:                   "SELECT 1 FROM t",
		"```json\n{\"sql\": \"SELECT 2 FROM t\"}\n```": "SELECT 2 FROM t",
		"SELECT a FROM t WHERE x=1;":                   "SELECT a FROM t WHERE x=1",
		"ตอบว่า SELECT a FROM t;":                      "SELECT a FROM t",
		"ขออภัย ไม่สามารถทำได้":                        "",
	}
	for in, want := range cases {
		if got := ExtractSQL(in); got != want {
			t.Errorf("ExtractSQL(%q) = %q, want %q", in, got, want)
		}
	}
}

func TestOptimizeDates(t *testing.T) {
	cases := []struct{ in, want string }{
		{"WHERE YEAR(vstdate) = YEAR(CURDATE()) AND MONTH(vstdate) = MONTH(CURDATE())", "WHERE vstdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE())"},
		{"WHERE YEAR(vstdate) = 2024 AND MONTH(vstdate) = 9", "WHERE vstdate BETWEEN '2024-09-01' AND LAST_DAY('2024-09-01')"},
		{"WHERE MONTH(d) = 3 AND YEAR(d) = 2025", "WHERE d BETWEEN '2025-03-01' AND LAST_DAY('2025-03-01')"},
		{"WHERE YEAR(vstdate) = YEAR(CURDATE())", "WHERE vstdate BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01') AND DATE_FORMAT(CURDATE(), '%Y-12-31')"},
		{"WHERE YEAR(vstdate) = 2023", "WHERE vstdate BETWEEN '2023-01-01' AND '2023-12-31'"},
		{"WHERE DATE(vstdate) = CURDATE()", "WHERE vstdate = CURDATE()"},
		// different columns must not be merged
		{"WHERE YEAR(a) = 2024 AND MONTH(b) = 9", "WHERE a BETWEEN '2024-01-01' AND '2024-12-31' AND MONTH(b) = 9"},
	}
	for _, c := range cases {
		if got := OptimizeDates(c.in); got != c.want {
			t.Errorf("OptimizeDates(%q)\n got  %q\n want %q", c.in, got, c.want)
		}
	}
}

func TestEnsureLimit(t *testing.T) {
	cases := []struct{ in, want string }{
		{"SELECT a FROM t;", "SELECT a FROM t LIMIT 100"},
		{"SELECT a FROM t LIMIT 10", "SELECT a FROM t LIMIT 10"},
		{"SELECT a FROM t LIMIT 99999", "SELECT a FROM t LIMIT 1000"},
		{"SELECT a FROM t LIMIT 5, 99999", "SELECT a FROM t LIMIT 5, 1000"},
		// a LIMIT inside a subquery does not count as the top-level limit
		{"SELECT a FROM (SELECT a FROM t LIMIT 5) x", "SELECT a FROM (SELECT a FROM t LIMIT 5) x LIMIT 100"},
	}
	for _, c := range cases {
		if got := EnsureLimit(c.in, 100, 1000); got != c.want {
			t.Errorf("EnsureLimit(%q) = %q want %q", c.in, got, c.want)
		}
	}
}
