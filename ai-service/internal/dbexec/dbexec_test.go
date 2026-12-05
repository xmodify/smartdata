package dbexec

import (
	"context"
	"errors"
	"testing"
)

func TestConvert(t *testing.T) {
	cases := []struct {
		typ  string
		raw  string
		want any
	}{
		{"INT", "42", int64(42)},
		{"BIGINT", "-7", int64(-7)},
		{"UNSIGNED BIGINT", "18446744073709551615", uint64(18446744073709551615)},
		{"DECIMAL", "1234.50", "1234.50"},
		{"DOUBLE", "1.5", 1.5},
		{"VARCHAR", "สวัสดี", "สวัสดี"},
		{"DATE", "2026-12-05", "2026-12-05"},
		{"INT", "notanumber", "notanumber"},
	}
	for _, c := range cases {
		if got := convert(c.typ, []byte(c.raw)); got != c.want {
			t.Errorf("convert(%s,%q)=%#v want %#v", c.typ, c.raw, got, c.want)
		}
	}
	if convert("INT", nil) != nil {
		t.Fatal("NULL must stay nil")
	}
}

func TestUniqueKeys(t *testing.T) {
	got := uniqueKeys([]string{"a", "b", "a", "a"})
	want := []string{"a", "b", "a_2", "a_3"}
	for i := range want {
		if got[i] != want[i] {
			t.Fatalf("got %v want %v", got, want)
		}
	}
}

func TestClassifyTimeouts(t *testing.T) {
	for _, m := range []string{"Error 1969: Query execution was interrupted (max_statement_time exceeded)", "Error 3024: max_execution_time exceeded", "context deadline exceeded"} {
		if err := classify(errors.New(m)); !errors.Is(err, ErrTimeout) {
			t.Errorf("%q must classify as timeout", m)
		}
	}
	if err := classify(errors.New("Error 1064: syntax error")); errors.Is(err, ErrTimeout) {
		t.Error("syntax error is not a timeout")
	}
	if classify(nil) != nil {
		t.Error("nil stays nil")
	}
	if !errors.Is(classify(context.DeadlineExceeded), ErrTimeout) {
		t.Error("deadline is a timeout")
	}
}

func TestUnknownConnection(t *testing.T) {
	p, err := Open(map[string]string{"hosxp": ""}, 2)
	if err != nil {
		t.Fatal(err)
	}
	if _, _, err := p.Query(context.Background(), "hosxp", "SELECT 1", 1, 10); !errors.Is(err, ErrUnknownConnection) {
		t.Fatalf("err=%v", err)
	}
}
