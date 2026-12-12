package source

import (
	"context"
	"crypto/ed25519"
	"crypto/rand"
	"os"
	"path/filepath"
	"testing"
	"time"

	"github.com/go-git/go-git/v5"
	"github.com/go-git/go-git/v5/plumbing/object"
	"golang.org/x/crypto/ssh"
)

// upstream makes a repository with the given commits (each a content of app.txt) and returns its path and hashes.
func upstream(t *testing.T, contents ...string) (string, []string) {
	t.Helper()
	dir := t.TempDir()
	repo, err := git.PlainInitWithOptions(dir, &git.PlainInitOptions{InitOptions: git.InitOptions{DefaultBranch: "refs/heads/main"}})
	if err != nil {
		t.Fatal(err)
	}
	wt, _ := repo.Worktree()
	var hashes []string
	for i, c := range contents {
		os.WriteFile(filepath.Join(dir, "app.txt"), []byte(c), 0o644)
		wt.Add("app.txt")
		h, err := wt.Commit("c"+string(rune('0'+i)), &git.CommitOptions{Author: &object.Signature{Name: "t", Email: "t@t", When: time.Now()}})
		if err != nil {
			t.Fatal(err)
		}
		hashes = append(hashes, h.String())
	}
	return dir, hashes
}

func TestFetchCheckoutKeepsUntracked(t *testing.T) {
	up, hs := upstream(t, "v1", "v2", "v3")
	// the zip: version 2's files in app/, no repository; the launcher's env file beside app/, never inside it — a
	// forced checkout removes what the commit does not track (go-git's hard reset), so app/ holds the project only
	root := t.TempDir()
	proj := filepath.Join(root, "app")
	os.Mkdir(proj, 0o755)
	os.WriteFile(filepath.Join(proj, "app.txt"), []byte("v2"), 0o644)
	envPath := filepath.Join(root, "autoservice.env")
	os.WriteFile(envPath, []byte("DB_PASSWORD=secret"), 0o600)

	g := Git{Dir: proj, URL: up}
	if _, ok, _ := g.Head(); ok {
		t.Fatal("a zip folder has no head")
	}
	v, err := g.Fetch(context.Background())
	if err != nil {
		t.Fatal(err)
	}
	if v.Number != 3 || v.Commit != hs[2] {
		t.Fatalf("Fetch = %+v, want r3 %s", v, hs[2])
	}
	if b, _ := os.ReadFile(filepath.Join(proj, "app.txt")); string(b) != "v2" {
		t.Fatal("Fetch changed a file")
	}

	if err := g.Checkout(context.Background(), hs[2]); err != nil {
		t.Fatal(err)
	}
	if b, _ := os.ReadFile(filepath.Join(proj, "app.txt")); string(b) != "v3" {
		t.Fatalf("after checkout app.txt = %q", b)
	}
	if b, _ := os.ReadFile(envPath); string(b) != "DB_PASSWORD=secret" {
		t.Fatal("the env file beside the project was touched")
	}
	head, ok, err := g.Head()
	if err != nil || !ok || head.Number != 3 {
		t.Fatalf("Head = %+v %v %v", head, ok, err)
	}

	// the rollback: back to version 2
	if err := g.Checkout(context.Background(), hs[1]); err != nil {
		t.Fatal(err)
	}
	if b, _ := os.ReadFile(filepath.Join(proj, "app.txt")); string(b) != "v2" {
		t.Fatalf("after rollback app.txt = %q", b)
	}

	// a commit that is not in the history is refused, nothing changes
	if err := g.Checkout(context.Background(), "0123456789012345678901234567890123456789"); err == nil {
		t.Fatal("an unknown commit accepted")
	}

	// a second fetch with nothing new is not an error
	if v2, err := g.Fetch(context.Background()); err != nil || v2.Commit != hs[2] {
		t.Fatalf("second Fetch = %+v, %v", v2, err)
	}
}

func TestCheckoutCancelled(t *testing.T) {
	ctx, cancel := context.WithCancel(context.Background())
	cancel()
	if err := (Git{Dir: t.TempDir(), URL: "x"}).Checkout(ctx, "0123456789012345678901234567890123456789"); err == nil {
		t.Fatal("a cancelled checkout ran")
	}
}

func TestHostKeyCallback(t *testing.T) {
	pub, _, _ := ed25519.GenerateKey(rand.Reader)
	known, _ := ssh.NewPublicKey(pub)
	other, _, _ := ed25519.GenerateKey(rand.Reader)
	stranger, _ := ssh.NewPublicKey(other)

	cb, err := HostKeyCallback([]string{string(ssh.MarshalAuthorizedKey(known))})
	if err != nil {
		t.Fatal(err)
	}
	if err := cb("github.com:22", nil, known); err != nil {
		t.Fatalf("the known key refused: %v", err)
	}
	if err := cb("github.com:22", nil, stranger); err == nil {
		t.Fatal("an unknown key accepted")
	}
	if _, err := HostKeyCallback([]string{"not a key"}); err == nil {
		t.Fatal("a broken key list accepted")
	}
	if _, err := HostKeyCallback(GitHubHostKeys); err != nil {
		t.Fatalf("GitHub's keys do not parse: %v", err)
	}
}

func TestBadDeployKey(t *testing.T) {
	g := Git{Dir: t.TempDir(), URL: "git@github.com:mush0707/autoservice.git", Key: []byte("not a key")}
	if _, err := g.Fetch(context.Background()); err == nil {
		t.Fatal("a broken key accepted")
	}
}
