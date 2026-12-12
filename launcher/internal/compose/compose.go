// Package compose runs `docker compose` on the project (AS-025): the containers' life, the migrations, the logs, their
// state for trennity's heartbeat, and the wait for the app's health.
package compose

import (
	"bufio"
	"bytes"
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"os"
	"os/exec"
	"strings"
	"time"

	"autoservice/launcher/internal/trennity"
)

// Stack is the project's containers.
type Stack struct {
	Docker  string    // docker.exe's path
	Dir     string    // the project's folder (docker-compose.yml)
	EnvFile string    // the launcher's env file, outside Dir
	Out     io.Writer // where the commands' output streams (the console and the log)
	// Prepare adjusts every command before it runs (nil: as is).
	Prepare   func(*exec.Cmd)
	HealthURL string        // http://127.0.0.1:8000/up
	HealthMax time.Duration // how long Healthy waits
}

func (s Stack) cmd(ctx context.Context, tag string, args ...string) *exec.Cmd {
	full := append([]string{"compose", "--env-file", s.EnvFile}, args...)
	c := exec.CommandContext(ctx, s.Docker, full...)
	c.Dir = s.Dir
	c.Env = append(os.Environ(), "AUTOSERVICE_ENV="+s.EnvFile, "APP_TAG="+tag, "COMPOSE_PROGRESS=plain")
	if s.Prepare != nil {
		s.Prepare(c)
	}
	return c
}

// Args is the command line a call runs, for the tests and the log.
func (s Stack) Args(tag string, args ...string) []string {
	return s.cmd(context.Background(), tag, args...).Args
}

func (s Stack) run(ctx context.Context, tag string, args ...string) error {
	c := s.cmd(ctx, tag, args...)
	var tail tailBuffer
	out := io.Writer(&tail)
	if s.Out != nil {
		out = io.MultiWriter(s.Out, &tail)
	}
	c.Stdout, c.Stderr = out, out
	if err := c.Run(); err != nil {
		return fmt.Errorf("docker compose %s: %w%s", strings.Join(args, " "), err, tail.last())
	}
	return nil
}

// Build builds the app image of tag (the first build takes minutes: it downloads PHP, Node and the packages).
func (s Stack) Build(ctx context.Context, tag string) error { return s.run(ctx, tag, "build", "app") }

// Image is the app image's reference for a version's tag.
func Image(tag string) string { return "autoservice-app:" + tag }

// HasImage says whether the app image of tag is on this computer.
func (s Stack) HasImage(ctx context.Context, tag string) bool {
	c := exec.CommandContext(ctx, s.Docker, "image", "inspect", "--format", "{{.Id}}", Image(tag))
	if s.Prepare != nil {
		s.Prepare(c)
	}
	return c.Run() == nil
}

// Up brings both containers up with the app image of tag, building it first when it is missing — never asking a
// registry for it (it exists nowhere but here).
func (s Stack) Up(ctx context.Context, tag string) error {
	if !s.HasImage(ctx, tag) {
		if err := s.Build(ctx, tag); err != nil {
			return err
		}
	}
	return s.run(ctx, tag, "up", "-d", "--no-build", "--remove-orphans")
}

// Migrate runs the migrations in a one-off container of tag's image, beside the running app (B-LAUNCH-9).
func (s Stack) Migrate(ctx context.Context, tag string) error {
	if err := s.run(ctx, tag, "up", "-d", "db"); err != nil {
		return err
	}
	return s.run(ctx, tag, "run", "--rm", "--no-deps", "-T", "app", "php", "artisan", "migrate", "--force")
}

// Seed fills the start data, on the first run only (B-LAUNCH-6): the seed brings back what a person deleted on purpose.
func (s Stack) Seed(ctx context.Context, tag string) error {
	return s.run(ctx, tag, "exec", "-T", "app", "php", "artisan", "db:seed", "--force")
}

// SeedDemo loads the demo data (D-AS-53, B-DEMO-8): DemoSeeder, the one way the demo enters a production database —
// every row recorded, so the admin's header button removes it.
func (s Stack) SeedDemo(ctx context.Context, tag string) error {
	return s.run(ctx, tag, DemoArgs()...)
}

// DemoArgs is SeedDemo's compose command.
func DemoArgs() []string {
	return []string{"exec", "-T", "app", "php", "artisan", "db:seed", "--class=DemoSeeder", "--force"}
}

// HasData says whether the (migrated) database already holds accounts — a seed is then never run again, even when
// the launcher's state was lost (B-LAUNCH-6). It reads through psql in the db container, with its own credentials.
func (s Stack) HasData(ctx context.Context, tag string) (bool, error) {
	if err := s.run(ctx, tag, "up", "-d", "db"); err != nil {
		return false, err
	}
	c := s.cmd(ctx, tag, "exec", "-T", "db", "sh", "-c",
		`psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tAc "select count(*) from users"`)
	out, err := c.Output()
	if err != nil {
		return false, fmt.Errorf("reading the accounts: %w", err)
	}
	return ParseCount(out) > 0, nil
}

// ParseCount reads psql's -tA number (0 for anything else).
func ParseCount(out []byte) int {
	n := 0
	for _, r := range strings.TrimSpace(string(out)) {
		if r < '0' || r > '9' {
			return 0
		}
		n = n*10 + int(r-'0')
	}
	return n
}

