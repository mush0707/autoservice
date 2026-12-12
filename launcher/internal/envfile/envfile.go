// Package envfile writes the application's env file on the client's first run (AS-025, B-LAUNCH-4): autoservice.env
// beside the .exe, outside the project's folder (an update's checkout removes what git does not track there). A fresh
// APP_KEY and a random database password, kept only on that machine, never overwritten afterwards — the database
// volume was made with that password.
package envfile

import (
	"bufio"
	"crypto/rand"
	"encoding/base64"
	"encoding/hex"
	"errors"
	"fmt"
	"io"
	"io/fs"
	"os"
	"strings"
)

// Render is the .env of one install. The database password is hex: no character that .env or compose would read as
// a quote, a variable or a comment.
func Render(appKey, dbPassword string) string {
	return `# Written by autoservice.exe on this computer's first run (AS-025); docker compose reads it (--env-file).
# Keep it: the database was made with this password; a new APP_KEY signs every session out. Never send it anywhere.
APP_NAME=autoservice
APP_ENV=production
APP_KEY=` + appKey + `
APP_DEBUG=false
APP_URL=http://localhost:8000
APP_LOCALE=hy
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=autoservice
DB_USERNAME=autoservice
DB_PASSWORD=` + dbPassword + `

SESSION_DRIVER=file
SESSION_LIFETIME=480
QUEUE_CONNECTION=sync
CACHE_STORE=file
FILESYSTEM_DISK=local
BROADCAST_CONNECTION=log
MAIL_MAILER=log

# Who may open the app: 127.0.0.1 — this computer only; 0.0.0.0 — every computer of the service's network.
APP_BIND=127.0.0.1
APP_PORT=8000
`
}

// NewSecrets draws the APP_KEY (Laravel's `base64:` of 32 bytes, AES-256) and the database password (24 bytes, hex).
func NewSecrets(rnd io.Reader) (appKey, dbPassword string, err error) {
	key := make([]byte, 32)
	if _, err = io.ReadFull(rnd, key); err != nil {
		return "", "", fmt.Errorf("random APP_KEY: %w", err)
	}
	pw := make([]byte, 24)
	if _, err = io.ReadFull(rnd, pw); err != nil {
		return "", "", fmt.Errorf("random password: %w", err)
	}
	return "base64:" + base64.StdEncoding.EncodeToString(key), hex.EncodeToString(pw), nil
}

// Ensure writes path when it does not exist and says whether it did. An existing file is never touched.
func Ensure(path string, rnd io.Reader) (bool, error) {
	if rnd == nil {
		rnd = rand.Reader
	}
	if _, err := os.Stat(path); err == nil {
		return false, nil
	} else if !errors.Is(err, fs.ErrNotExist) {
		return false, err
	}
	appKey, pw, err := NewSecrets(rnd)
	if err != nil {
		return false, err
	}
	// O_EXCL: a second launcher racing this one never overwrites what the first wrote.
	f, err := os.OpenFile(path, os.O_WRONLY|os.O_CREATE|os.O_EXCL, 0o600)
	if err != nil {
		if errors.Is(err, fs.ErrExist) {
			return false, nil
		}
		return false, err
	}
	if _, err := f.WriteString(Render(appKey, pw)); err != nil {
		f.Close()
		os.Remove(path)
		return false, err
	}
	return true, f.Close()
}

// Read parses KEY=VALUE lines (comments and blanks skipped, surrounding quotes removed).
func Read(path string) (map[string]string, error) {
	f, err := os.Open(path)
	if err != nil {
		return nil, err
	}
	defer f.Close()
	out := map[string]string{}
	sc := bufio.NewScanner(f)
	for sc.Scan() {
		line := strings.TrimSpace(sc.Text())
		if line == "" || strings.HasPrefix(line, "#") {
			continue
		}
		k, v, ok := strings.Cut(line, "=")
		if !ok {
			continue
		}
		v = strings.TrimSpace(v)
		if len(v) >= 2 && (v[0] == '"' && v[len(v)-1] == '"' || v[0] == '\'' && v[len(v)-1] == '\'') {
			v = v[1 : len(v)-1]
		}
		out[strings.TrimSpace(k)] = v
	}
	return out, sc.Err()
}
