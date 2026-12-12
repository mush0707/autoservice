package winsys

// The installer's download (B-LAUNCH-3, amended AS-028): written to <file>.part and resumed with an HTTP Range request
// from its size, so a dropped connection — or a closed window — costs only what was not yet received; a stall timeout
// instead of one ceiling; a few retries with a growing wait; the check only on the complete file.

import (
	"context"
	"crypto/sha256"
	"encoding/hex"
	"errors"
	"fmt"
	"io"
	"net/http"
	"os"
	"strconv"
	"strings"
	"sync/atomic"
	"time"
)

// DefaultStall is how long a download may receive nothing before its connection is dropped and retried.
const DefaultStall = 60 * time.Second

// DefaultWaits are the waits before each retry: five retries, the wait growing.
var DefaultWaits = []time.Duration{5 * time.Second, 10 * time.Second, 20 * time.Second, 40 * time.Second, 60 * time.Second}

// ErrGaveUp: the download did not complete after its last retry; the .part file is kept for the next run.
var ErrGaveUp = errors.New("the download did not complete")

// ErrCheckFailed: the complete file failed its check twice (the second time after a download from the start).
var ErrCheckFailed = errors.New("the downloaded file failed its check")

// ErrCannotCheck: the check could not run (PowerShell blocked, …) — the file is not judged bad, so it is not downloaded
// again; it is kept as the .part for the next run. A Check wraps it.
var ErrCannotCheck = errors.New("the downloaded file could not be checked")

// Retry is what the launcher says before a retry.
type Retry struct {
	N, Of       int           // this retry's number and how many there are
	Wait        time.Duration // the wait before it
	Done, Total int64         // what is on the disk and the file's size (0 when the server did not say)
	Err         error         // why the last attempt failed
}

// DownloadOptions tunes Download; the zero value is the launcher's.
type DownloadOptions struct {
	Progress func(done, total int64) // every tenth of the file
	Resumed  func(done, total int64) // a .part continued (the server answered 206)
	Retry    func(r Retry)           // before each retry's wait
	Check    func(path string) error // on the complete file only; a failure deletes it and starts over once
	Recheck  func(err error)         // the check failed the first time: the file is downloaded again from the start
	Stall    time.Duration           // DefaultStall when 0
	Waits    []time.Duration         // DefaultWaits when nil
}

// Download fetches url into path over HTTPS only and returns the complete file's SHA-256 (for the log). It writes to
// path+".part" and keeps it on a failure, so the next call continues from its size.
func Download(ctx context.Context, url, path string, o DownloadOptions) (string, error) {
	if !strings.HasPrefix(url, "https://") {
		return "", fmt.Errorf("refusing a download over plain HTTP: %s", url)
	}
	if o.Stall <= 0 {
		o.Stall = DefaultStall
	}
	if o.Waits == nil {
		o.Waits = DefaultWaits
	}
	// A complete file of an earlier run (its window closed while it was checked or installed) is not trusted: it goes
	// back to being the .part, which the server's 416 finds complete, and is checked again.
	if _, err := os.Stat(path); err == nil {
		if sizeOf(path+".part") >= sizeOf(path) {
			os.Remove(path)
		} else if err := os.Rename(path, path+".part"); err != nil {
			return "", err
		}
	}
	d := &downloader{url: url, path: path, part: path + ".part", tag: path + ".part.tag", o: o}
	for checked := 0; ; checked++ {
		if err := d.fetch(ctx); err != nil {
			return "", err
		}
		if err := os.Rename(d.part, path); err != nil {
			return "", err
		}
		if o.Check == nil {
			break
		}
		err := o.Check(path)
		if err == nil {
			break
		}
		if errors.Is(err, ErrCannotCheck) {
			KeepForNextRun(path)
			return "", err
		}
		os.Remove(path)
		if checked > 0 {
			return "", fmt.Errorf("%w: %v", ErrCheckFailed, err)
		}
		if o.Recheck != nil {
			o.Recheck(err)
		}
	}
	return fileSHA256(path)
}

// KeepForNextRun turns a complete but not yet installed file back into the .part (its .part.tag kept), so the next
// run checks it again without downloading it (a refused UAC prompt, a failed install).
func KeepForNextRun(path string) {
	if os.Rename(path, path+".part") != nil {
		os.Remove(path)
	}
}

