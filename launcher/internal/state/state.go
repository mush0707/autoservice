// Package state keeps the launcher's two files beside the .exe (AS-025): launcher.json — what the owner configures
// (trennity's address and the install's token) — and launcher-state.json — what the launcher remembers (the install's
// id, the running version, the previous one for a rollback, whether the start data was seeded, the demo's load, the last error).
package state

import (
	"crypto/rand"
	"encoding/json"
	"errors"
	"fmt"
	"io/fs"
	"os"
	"path/filepath"

	"autoservice/launcher/internal/version"
)

// The files beside the .exe. The project itself is AppDir.
const (
	AppDir       = "app"
	ConfigFile   = "launcher.json"
	StateFile    = "launcher-state.json"
	EnvFile      = "autoservice.env"
	RevisionFile = "version.txt"
	LogFile      = "launcher.log"
)

// Config is launcher.json.
type Config struct {
	TrennityURL string `json:"trennity_url"`
	Token       string `json:"token"`
	// Repository overrides where «Թարմացնել» pulls from (empty: the car service's GitHub repository).
	Repository string `json:"repository,omitempty"`
}

// State is launcher-state.json.
type State struct {
	InstallID string          `json:"install_id"`
	Current   version.Version `json:"current"`
	// Previous is the version before Current: its image is kept for a rollback; the one before it is removed.
	Previous version.Version `json:"previous"`
	Seeded   bool            `json:"seeded"`
	// Demo is the demo data's load (D-AS-53, B-DEMO-8): "" — never planned (an install seeded before it, or a database
	// that already held accounts); DemoPending — from the first start's seed until the demo is in; DemoDone — loaded,
	// never again, also after the admin removed it.
	Demo string `json:"demo,omitempty"`
	// UpdatingFrom is set while «Թարմացնել» runs: a window closed in the middle leaves it, and the next start puts the
	// files back to it (B-LAUNCH-9).
	UpdatingFrom version.Version `json:"updating_from"`
	// RestartPending: WSL 2 or Docker Desktop were installed and Windows must restart before they work.
	RestartPending bool   `json:"restart_pending"`
	LastError      string `json:"last_error,omitempty"`
}

// The states of State.Demo.
const (
	DemoPending = "pending"
	DemoDone    = "done"
)

// PlanDemo marks the demo for loading: called right before the first start's seed, on a database with no account.
func (s *State) PlanDemo() { s.Demo = DemoPending }

// DemoDue says whether this start loads the demo (B-DEMO-8): only while it is planned and not yet in.
func (s State) DemoDue() bool { return s.Demo == DemoPending }

// DemoLoaded records the demo as in: no later start loads it again.
func (s *State) DemoLoaded() { s.Demo = DemoDone }

// LoadConfig reads launcher.json; a missing file is an empty config (trennity off).
func LoadConfig(path string) (Config, error) {
	var c Config
	err := readJSON(path, &c)
	if errors.Is(err, fs.ErrNotExist) {
		return Config{}, nil
	}
	return c, err
}

// Load reads launcher-state.json; a missing file is a first run: a new install id.
func Load(path string) (State, bool, error) {
	var s State
	err := readJSON(path, &s)
	if errors.Is(err, fs.ErrNotExist) {
		id, err := NewID()
		return State{InstallID: id}, true, err
	}
	if err != nil {
		return s, false, err
	}
	if s.InstallID == "" {
		s.InstallID, err = NewID()
	}
	return s, false, err
}

// Save writes the state through a temporary file and a rename, so a crash never leaves half a file.
func Save(path string, s State) error {
	b, err := json.MarshalIndent(s, "", "  ")
	if err != nil {
		return err
	}
	tmp := path + ".tmp"
	if err := os.WriteFile(tmp, append(b, '\n'), 0o600); err != nil {
		return err
	}
	return os.Rename(tmp, path)
}

// Advance records a successful update: to runs, from becomes the previous one; it returns the tag of the version
// before from — the image to remove (empty when none).
func (s *State) Advance(to version.Version) (drop string) {
	if !s.Previous.IsZero() && !version.Same(s.Previous, to) {
		drop = s.Previous.String()
	}
	s.Previous, s.Current = s.Current, to
	return drop
}

// NewID is a random UUID (version 4).
func NewID() (string, error) {
	b := make([]byte, 16)
	if _, err := rand.Read(b); err != nil {
		return "", err
	}
	b[6] = b[6]&0x0f | 0x40
	b[8] = b[8]&0x3f | 0x80
	return fmt.Sprintf("%x-%x-%x-%x-%x", b[0:4], b[4:6], b[6:8], b[8:10], b[10:]), nil
}

func readJSON(path string, v any) error {
	b, err := os.ReadFile(path)
	if err != nil {
		return err
	}
	if err := json.Unmarshal(b, v); err != nil {
		return fmt.Errorf("%s: %w", filepath.Base(path), err)
	}
	return nil
}
