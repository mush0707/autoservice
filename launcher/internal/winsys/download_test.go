package winsys

import (
	"bytes"
	"context"
	"crypto/sha256"
	"encoding/hex"
	"errors"
	"fmt"
	"net/http"
	"net/http/httptest"
	"os"
	"path/filepath"
	"strings"
	"sync"
	"testing"
	"time"
)

// The tests of B-LAUNCH-3's download (AS-028): an httptest server that drops the connection mid-file, answers 200 to a
// Range, stalls, fails for good; the .part kept and continued; the check on the complete file.

var installer = bytes.Repeat([]byte("docker-desktop-"), 4000) // 60 000 bytes

func sumOf(b []byte) string { s := sha256.Sum256(b); return hex.EncodeToString(s[:]) }

var fast = []time.Duration{time.Millisecond, time.Millisecond, time.Millisecond, time.Millisecond, time.Millisecond}

// server answers with handler(n, w, r) for the n-th request (from 1) and records each request's Range / If-Range.
type server struct {
	*httptest.Server
	mu     sync.Mutex
	ranges []string
}

func newServer(t *testing.T, handler func(n int, w http.ResponseWriter, r *http.Request)) *server {
	s := &server{}
	s.Server = httptest.NewTLSServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		s.mu.Lock()
		s.ranges = append(s.ranges, r.Header.Get("Range")+"|"+r.Header.Get("If-Range"))
		n := len(s.ranges)
		s.mu.Unlock()
		handler(n, w, r)
	}))
	t.Cleanup(s.Close)
	client.Transport = s.Client().Transport // trust the test server's certificate
	t.Cleanup(func() { client.Transport = nil })
	return s
}

func (s *server) requests() []string {
	s.mu.Lock()
	defer s.mu.Unlock()
	return append([]string(nil), s.ranges...)
}

// serve answers like a CDN: the whole file or its range, with a strong ETag (If-Range honoured).
func serve(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("ETag", `"v1"`)
	http.ServeContent(w, r, "i.exe", time.Time{}, bytes.NewReader(installer))
}

// dropAt sends the headers of the whole file, then cut bytes, then drops the connection.
func dropAt(cut int) func(http.ResponseWriter, *http.Request) {
	return func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("ETag", `"v1"`)
		w.Header().Set("Content-Length", "60000")
		w.Write(installer[:cut])
		w.(http.Flusher).Flush()
		panic(http.ErrAbortHandler)
	}
}

func TestDownloadWhole(t *testing.T) {
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { serve(w, r) })
	p := filepath.Join(t.TempDir(), "i.exe")
	calls := 0
	sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Progress: func(int64, int64) { calls++ }})
	if err != nil {
		t.Fatal(err)
	}
	if b, _ := os.ReadFile(p); sum != sumOf(installer) || !bytes.Equal(b, installer) || calls == 0 || calls > 10 {
		t.Fatalf("file %d bytes, sum %s, %d progress calls", len(b), sum, calls)
	}
	if _, err := os.Stat(p + ".part"); err == nil {
		t.Fatal("the .part left beside a complete file")
	}
}

func TestDownloadRefuses(t *testing.T) {
	dir := t.TempDir()
	if _, err := Download(context.Background(), "http://example.com/x.exe", filepath.Join(dir, "plain"), DownloadOptions{}); err == nil {
		t.Fatal("plain HTTP accepted")
	}
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { http.NotFound(w, r) })
	retries := 0
	_, err := Download(context.Background(), s.URL, filepath.Join(dir, "m"), DownloadOptions{Waits: fast, Retry: func(Retry) { retries++ }})
	if err == nil || retries != 0 || len(s.requests()) != 1 {
		t.Fatalf("a 404: %v, %d retries", err, retries)
	}
	if _, err := os.Stat(filepath.Join(dir, "m")); err == nil {
		t.Fatal("a file left after a refused download")
	}
	plain := httptest.NewServer(http.NotFoundHandler())
	defer plain.Close()
	redir := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { http.Redirect(w, r, plain.URL, http.StatusFound) })
	if _, err := Download(context.Background(), redir.URL, filepath.Join(dir, "r"), DownloadOptions{Waits: fast, Retry: func(Retry) { retries++ }}); err == nil || retries != 0 {
		t.Fatalf("a redirect to plain HTTP: %v, %d retries", err, retries)
	}
}