// DataVolumeExists says whether the database's volume is on this computer (it outlives the launcher's files).
func (s Stack) DataVolumeExists(ctx context.Context) bool {
	c := exec.CommandContext(ctx, s.Docker, "volume", "inspect", DataVolume)
	if s.Prepare != nil {
		s.Prepare(c)
	}
	return c.Run() == nil
}

// DataVolume is the database volume's name (compose's project «autoservice», volume «pgdata»).
const DataVolume = "autoservice_pgdata"

// SyncAccess gives the role admin every permission of the running version's config/permissions.php (AccessSync),
// the part of the seed every version needs — a new page's key — without the rest of the seed (B-LAUNCH-7).
func (s Stack) SyncAccess(ctx context.Context, tag string) error {
	return s.run(ctx, tag, "exec", "-T", "app", "php", "artisan", "tinker", "--execute=app(App\\Access\\AccessSync::class)->sync();")
}

func (s Stack) Stop(ctx context.Context, tag string) error { return s.run(ctx, tag, "stop") }

// Logs writes the last n lines of the app's log to w.
func (s Stack) Logs(ctx context.Context, tag string, n int, w io.Writer) error {
	c := s.cmd(ctx, tag, "logs", "--no-color", fmt.Sprintf("--tail=%d", n), "app")
	c.Stdout, c.Stderr = w, w
	return c.Run()
}

// RemoveImage drops an old version's image (the one before the previous), so the disk keeps two.
func (s Stack) RemoveImage(ctx context.Context, tag string) error {
	c := exec.CommandContext(ctx, s.Docker, "image", "rm", Image(tag))
	if s.Prepare != nil {
		s.Prepare(c)
	}
	return c.Run()
}

// PS reads the containers' state.
func (s Stack) PS(ctx context.Context, tag string) ([]trennity.Container, error) {
	c := s.cmd(ctx, tag, "ps", "--all", "--format", "json")
	out, err := c.Output()
	if err != nil {
		return nil, err
	}
	return ParsePS(out)
}

// ParsePS reads `docker compose ps --format json`: one object per line (compose ≥ 2.21) or one array (older).
func ParsePS(out []byte) ([]trennity.Container, error) {
	type row struct {
		Service string `json:"Service"`
		State   string `json:"State"`
		Health  string `json:"Health"`
	}
	var rows []row
	trimmed := bytes.TrimSpace(out)
	if len(trimmed) == 0 {
		return []trennity.Container{}, nil
	}
	if trimmed[0] == '[' {
		if err := json.Unmarshal(trimmed, &rows); err != nil {
			return nil, err
		}
	} else {
		sc := bufio.NewScanner(bytes.NewReader(trimmed))
		sc.Buffer(make([]byte, 0, 64*1024), 1<<20)
		for sc.Scan() {
			line := bytes.TrimSpace(sc.Bytes())
			if len(line) == 0 {
				continue
			}
			var r row
			if err := json.Unmarshal(line, &r); err != nil {
				return nil, err
			}
			rows = append(rows, r)
		}
	}
	out2 := make([]trennity.Container, 0, len(rows))
	for _, r := range rows {
		out2 = append(out2, trennity.Container{Service: r.Service, State: r.State, Health: r.Health})
	}
	return out2, nil
}

// Healthy waits until the app answers its health route (Laravel's /up) with 200, or HealthMax passes.
func (s Stack) Healthy(ctx context.Context) error {
	return WaitHTTP(ctx, s.HealthURL, s.HealthMax, 2*time.Second)
}

// WaitHTTP polls url until a 200, the context ends or max passes.
func WaitHTTP(ctx context.Context, url string, max, every time.Duration) error {
	ctx, cancel := context.WithTimeout(ctx, max)
	defer cancel()
	client := &http.Client{Timeout: 5 * time.Second}
	var last error
	for {
		req, _ := http.NewRequestWithContext(ctx, http.MethodGet, url, nil)
		resp, err := client.Do(req)
		if err == nil {
			io.Copy(io.Discard, io.LimitReader(resp.Body, 1<<16))
			resp.Body.Close()
			if resp.StatusCode == http.StatusOK {
				return nil
			}
			last = fmt.Errorf("HTTP %d", resp.StatusCode)
		} else if ctx.Err() == nil || last == nil {
			// a request cut by the deadline itself says less than the answer before it
			last = err
		}
		select {
		case <-ctx.Done():
			return fmt.Errorf("%s did not answer in %s: %v", url, max, last)
		case <-time.After(every):
		}
	}
}

// tailBuffer keeps the last lines of a command's output for its error message.
type tailBuffer struct{ b []byte }

func (t *tailBuffer) Write(p []byte) (int, error) {
	t.b = append(t.b, p...)
	if len(t.b) > 8192 {
		t.b = t.b[len(t.b)-8192:]
	}
	return len(p), nil
}

func (t *tailBuffer) last() string {
	lines := strings.Split(strings.TrimSpace(string(t.b)), "\n")
	if len(lines) > 5 {
		lines = lines[len(lines)-5:]
	}
	s := strings.TrimSpace(strings.Join(lines, "\n"))
	if s == "" {
		return ""
	}
	return "\n" + s
}
