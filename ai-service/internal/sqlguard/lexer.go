package sqlguard

import (
	"errors"
	"strings"
	"unicode"
)

// Token kinds produced by Tokenize.
const (
	KindIdent = iota
	KindNumber
	KindSym
)

// Token is one lexical unit of masked SQL.
type Token struct {
	Text  string
	Kind  int
	Depth int    // parenthesis depth (the "(" / ")" tokens carry the outer depth)
	Func  string // upper-cased word before the innermost enclosing "("
}

func (t Token) isWord(w string) bool {
	return t.Kind == KindIdent && strings.EqualFold(t.Text, w)
}

// Sanitize removes comments that are outside string literals so that the text that is validated is
// exactly the text that is executed. MySQL executable comments (/*! ... */) are rejected.
func Sanitize(sql string) (string, error) {
	var b strings.Builder
	rs := []rune(sql)
	n := len(rs)
	for i := 0; i < n; {
		c := rs[i]
		switch {
		case c == '\'' || c == '"' || c == '`':
			end, err := scanQuoted(rs, i)
			if err != nil {
				return "", err
			}
			b.WriteString(string(rs[i:end]))
			i = end
		case c == '/' && i+1 < n && rs[i+1] == '*':
			if i+2 < n && rs[i+2] == '!' {
				return "", errors.New("ไม่อนุญาตคอมเมนต์แบบ /*! ... */ ในคำสั่ง SQL")
			}
			j := i + 2
			for j+1 < n && !(rs[j] == '*' && rs[j+1] == '/') {
				j++
			}
			if j+1 >= n {
				return "", errors.New("คอมเมนต์ /* ... */ ไม่ปิด")
			}
			b.WriteByte(' ')
			i = j + 2
		case c == '#':
			for i < n && rs[i] != '\n' {
				i++
			}
			b.WriteByte(' ')
		case c == '-' && i+1 < n && rs[i+1] == '-' && (i+2 >= n || unicode.IsSpace(rs[i+2])):
			for i < n && rs[i] != '\n' {
				i++
			}
			b.WriteByte(' ')
		default:
			b.WriteRune(c)
			i++
		}
	}
	return strings.TrimSpace(b.String()), nil
}

// scanQuoted returns the index just after the quoted section that starts at rs[start].
func scanQuoted(rs []rune, start int) (int, error) {
	q := rs[start]
	for i := start + 1; i < len(rs); i++ {
		switch {
		case rs[i] == '\\' && q != '`':
			i++
		case rs[i] == q:
			if i+1 < len(rs) && rs[i+1] == q { // doubled quote = escaped quote
				i++
				continue
			}
			return i + 1, nil
		}
	}
	return 0, errors.New("เครื่องหมายอัญประกาศในคำสั่ง SQL ไม่ปิด")
}

// MaskLiterals replaces the content of '...' and "..." literals by empty literals (keeps backtick identifiers).
func MaskLiterals(sql string) string {
	var b strings.Builder
	rs := []rune(sql)
	for i := 0; i < len(rs); {
		c := rs[i]
		if c == '\'' || c == '"' {
			end, err := scanQuoted(rs, i)
			if err != nil {
				end = len(rs)
			}
			b.WriteRune(c)
			b.WriteRune(c)
			i = end
			continue
		}
		if c == '`' {
			end, err := scanQuoted(rs, i)
			if err != nil {
				end = len(rs)
			}
			b.WriteString(string(rs[i:end]))
			i = end
			continue
		}
		b.WriteRune(c)
		i++
	}
	return b.String()
}

func isIdentStart(r rune) bool { return r == '_' || unicode.IsLetter(r) }
func isIdentPart(r rune) bool {
	return r == '_' || r == '$' || unicode.IsLetter(r) || unicode.IsDigit(r)
}

// Tokenize splits masked SQL into words, numbers and symbols and tracks parenthesis depth.
func Tokenize(masked string) []Token {
	var out []Token
	rs := []rune(masked)
	depth := 0
	var funcs []string // innermost enclosing function names
	prevWord := ""
	for i := 0; i < len(rs); {
		c := rs[i]
		switch {
		case unicode.IsSpace(c):
			i++
		case c == '`':
			end := i + 1
			for end < len(rs) && rs[end] != '`' {
				end++
			}
			name := string(rs[i+1 : end])
			out = append(out, Token{Text: name, Kind: KindIdent, Depth: depth, Func: top(funcs)})
			prevWord = strings.ToUpper(name)
			i = end + 1
		case c == '\'' || c == '"':
			end, err := scanQuoted(rs, i)
			if err != nil {
				end = len(rs)
			}
			out = append(out, Token{Text: "''", Kind: KindNumber, Depth: depth, Func: top(funcs)})
			prevWord = ""
			i = end
		case isIdentStart(c):
			j := i
			for j < len(rs) && isIdentPart(rs[j]) {
				j++
			}
			w := string(rs[i:j])
			out = append(out, Token{Text: w, Kind: KindIdent, Depth: depth, Func: top(funcs)})
			prevWord = strings.ToUpper(w)
			i = j
		case unicode.IsDigit(c):
			j := i
			for j < len(rs) && (unicode.IsDigit(rs[j]) || rs[j] == '.') {
				j++
			}
			out = append(out, Token{Text: string(rs[i:j]), Kind: KindNumber, Depth: depth, Func: top(funcs)})
			prevWord = ""
			i = j
		default:
			switch c {
			case '(':
				out = append(out, Token{Text: "(", Kind: KindSym, Depth: depth, Func: top(funcs)})
				funcs = append(funcs, prevWord)
				depth++
			case ')':
				if depth > 0 {
					depth--
				}
				if len(funcs) > 0 {
					funcs = funcs[:len(funcs)-1]
				}
				out = append(out, Token{Text: ")", Kind: KindSym, Depth: depth, Func: top(funcs)})
			default:
				out = append(out, Token{Text: string(c), Kind: KindSym, Depth: depth, Func: top(funcs)})
			}
			prevWord = ""
			i++
		}
	}
	return out
}

func top(s []string) string {
	if len(s) == 0 {
		return ""
	}
	return s[len(s)-1]
}