// The owner's case: the connection drops at 90 %; the retry asks for the rest only and the file is whole.
func TestDownloadResumesAfterADrop(t *testing.T) {
	s := newServer(t, func(n int, w http.ResponseWriter, r *http.Request) {
		if n == 1 {
			dropAt(54000)(w, r)
			return
		}
		serve(w, r)
	})
	p := filepath.Join(t.TempDir(), "i.exe")
	var said []Retry
	var resumed int64
	sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast,
		Retry:   func(r Retry) { said = append(said, r) },
		Resumed: func(done, _ int64) { resumed = done }})
	if err != nil {
		t.Fatal(err)
	}
	if sum != sumOf(installer) {
		t.Fatal("the resumed file differs")
	}
	if len(said) != 1 || said[0].N != 1 || said[0].Of != 5 || said[0].Done != 54000 || said[0].Total != 60000 || said[0].Done*100/said[0].Total != 90 {
		t.Fatalf("retries said %+v", said)
	}
	// The retry is said by its own line; «continuing the earlier download» is only for a .part of an earlier run.
	if got := s.requests(); len(got) != 2 || got[0] != "|" || got[1] != `bytes=54000-|"v1"` || resumed != 0 {
		t.Fatalf("requests %q, resumed at %d", got, resumed)
	}
}

// A server that will not resume (200 to a Range): the .part is thrown away and the file starts over.
func TestDownloadStartsOverOn200(t *testing.T) {
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Length", "60000")
		w.Write(installer)
	})
	p := filepath.Join(t.TempDir(), "i.exe")
	os.WriteFile(p+".part", []byte("garbage of an earlier run"), 0o600)
	sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast})
	if err != nil || sum != sumOf(installer) {
		t.Fatalf("%v; sum %s", err, sum)
	}
	if got := s.requests(); len(got) != 1 || got[0] != "bytes=25-|" {
		t.Fatalf("requests %q", got)
	}
}

// The file changed on the server between two runs: If-Range brings the whole new one.
func TestDownloadNewVersionStartsOver(t *testing.T) {
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { serve(w, r) })
	p := filepath.Join(t.TempDir(), "i.exe")
	os.WriteFile(p+".part", []byte("an older installer's beginning"), 0o600)
	os.WriteFile(p+".part.tag", []byte(`"v0"`), 0o600)
	if sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast}); err != nil || sum != sumOf(installer) {
		t.Fatalf("%v; sum %s", err, sum)
	}
}

// No byte for the stall time: the connection is dropped and the retry continues from what arrived.
func TestDownloadStall(t *testing.T) {
	s := newServer(t, func(n int, w http.ResponseWriter, r *http.Request) {
		if n == 1 {
			w.Header().Set("ETag", `"v1"`)
			w.Header().Set("Content-Length", "60000")
			w.Write(installer[:30000])
			w.(http.Flusher).Flush()
			select {
			case <-r.Context().Done():
			case <-time.After(10 * time.Second):
			}
			return
		}
		serve(w, r)
	})
	p := filepath.Join(t.TempDir(), "i.exe")
	var said []Retry
	start := time.Now()
	sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast, Stall: time.Second,
		Retry: func(r Retry) { said = append(said, r) }})
	if err != nil || sum != sumOf(installer) {
		t.Fatalf("%v; sum %s", err, sum)
	}
	if len(said) != 1 || said[0].Done != 30000 || !strings.Contains(said[0].Err.Error(), "no data for") || time.Since(start) > 8*time.Second {
		t.Fatalf("retries %+v after %s", said, time.Since(start))
	}
}

// Five retries, then the download gives up and keeps the .part; the next run continues from it.
func TestDownloadGivesUpAndTheNextRunContinues(t *testing.T) {
	s := newServer(t, func(n int, w http.ResponseWriter, r *http.Request) {
		if n == 1 {
			dropAt(20000)(w, r)
			return
		}
		http.Error(w, "busy", http.StatusServiceUnavailable)
	})
	p := filepath.Join(t.TempDir(), "i.exe")
	var said []Retry
	_, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast, Retry: func(r Retry) { said = append(said, r) }})
	if !errors.Is(err, ErrGaveUp) || len(said) != 5 || said[4].N != 5 || len(s.requests()) != 6 {
		t.Fatalf("%v; %d retries, %d requests", err, len(said), len(s.requests()))
	}
	if sizeOf(p+".part") != 20000 {
		t.Fatalf("the .part holds %d bytes", sizeOf(p+".part"))
	}

	s2 := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { serve(w, r) })
	var resumed int64
	sum, err := Download(context.Background(), s2.URL, p, DownloadOptions{Waits: fast, Resumed: func(d, _ int64) { resumed = d }})
	if err != nil || sum != sumOf(installer) || resumed != 20000 {
		t.Fatalf("%v; resumed at %d", err, resumed)
	}
}

// The .part is already whole (the window closed before the rename): the server's 416 says so, nothing is fetched again.
func TestDownloadPartAlreadyComplete(t *testing.T) {
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { serve(w, r) })
	p := filepath.Join(t.TempDir(), "i.exe")
	os.WriteFile(p+".part", installer, 0o600)
	os.WriteFile(p+".part.tag", []byte(`"v1"`), 0o600)
	if sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast}); err != nil || sum != sumOf(installer) {
		t.Fatalf("%v; sum %s", err, sum)
	}
	if got := s.requests(); len(got) != 1 {
		t.Fatalf("requests %q", got)
	}
}

