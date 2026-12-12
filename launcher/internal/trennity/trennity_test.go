package trennity

import (
	"context"
	"encoding/json"
	"errors"
	"io"
	"net/http"
	"net/http/httptest"
	"strings"
	"testing"
	"time"
)

func server(t *testing.T, h http.HandlerFunc) Client {
	t.Helper()
	s := httptest.NewServer(h)
	t.Cleanup(s.Close)
	return Client{Base: s.URL + "/", Token: "tok-1", InstallID: "inst-1", HTTP: s.Client()}
}

func TestLatest(t *testing.T) {
	c := server(t, func(w http.ResponseWriter, r *http.Request) {
		if r.Method != http.MethodGet || r.URL.Path != "/api/autoservice/version" {
			t.Errorf("%s %s", r.Method, r.URL.Path)
		}
		if r.Header.Get("Authorization") != "Bearer tok-1" || r.Header.Get("X-Install-Id") != "inst-1" {
			t.Errorf("headers %v", r.Header)
		}
		w.Write([]byte(`{"version":"r210-abcdef1","number":210,"commit":"abcdef1234","notes":"Նոր էջ","released_at":"2026-12-12T10:00:00Z"}`))
	})
	r, err := c.Latest(context.Background())
	if err != nil || r.Number != 210 || r.Notes != "Նոր էջ" || r.AsVersion().String() != "r210-abcdef1" {
		t.Fatalf("Latest = %+v, %v", r, err)
	}
}

func TestLatestFromLabelOnly(t *testing.T) {
	c := server(t, func(w http.ResponseWriter, r *http.Request) { w.Write([]byte(`{"version":"r7-1234567"}`)) })
	r, err := c.Latest(context.Background())
	if err != nil || r.Number != 7 || r.Commit != "1234567" {
		t.Fatalf("Latest = %+v, %v", r, err)
	}
}

func TestHeartbeat(t *testing.T) {
	var got map[string]any
	c := server(t, func(w http.ResponseWriter, r *http.Request) {
		if r.Method != http.MethodPost || r.URL.Path != "/api/autoservice/heartbeat" || r.Header.Get("Content-Type") != "application/json" {
			t.Errorf("%s %s %s", r.Method, r.URL.Path, r.Header.Get("Content-Type"))
		}
		json.NewDecoder(r.Body).Decode(&got)
		w.WriteHeader(http.StatusNoContent)
	})
	msg := "build failed"
	err := c.Heartbeat(context.Background(), Beat{InstallID: "inst-1", Version: "r1-abcdef1", Number: 1, Commit: "abcdef1",
		Containers: []Container{{Service: "app", State: "running", Health: "healthy"}}, LastError: &msg, Event: "start"})
	if err != nil {
		t.Fatal(err)
	}
	for _, k := range []string{"install_id", "version", "number", "commit", "launcher", "os", "containers", "last_error", "event", "at"} {
		if _, ok := got[k]; !ok {
			t.Errorf("heartbeat lacks %q: %v", k, got)
		}
	}
	if got["last_error"] != "build failed" {
		t.Errorf("last_error %v", got["last_error"])
	}
	if _, err := time.Parse(time.RFC3339, got["at"].(string)); err != nil {
		t.Errorf("at %v", got["at"])
	}
}

func TestHeartbeatNullError(t *testing.T) {
	var raw string
	c := server(t, func(w http.ResponseWriter, r *http.Request) {
		b, _ := io.ReadAll(r.Body)
		raw = string(b)
	})
	if err := c.Heartbeat(context.Background(), Beat{InstallID: "i"}); err != nil {
		t.Fatal(err)
	}
	if !strings.Contains(raw, `"last_error":null`) || !strings.Contains(raw, `"containers":[]`) {
		t.Fatalf("body %s", raw)
	}
}

func TestRefusalsAndDown(t *testing.T) {
	c := server(t, func(w http.ResponseWriter, r *http.Request) { http.Error(w, "bad token", http.StatusUnauthorized) })
	if _, err := c.Latest(context.Background()); err == nil || !strings.Contains(err.Error(), "401") {
		t.Fatalf("401 not reported: %v", err)
	}
	bad := server(t, func(w http.ResponseWriter, r *http.Request) { w.Write([]byte("<html>")) })
	if _, err := bad.Latest(context.Background()); err == nil {
		t.Fatal("a non-JSON answer accepted")
	}
	slow := server(t, func(w http.ResponseWriter, r *http.Request) { time.Sleep(300 * time.Millisecond) })
	slow.HTTP.Timeout = 50 * time.Millisecond
	if err := slow.Heartbeat(context.Background(), Beat{}); err == nil {
		t.Fatal("a timeout not reported")
	}
	down := Client{Base: "http://127.0.0.1:1", Token: "t", HTTP: &http.Client{Timeout: time.Second}}
	if _, err := down.Latest(context.Background()); err == nil {
		t.Fatal("an unreachable server not reported")
	}
}

func TestNotConfigured(t *testing.T) {
	for _, c := range []Client{{}, {Base: "http://x"}, {Token: "t"}} {
		if c.Enabled() {
			t.Errorf("%+v enabled", c)
		}
		if _, err := c.Latest(context.Background()); !errors.Is(err, ErrNotConfigured) {
			t.Errorf("%+v: %v", c, err)
		}
	}
}

func TestPlainHTTPRefused(t *testing.T) {
	for _, base := range []string{"http://trennity.example.am", "ftp://x", "trennity.example.am"} {
		c := Client{Base: base, Token: "t"}
		if _, err := c.Latest(context.Background()); !errors.Is(err, ErrPlainHTTP) {
			t.Errorf("%s: %v", base, err)
		}
	}
}

func TestOnce(t *testing.T) {
	n := 0
	o := Once{Say: func(error) { n++ }}
	o.Report(nil)
	o.Report(errors.New("a"))
	o.Report(errors.New("b"))
	if n != 1 {
		t.Fatalf("said %d times", n)
	}
}
