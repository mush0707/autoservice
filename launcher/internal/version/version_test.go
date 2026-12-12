package version

import (
	"os"
	"path/filepath"
	"testing"
)

const sha = "9d3976f0123456789abcdef0123456789abcdef0"

func TestLabelRoundTrip(t *testing.T) {
	v := Version{Number: 204, Commit: sha}
	if v.String() != "r204-9d3976f" {
		t.Fatalf("String = %q", v.String())
	}
	p, err := Parse(v.String())
	if err != nil || p.Number != 204 || !Same(p, v) {
		t.Fatalf("Parse = %+v, %v", p, err)
	}
	for _, bad := range []string{"", "204-9d3976f", "r-9d3976f", "r12-XYZ1234", "r12-9d3", "v1.2.3"} {
		if _, err := Parse(bad); err == nil {
			t.Errorf("Parse(%q) accepted", bad)
		}
	}
	if (Version{}).Tag() != "local" || v.Tag() != "r204-9d3976f" {
		t.Error("Tag")
	}
	if (Version{}).String() != "unknown" {
		t.Error("zero version label")
	}
}

func TestNewer(t *testing.T) {
	cur := Version{Number: 204, Commit: sha}
	cases := []struct {
		name   string
		latest Version
		want   bool
	}{
		{"higher number", Version{Number: 205, Commit: "aaaaaaa"}, true},
		{"same commit", Version{Number: 204, Commit: "9d3976f"}, false},
		{"same number, other commit (main rewritten)", Version{Number: 204, Commit: "bbbbbbb"}, false},
		{"older", Version{Number: 190, Commit: "ccccccc"}, false},
		{"trennity knows none", Version{}, false},
	}
	for _, c := range cases {
		if got := Newer(c.latest, cur); got != c.want {
			t.Errorf("%s: Newer = %v, want %v", c.name, got, c.want)
		}
	}
	if !Newer(Version{Number: 1, Commit: "abcdef1"}, Version{}) {
		t.Error("an unknown current version must be behind")
	}
}

func TestSame(t *testing.T) {
	if !Same(Version{Commit: sha}, Version{Commit: "9d3976f"}) || Same(Version{Commit: sha}, Version{Commit: "9d3976e"}) || Same(Version{}, Version{}) {
		t.Fatal("Same")
	}
}

func TestReadRevision(t *testing.T) {
	dir := t.TempDir()
	good := filepath.Join(dir, "good")
	os.WriteFile(good, []byte(sha+" 204\n"), 0o644)
	v, err := ReadRevision(good)
	if err != nil || v.Number != 204 || v.Commit != sha {
		t.Fatalf("ReadRevision = %+v, %v", v, err)
	}
	for i, body := range []string{"", sha, sha + " x", "abc 12", sha + " 0", sha + " 1 2"} {
		p := filepath.Join(dir, "bad"+string(rune('a'+i)))
		os.WriteFile(p, []byte(body), 0o644)
		if _, err := ReadRevision(p); err == nil {
			t.Errorf("ReadRevision(%q) accepted", body)
		}
	}
}
