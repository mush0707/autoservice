package main

import (
	"go/ast"
	"go/parser"
	"go/token"
	"strconv"
	"strings"
	"testing"

	"autoservice/launcher/internal/update"
)

// D-AS-54: Windows' console fonts showed the Armenian lines as «?????», so every line the person reads is plain ASCII
// English — no Armenian letter, and no typographic dash, quote or ellipsis an old console font may lack.
func checkASCII(t *testing.T, name, text string) {
	t.Helper()
	for _, r := range text {
		if r > 0x7E || (r < 0x20 && r != '\n') {
			t.Errorf("%s holds %q, which a Windows console may not print: %q", name, r, text)
			return
		}
	}
}

func TestTextsArePlainASCII(t *testing.T) {
	f, err := parser.ParseFile(token.NewFileSet(), "texts.go", nil, 0)
	if err != nil {
		t.Fatal(err)
	}
	n := 0
	ast.Inspect(f, func(node ast.Node) bool {
		spec, ok := node.(*ast.ValueSpec)
		if !ok {
			return true
		}
		for i, v := range spec.Values {
			lit, ok := v.(*ast.BasicLit)
			if !ok || lit.Kind != token.STRING {
				continue
			}
			s, err := strconv.Unquote(lit.Value)
			if err != nil {
				t.Fatal(err)
			}
			checkASCII(t, spec.Names[i].Name, s)
			n++
		}
		return true
	})
	if n < 50 {
		t.Fatalf("read %d texts from texts.go, expected every one of them", n)
	}
}

func TestUpdateReasonsArePlainASCII(t *testing.T) {
	for step := update.StepFetch; step <= update.StepHealth+1; step++ { // +1: the unknown step's reason
		checkASCII(t, "the update's reason at step "+strconv.Itoa(int(step)), update.Decide(step).Reason)
	}
}

// The questions name the answers the person types; yes() takes them (and the Armenian ones, for those used to them).
func TestQuestionsSayYesNo(t *testing.T) {
	for name, q := range map[string]string{"txtWSLAsk": txtWSLAsk, "txtDockerAsk": txtDockerAsk} {
		if !strings.HasSuffix(q, "[y/n]") {
			t.Errorf("%s does not end with [y/n]: %q", name, q)
		}
	}
	if !yes("y") || yes("n") {
		t.Error("[y/n] is not what yes() reads")
	}
}
