// Package trennity is the launcher's side of trennity's two endpoints (AS-025, launcher/TRENNITY.md, B-LAUNCH-11):
// the latest version with its notes, and the install's heartbeat. Trennity being down never stops the launcher; the
// person hears it once a run.
package trennity

import (
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"net/url"
	"strings"
	"sync"
	"time"

	"autoservice/launcher/internal/version"
)

// Release is GET /api/autoservice/version's answer.
type Release struct {
	Version    string `json:"version"` // the label r<number>-<commit7>
	Number     int    `json:"number"`
	Commit     string `json:"commit"`
	Notes      string `json:"notes"`
	ReleasedAt string `json:"released_at"`
}

func (r Release) AsVersion() version.Version {
	return version.Version{Number: r.Number, Commit: r.Commit}
}

// Container is one service's state in the heartbeat.
type Container struct {
	Service string `json:"service"`
	State   string `json:"state"`
	Health  string `json:"health"`
}

// Beat is POST /api/autoservice/heartbeat's body.
type Beat struct {
	InstallID  string      `json:"install_id"`
	Version    string      `json:"version"`
	Number     int         `json:"number"`
	Commit     string      `json:"commit"`
	Launcher   string      `json:"launcher"`
	OS         string      `json:"os"`
	Containers []Container `json:"containers"`
	LastError  *string     `json:"last_error"`
	Event      string      `json:"event"` // start | update | update_failed | stop
	At         string      `json:"at"`
}

type Client struct {
	Base      string // e.g. https://trennity.example.am — no trailing slash needed
	Token     string // the install's token, issued by trennity
	InstallID string
	HTTP      *http.Client
}

// ErrNotConfigured: no base URL or no token in launcher.json.
var ErrNotConfigured = errors.New("trennity is not configured (launcher.json: trennity_url, token)")

func (c Client) Enabled() bool { return c.Base != "" && c.Token != "" }

// ErrPlainHTTP: the token is never sent over plain HTTP to another computer.
var ErrPlainHTTP = errors.New("trennity_url must start with https:// (the token would travel in clear)")

func (c Client) secure() error {
	u, err := url.Parse(c.Base)
	if err != nil {
		return err
	}
	if u.Scheme == "https" {
		return nil
	}
	if h := u.Hostname(); u.Scheme == "http" && (h == "127.0.0.1" || h == "localhost" || h == "::1") {
		return nil
	}
	return ErrPlainHTTP
}

// The callers' contexts set the timeouts (10 s a version, 15 s a heartbeat); this is only the ceiling.
func (c Client) http() *http.Client {
	if c.HTTP != nil {
		return c.HTTP
	}
	return &http.Client{Timeout: 30 * time.Second}
}

func (c Client) request(ctx context.Context, method, path string, body any) (*http.Response, error) {
	if !c.Enabled() {
		return nil, ErrNotConfigured
	}
	if err := c.secure(); err != nil {
		return nil, err
	}
	var rd io.Reader
	if body != nil {
		b, err := json.Marshal(body)
		if err != nil {
			return nil, err
		}
		rd = bytes.NewReader(b)
	}
	req, err := http.NewRequestWithContext(ctx, method, strings.TrimRight(c.Base, "/")+path, rd)
	if err != nil {
		return nil, err
	}
	req.Header.Set("Authorization", "Bearer "+c.Token)
	req.Header.Set("X-Install-Id", c.InstallID)
	req.Header.Set("Accept", "application/json")
	if body != nil {
		req.Header.Set("Content-Type", "application/json")
	}
	resp, err := c.http().Do(req)
	if err != nil {
		return nil, err
	}
	if resp.StatusCode < 200 || resp.StatusCode > 299 {
		msg, _ := io.ReadAll(io.LimitReader(resp.Body, 300))
		resp.Body.Close()
		return nil, fmt.Errorf("%s %s: HTTP %d %s", method, path, resp.StatusCode, strings.TrimSpace(string(msg)))
	}
	return resp, nil
}

// Latest asks for the latest version.
func (c Client) Latest(ctx context.Context) (Release, error) {
	resp, err := c.request(ctx, http.MethodGet, "/api/autoservice/version", nil)
	if err != nil {
		return Release{}, err
	}
	defer resp.Body.Close()
	var r Release
	if err := json.NewDecoder(io.LimitReader(resp.Body, 1<<20)).Decode(&r); err != nil {
		return Release{}, fmt.Errorf("version answer: %w", err)
	}
	if r.Version != "" && (r.Number == 0 || r.Commit == "") {
		if v, err := version.Parse(r.Version); err == nil {
			r.Number, r.Commit = v.Number, v.Commit
		}
	}
	return r, nil
}

// Heartbeat reports the install's state.
func (c Client) Heartbeat(ctx context.Context, b Beat) error {
	if b.At == "" {
		b.At = time.Now().UTC().Format(time.RFC3339)
	}
	if b.Containers == nil {
		b.Containers = []Container{}
	}
	resp, err := c.request(ctx, http.MethodPost, "/api/autoservice/heartbeat", b)
	if err != nil {
		return err
	}
	io.Copy(io.Discard, io.LimitReader(resp.Body, 1<<16))
	return resp.Body.Close()
}

// Once says «trennity is unreachable» a single time in a run, however many calls fail.
type Once struct {
	mu   sync.Mutex
	said bool
	Say  func(err error)
}

// Report passes err on the first time only; a nil err says nothing.
func (o *Once) Report(err error) {
	if err == nil {
		return
	}
	o.mu.Lock()
	defer o.mu.Unlock()
	if o.said {
		return
	}
	o.said = true
	if o.Say != nil {
		o.Say(err)
	}
}