// Discard removes the file, its .part and its .part.tag (after a successful install).
func Discard(path string) {
	for _, f := range []string{path, path + ".part", path + ".part.tag"} {
		os.Remove(f)
	}
}

type downloader struct {
	url, path, part, tag string
	o                    DownloadOptions
	total                int64
}

// fetch brings the .part to the file's full size, retrying a lost connection up to len(Waits) times.
func (d *downloader) fetch(ctx context.Context) error {
	for n := 0; ; n++ {
		err := d.attempt(ctx, n == 0)
		if err == nil {
			return nil
		}
		var fatal *fatalError
		if errors.As(err, &fatal) {
			return fatal.err
		}
		if ctx.Err() != nil {
			return ctx.Err()
		}
		if n == len(d.o.Waits) {
			return fmt.Errorf("%w after %d retries: %v", ErrGaveUp, n, err)
		}
		wait := d.o.Waits[n]
		if d.o.Retry != nil {
			d.o.Retry(Retry{N: n + 1, Of: len(d.o.Waits), Wait: wait, Done: sizeOf(d.part), Total: d.total, Err: err})
		}
		select {
		case <-ctx.Done():
			return ctx.Err()
		case <-time.After(wait):
		}
	}
}

// fatalError is a failure a retry cannot mend (a refused address, the disk); any other error is retried.
type fatalError struct{ err error }

func (e *fatalError) Error() string { return e.err.Error() }

func fatal(err error) error { return &fatalError{err} }

// errRedirect: a redirect the download refuses (to plain HTTP, or too many) — not mended by a retry.
var errRedirect = errors.New("redirect refused")

var client = &http.Client{CheckRedirect: func(r *http.Request, via []*http.Request) error {
	if r.URL.Scheme != "https" {
		return fmt.Errorf("%w: to plain HTTP %s", errRedirect, r.URL)
	}
	if len(via) > 10 {
		return fmt.Errorf("%w: too many", errRedirect)
	}
	return nil
}}

// attempt is one request: from the .part's size when there is one (a 206 appends, a 200 starts over), to the end.
// first is the run's first attempt: only there a 206 is said as the earlier run's download continued.
func (d *downloader) attempt(parent context.Context, first bool) error {
	ctx, cancel := context.WithCancel(parent)
	defer cancel()
	var stalled atomic.Bool
	timer := time.AfterFunc(d.o.Stall, func() { stalled.Store(true); cancel() })
	defer timer.Stop()
	stallErr := func(err error) error {
		if stalled.Load() {
			return fmt.Errorf("no data for %s", d.o.Stall)
		}
		return err
	}

	offset := sizeOf(d.part)
	req, err := http.NewRequestWithContext(ctx, http.MethodGet, d.url, nil)
	if err != nil {
		return fatal(err)
	}
	if offset > 0 {
		req.Header.Set("Range", "bytes="+strconv.FormatInt(offset, 10)+"-")
		if tag, _ := os.ReadFile(d.tag); len(tag) > 0 {
			req.Header.Set("If-Range", string(tag)) // the file changed on the server → a 200 with the new one
		}
	}
	resp, err := client.Do(req)
	if err != nil {
		if errors.Is(err, errRedirect) {
			return fatal(err)
		}
		return stallErr(err)
	}
	defer resp.Body.Close()

	flags := os.O_WRONLY | os.O_CREATE
	switch resp.StatusCode {
	case http.StatusPartialContent:
		start, total, ok := parseContentRange(resp.Header.Get("Content-Range"))
		if !ok || start != offset {
			os.Remove(d.part)
			d.total = 0
			return fmt.Errorf("the server resumed at another place (%q)", resp.Header.Get("Content-Range"))
		}
		d.total = total
		flags |= os.O_APPEND
		if first && d.o.Resumed != nil {
			d.o.Resumed(offset, total)
		}
	case http.StatusOK: // no .part, or the server will not resume: from the start
		offset = 0
		d.total = max(resp.ContentLength, 0)
		flags |= os.O_TRUNC
		if err := os.WriteFile(d.tag, []byte(validator(resp.Header)), 0o600); err != nil {
			return fatal(err)
		}
	case http.StatusRequestedRangeNotSatisfiable:
		// The .part is as long as the file or longer: complete when the server's size is its size.
		if _, total, ok := parseContentRange(resp.Header.Get("Content-Range")); ok && total == offset {
			d.total = total
			return nil
		}
		os.Remove(d.part)
		d.total = 0
		return fmt.Errorf("GET %s: HTTP 416, starting over", d.url)
	default:
		err := fmt.Errorf("GET %s: HTTP %d", d.url, resp.StatusCode)
		if resp.StatusCode >= 500 || resp.StatusCode == http.StatusRequestTimeout || resp.StatusCode == http.StatusTooManyRequests {
			return err
		}
		return fatal(err)
	}

	f, err := os.OpenFile(d.part, flags, 0o600)
	if err != nil {
		return fatal(err)
	}
	pw := &progressWriter{done: offset, total: d.total, report: d.o.Progress}
	if d.total > 0 {
		pw.lastTenth = offset * 10 / d.total
	}
	_, err = io.Copy(&fileWriter{f}, io.TeeReader(&stallReader{r: resp.Body, timer: timer, stall: d.o.Stall}, pw))
	if cerr := f.Close(); err == nil && cerr != nil {
		err = fatal(cerr)
	}
	if err != nil {
		var fe *fatalError
		if errors.As(err, &fe) {
			return fe
		}
		return stallErr(err)
	}
	if got := sizeOf(d.part); d.total > 0 && got != d.total {
		return fmt.Errorf("the connection closed at %d of %d bytes", got, d.total)
	}
	return nil
}

