package envfile

import (
	"bytes"
	"encoding/base64"
	"os"
	"path/filepath"
	"regexp"
	"runtime"
	"strings"
	"testing"
)

func TestEnsureWritesFreshSecrets(t *testing.T) {
	dir := t.TempDir()
	a, b := filepath.Join(dir, "a.env"), filepath.Join(dir, "b.env")
	for _, p := range []string{a, b} {
		created, err := Ensure(p, nil)
		if err != nil || !created {
			t.Fatalf("Ensure(%s) = %v, %v; want created", p, created, err)
		}
	}
	ea, _ := Read(a)
	eb, _ := Read(b)

	key, err := base64.StdEncoding.DecodeString(strings.TrimPrefix(ea["APP_KEY"], "base64:"))
	if !strings.HasPrefix(ea["APP_KEY"], "base64:") || err != nil || len(key) != 32 {
		t.Fatalf("APP_KEY %q is not base64 of 32 bytes", ea["APP_KEY"])
	}
	if !regexp.MustCompile(`^[0-9a-f]{48}$`).MatchString(ea["DB_PASSWORD"]) {
		t.Fatalf("DB_PASSWORD %q is not 48 hex digits", ea["DB_PASSWORD"])
	}
	if ea["APP_KEY"] == eb["APP_KEY"] || ea["DB_PASSWORD"] == eb["DB_PASSWORD"] {
		t.Fatal("two installs got the same secrets")
	}
	for k, want := range map[string]string{"APP_ENV": "production", "APP_DEBUG": "false", "DB_HOST": "db", "APP_LOCALE": "hy", "APP_PORT": "8000", "APP_BIND": "127.0.0.1"} {
		if ea[k] != want {
			t.Errorf("%s = %q, want %q", k, ea[k], want)
		}
	}
	if runtime.GOOS != "windows" {
		if st, _ := os.Stat(a); st.Mode().Perm() != 0o600 {
			t.Errorf("mode %v, want 0600", st.Mode().Perm())
		}
	}
}

func TestEnsureNeverOverwrites(t *testing.T) {
	p := filepath.Join(t.TempDir(), ".env")
	if err := os.WriteFile(p, []byte("DB_PASSWORD=kept\n"), 0o600); err != nil {
		t.Fatal(err)
	}
	created, err := Ensure(p, nil)
	if err != nil || created {
		t.Fatalf("Ensure on an existing file = %v, %v; want untouched", created, err)
	}
	got, _ := os.ReadFile(p)
	if string(got) != "DB_PASSWORD=kept\n" {
		t.Fatalf("file changed: %q", got)
	}
}

func TestEnsureFailsWithoutRandomness(t *testing.T) {
	p := filepath.Join(t.TempDir(), ".env")
	if _, err := Ensure(p, bytes.NewReader([]byte{1, 2, 3})); err == nil {
		t.Fatal("short randomness accepted")
	}
	if _, err := os.Stat(p); err == nil {
		t.Fatal("a file was left behind")
	}
}

func TestReadQuotesAndComments(t *testing.T) {
	p := filepath.Join(t.TempDir(), ".env")
	os.WriteFile(p, []byte("# c\nA=\"x y\"\nB='z'\n\nC=1=2\nbad\n"), 0o600)
	got, err := Read(p)
	if err != nil {
		t.Fatal(err)
	}
	if got["A"] != "x y" || got["B"] != "z" || got["C"] != "1=2" || len(got) != 3 {
		t.Fatalf("Read = %v", got)
	}
}