// The check runs on the complete file only; a failure deletes it and downloads it again from the start, once.
func TestDownloadCheck(t *testing.T) {
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { serve(w, r) })
	p := filepath.Join(t.TempDir(), "i.exe")
	checks, rechecks := 0, 0
	sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast,
		Check: func(path string) error {
			checks++
			if b, _ := os.ReadFile(path); !bytes.Equal(b, installer) {
				t.Error("checked an incomplete file")
			}
			if checks == 1 {
				return errors.New("signature NotSigned")
			}
			return nil
		},
		Recheck: func(error) { rechecks++ }})
	if err != nil || sum != sumOf(installer) || checks != 2 || rechecks != 1 {
		t.Fatalf("%v; %d checks, %d rechecks", err, checks, rechecks)
	}
	if got := s.requests(); len(got) != 2 || got[1] != "|" {
		t.Fatalf("the second download did not start over: %q", got)
	}

	_, err = Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast, Check: func(string) error { return errors.New("bad") }})
	if !errors.Is(err, ErrCheckFailed) {
		t.Fatalf("a file failing twice: %v", err)
	}
	for _, f := range []string{p, p + ".part"} {
		if _, err := os.Stat(f); err == nil {
			t.Fatalf("%s left after a failed check", f)
		}
	}
}

// The check could not run (PowerShell blocked): the file is not judged bad — kept, and the next run checks it again
// without downloading it; so is a complete file an earlier run's closed window left behind.
func TestDownloadCannotCheckKeepsTheFile(t *testing.T) {
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) { serve(w, r) })
	p := filepath.Join(t.TempDir(), "i.exe")
	_, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast,
		Check: func(string) error { return fmt.Errorf("%w: powershell blocked", ErrCannotCheck) }})
	if !errors.Is(err, ErrCannotCheck) || sizeOf(p+".part") != int64(len(installer)) || len(s.requests()) != 1 {
		t.Fatalf("%v; .part %d bytes; %d requests", err, sizeOf(p+".part"), len(s.requests()))
	}
	checks := 0
	sum, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast, Check: func(string) error { checks++; return nil }})
	if err != nil || sum != sumOf(installer) || checks != 1 {
		t.Fatalf("%v; %d checks", err, checks)
	}
	if got := s.requests(); len(got) != 2 || got[1] != `bytes=60000-|"v1"` {
		t.Fatalf("the kept file was fetched again: %q", got)
	}

	// The install was refused: the file goes back to being the .part; a window closed mid-install leaves the file itself.
	KeepForNextRun(p)
	if sizeOf(p+".part") != int64(len(installer)) {
		t.Fatal("the file was not kept as the .part")
	}
	os.Rename(p+".part", p)
	checks = 0
	if _, err := Download(context.Background(), s.URL, p, DownloadOptions{Waits: fast, Check: func(string) error { checks++; return nil }}); err != nil || checks != 1 || len(s.requests()) != 3 {
		t.Fatalf("%v; %d checks, %d requests", err, checks, len(s.requests()))
	}
	Discard(p)
	for _, f := range []string{p, p + ".part", p + ".part.tag"} {
		if _, err := os.Stat(f); err == nil {
			t.Fatalf("%s left after Discard", f)
		}
	}
}

func TestDownloadStopsWhenCancelled(t *testing.T) {
	s := newServer(t, func(_ int, w http.ResponseWriter, r *http.Request) {
		http.Error(w, "busy", http.StatusServiceUnavailable)
	})
	ctx, cancel := context.WithCancel(context.Background())
	_, err := Download(ctx, s.URL, filepath.Join(t.TempDir(), "i.exe"), DownloadOptions{
		Waits: []time.Duration{time.Hour}, Retry: func(Retry) { cancel() }})
	if !errors.Is(err, context.Canceled) {
		t.Fatalf("%v", err)
	}
}

func TestParseContentRange(t *testing.T) {
	for in, want := range map[string][3]int64{
		"bytes 100-199/200": {100, 200, 1},
		"bytes */200":       {-1, 200, 1},
		"bytes 0-9/*":       {0, 0, 1},
		"bytes 5-":          {0, 0, 0},
		"items 1-2/3":       {0, 0, 0},
		"bytes x-2/3":       {0, 0, 0},
		"":                  {0, 0, 0},
	} {
		st, tot, ok := parseContentRange(in)
		if ok != (want[2] == 1) || (ok && (st != want[0] || tot != want[1])) {
			t.Errorf("%q: %d %d %v", in, st, tot, ok)
		}
	}
}
