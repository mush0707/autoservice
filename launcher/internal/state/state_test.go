package state

import (
	"os"
	"path/filepath"
	"regexp"
	"testing"

	"autoservice/launcher/internal/version"
)

func TestFirstRunAndRoundTrip(t *testing.T) {
	p := filepath.Join(t.TempDir(), StateFile)
	s, first, err := Load(p)
	if err != nil || !first || !regexp.MustCompile(`^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$`).MatchString(s.InstallID) {
		t.Fatalf("Load = %+v %v %v", s, first, err)
	}
	s.Current = version.Version{Number: 3, Commit: "abc1234"}
	s.Seeded = true
	if err := Save(p, s); err != nil {
		t.Fatal(err)
	}
	if _, err := os.Stat(p + ".tmp"); err == nil {
		t.Fatal("the temporary file stayed")
	}
	got, first, err := Load(p)
	if err != nil || first || got != s {
		t.Fatalf("reloaded %+v (first %v, %v), want %+v", got, first, err, s)
	}
}

func TestBrokenState(t *testing.T) {
	p := filepath.Join(t.TempDir(), StateFile)
	os.WriteFile(p, []byte("{"), 0o600)
	if _, _, err := Load(p); err == nil {
		t.Fatal("a broken file accepted")
	}
}

func TestConfig(t *testing.T) {
	dir := t.TempDir()
	c, err := LoadConfig(filepath.Join(dir, "none.json"))
	if err != nil || c != (Config{}) {
		t.Fatalf("missing config: %+v %v", c, err)
	}
	p := filepath.Join(dir, ConfigFile)
	os.WriteFile(p, []byte(`{"trennity_url":"https://t.example","token":"abc"}`), 0o600)
	c, err = LoadConfig(p)
	if err != nil || c.TrennityURL != "https://t.example" || c.Token != "abc" {
		t.Fatalf("config %+v %v", c, err)
	}
}

func TestAdvance(t *testing.T) {
	v1 := version.Version{Number: 1, Commit: "1111111"}
	v2 := version.Version{Number: 2, Commit: "2222222"}
	v3 := version.Version{Number: 3, Commit: "3333333"}
	s := State{Current: v1}
	if drop := s.Advance(v2); drop != "" || s.Current != v2 || s.Previous != v1 {
		t.Fatalf("first advance: drop %q, %+v", drop, s)
	}
	if drop := s.Advance(v3); drop != "r1-1111111" || s.Current != v3 || s.Previous != v2 {
		t.Fatalf("second advance: drop %q, %+v", drop, s)
	}
	// back to the previous version by hand: its image is the one running, never dropped
	if drop := s.Advance(v2); drop != "" {
		t.Fatalf("drop %q of the version now running", drop)
	}
}

// B-DEMO-8: the demo is loaded once — planned at the first start's seed, due until it is in, never again after.
func TestDemoOnce(t *testing.T) {
	p := filepath.Join(t.TempDir(), StateFile)
	s, _, _ := Load(p)
	if s.DemoDue() {
		t.Fatal("a fresh state loads the demo before its seed")
	}
	s.PlanDemo()
	s.Seeded = true
	if err := Save(p, s); err != nil {
		t.Fatal(err)
	}
	// a window closed before the demo was in: the next start still loads it
	s, _, _ = Load(p)
	if !s.DemoDue() {
		t.Fatal("the planned demo is not due after a restart")
	}
	s.DemoLoaded()
	Save(p, s)
	s, _, _ = Load(p)
	if s.DemoDue() || s.Demo != DemoDone {
		t.Fatalf("the loaded demo is due again: %+v", s)
	}
	// an install seeded before the demo existed (no «demo» in its file) never gets it
	old := filepath.Join(t.TempDir(), StateFile)
	os.WriteFile(old, []byte(`{"install_id":"x","seeded":true}`), 0o600)
	s, _, _ = Load(old)
	if s.DemoDue() {
		t.Fatal("an install seeded before the demo loads it")
	}
}