// fileWriter marks a failure to write the disk as fatal (a full disk is not mended by a retry).
type fileWriter struct{ f *os.File }

func (w *fileWriter) Write(b []byte) (int, error) {
	n, err := w.f.Write(b)
	if err != nil {
		err = fatal(err)
	}
	return n, err
}

// stallReader pushes the stall timer back on every byte received.
type stallReader struct {
	r     io.Reader
	timer *time.Timer
	stall time.Duration
}

func (s *stallReader) Read(b []byte) (int, error) {
	n, err := s.r.Read(b)
	if n > 0 {
		s.timer.Reset(s.stall)
	}
	return n, err
}

// validator is what If-Range sends back: a strong ETag, else Last-Modified, else nothing (the resume is unguarded and
// the check on the complete file catches a mix of two versions).
func validator(h http.Header) string {
	if e := h.Get("ETag"); e != "" && !strings.HasPrefix(e, "W/") {
		return e
	}
	return h.Get("Last-Modified")
}

// parseContentRange reads «bytes 100-199/200» (start 100, total 200) and «bytes */200» (start -1, total 200); an
// unknown total («/*») is 0.
func parseContentRange(s string) (start, total int64, ok bool) {
	s, found := strings.CutPrefix(strings.TrimSpace(s), "bytes ")
	if !found {
		return 0, 0, false
	}
	rng, size, found := strings.Cut(s, "/")
	if !found {
		return 0, 0, false
	}
	if size != "*" {
		t, err := strconv.ParseInt(size, 10, 64)
		if err != nil || t < 0 {
			return 0, 0, false
		}
		total = t
	}
	if rng == "*" {
		return -1, total, true
	}
	first, _, found := strings.Cut(rng, "-")
	if !found {
		return 0, 0, false
	}
	st, err := strconv.ParseInt(first, 10, 64)
	if err != nil || st < 0 {
		return 0, 0, false
	}
	return st, total, true
}

func sizeOf(path string) int64 {
	if fi, err := os.Stat(path); err == nil {
		return fi.Size()
	}
	return 0
}

func fileSHA256(path string) (string, error) {
	f, err := os.Open(path)
	if err != nil {
		return "", err
	}
	defer f.Close()
	h := sha256.New()
	if _, err := io.Copy(h, f); err != nil {
		return "", err
	}
	return hex.EncodeToString(h.Sum(nil)), nil
}

type progressWriter struct {
	done, total int64
	lastTenth   int64
	report      func(done, total int64)
}

func (p *progressWriter) Write(b []byte) (int, error) {
	p.done += int64(len(b))
	if p.report != nil && p.total > 0 {
		if tenth := p.done * 10 / p.total; tenth > p.lastTenth {
			p.lastTenth = tenth
			p.report(p.done, p.total)
		}
	}
	return len(b), nil
}
