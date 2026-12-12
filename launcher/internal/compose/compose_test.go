package compose

import (
	"context"
	"net/http"
	"net/http/httptest"
	"slices"
	"strings"
	"sync/atomic"
	"testing"
	"time"
)

func TestParsePS(t *testing.T) {
	lines := []byte(`{"Service":"app","State":"running","Health":"healthy","Name":"autoservice-app-1"}
{"Service":"db","State":"running","Health":"healthy"}
`)
	arr := []byte(`[{"Service":"app","State":"exited","Health":""}]`)
	got, err := ParsePS(lines)
	if err != nil || len(got) != 2 || got[0].Service != "app" || got[1].Health != "healthy" {
		t.Fatalf("lines: %+v %v", got, err)
	}
	got, err = ParsePS(arr)
	if err != nil || len(got) != 1 || got[0].State != "exited" {
		t.Fatalf("array: %+v %v", got, err)
	}
	if got, err := ParsePS([]byte("  \n")); err != nil || got == nil || len(got) != 0 {
		t.Fatalf("empty: %+v %v", got, err)
	}
	if _, err := ParsePS([]byte("not json")); err == nil {
		t.Fatal("garbage accepted")
	}
}

func TestParseCount(t *testing.T) {
	for in, want := range map[string]int{"3\n": 3, " 0 ": 0, "": 0, "ERROR": 0, "12x": 0, "140": 140} {
		if got := ParseCount([]byte(in)); got != want {
			t.Errorf("ParseCount(%q) = %d", in, got)
		}
	}
}

func TestArgs(t *testing.T) {
	s := Stack{Docker: "docker", Dir: "/x/app", EnvFile: "/x/autoservice.env"}
	got := s.Args("r2-abcdef1", "run", "--rm", "app")
	want := []string{"docker", "compose", "--env-file", "/x/autoservice.env", "run", "--rm", "app"}
	if !slices.Equal(got, want) {
		t.Fatalf("Args = %v", got)
	}
	c := s.cmd(context.Background(), "r2-abcdef1", "ps")
	env := strings.Join(c.Env, "\n")
	if c.Dir != "/x/app" || !strings.Contains(env, "APP_TAG=r2-abcdef1") || !strings.Contains(env, "AUTOSERVICE_ENV=/x/autoservice.env") {
		t.Fatalf("dir %q env lacks the tag or the env file", c.Dir)
	}
}

func TestWaitHTTP(t *testing.T) {
	var n atomic.Int32
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		if n.Add(1) < 3 {
			w.WriteHeader(http.StatusServiceUnavailable)
			return
		}
		w.WriteHeader(http.StatusOK)
	}))
	defer srv.Close()
	if err := WaitHTTP(context.Background(), srv.URL, 2*time.Second, 10*time.Millisecond); err != nil {
		t.Fatal(err)
	}
	if n.Load() != 3 {
		t.Fatalf("polled %d times", n.Load())
	}

	never := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) { w.WriteHeader(500) }))
	defer never.Close()
	err := WaitHTTP(context.Background(), never.URL, 100*time.Millisecond, 10*time.Millisecond)
	if err == nil || !strings.Contains(err.Error(), "HTTP 500") {
		t.Fatalf("err %v", err)
	}
}

func TestRunErrorCarriesTail(t *testing.T) {
	// `false` stands for a failing docker: the error names the command
	s := Stack{Docker: "false", Dir: t.TempDir(), EnvFile: "x"}
	err := s.Build(context.Background(), "r1-abcdef1")
	if err == nil || !strings.Contains(err.Error(), "docker compose build app") {
		t.Fatalf("err %v", err)
	}
}

func TestTail(t *testing.T) {
	var tb tailBuffer
	for i := 0; i < 2000; i++ {
		tb.Write([]byte("line " + strings.Repeat("x", 10) + "\n"))
	}
	tb.Write([]byte("ERROR: the last\n"))
	if l := tb.last(); !strings.HasSuffix(l, "ERROR: the last") || strings.Count(l, "\n") != 5 {
		t.Fatalf("last = %q", l)
	}
}

func TestDemoArgs(t *testing.T) {
	// B-DEMO-8: the demo enters a production database only through DemoSeeder, forced past artisan's production prompt
	want := []string{"exec", "-T", "app", "php", "artisan", "db:seed", "--class=DemoSeeder", "--force"}
	if !slices.Equal(DemoArgs(), want) {
		t.Fatalf("DemoArgs = %v", DemoArgs())
	}
}
