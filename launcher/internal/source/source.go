// Package source keeps the project's folder (app/ beside the .exe) a checkout of the repository's main (AS-025, B-LAUNCH-8), through go-git:
// no git on the client's machine. The read-only deploy key comes from the .exe (put in at packaging, never in the
// repository); GitHub's host is checked against its published keys, never trusted on first sight.
package source

import (
	"bytes"
	"context"
	"errors"
	"fmt"
	"net"
	"os"
	"path/filepath"

	"github.com/go-git/go-git/v5"
	"github.com/go-git/go-git/v5/config"
	"github.com/go-git/go-git/v5/plumbing"
	"github.com/go-git/go-git/v5/plumbing/object"
	"github.com/go-git/go-git/v5/plumbing/transport"
	gitssh "github.com/go-git/go-git/v5/plumbing/transport/ssh"
	"golang.org/x/crypto/ssh"

	"autoservice/launcher/internal/version"
)

// GitHubHostKeys are github.com's SSH host keys as https://api.github.com/meta published them (read 2026-12-12).
// A key GitHub rotates needs a new .exe — the connection is refused rather than trusted blindly.
var GitHubHostKeys = []string{
	"ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOMqqnkVzrm0SdG6UOoqKLsabgH5C9okWi0dh2l9GKJl",
	"ecdsa-sha2-nistp256 AAAAE2VjZHNhLXNoYTItbmlzdHAyNTYAAAAIbmlzdHAyNTYAAABBBEmKSENjQEezOmxkZMy7opKgwFB9nkt5YRrYMjNuG5N87uRgg6CLrbo5wAdT/y6v0mKV0U2w0WZ2YB/++Tpockg=",
	"ssh-rsa AAAAB3NzaC1yc2EAAAADAQABAAABgQCj7ndNxQowgcQnjshcLrqPEiiphnt+VTTvDP6mHBL9j1aNUkY4Ue1gvwnGLVlOhGeYrnZaMgRK6+PKCUXaDbC7qtbW8gIkhL7aGCsOr/C56SJMy/BCZfxd1nWzAOxSDPgVsmerOBYfNqltV9/hWCqBywINIR+5dIg6JTJ72pcEpEjcYgXkE2YEFXV1JHnsKgbLWNlhScqb2UmyRkQyytRLtL+38TGxkxCflmO+5Z8CSSNY7GidjMIZ7Q4zMjA2n1nGrlTDkzwDCsw+wqFPGQA179cnfGWOWRVruj16z6XyvxvjJwbz0wQZ75XK5tKSb7FNyeIEs4TT4jk+S4dhPeAUC5y+bDYirYgM4GC7uEnztnZyaVWQ7B381AK4Qdrwt51ZqExKbQpTUNn+EjqoTwvqNj4kqx5QUCI0ThS/YkOxJCXmPUWZbhjpCg56i+2aB6CmK2JGhn57K5mj0MNdBXA4/WnwH6XoPWJzK5Nyu2zB3nAZp+S5hpQs+p1vN1/wsjk=",
}

const branch = "main"

// Git is the project's folder as a checkout.
type Git struct {
	Dir string // the project's folder (docker-compose.yml's)
	URL string // git@github.com:mush0707/autoservice.git, or a local path in the tests
	// Key is the deploy key (OpenSSH private key, no passphrase); nil for a local URL.
	Key      []byte
	HostKeys []string // the accepted host keys, authorized_keys form; GitHubHostKeys when nil
}

// HostKeyCallback accepts only the listed keys.
func HostKeyCallback(keys []string) (ssh.HostKeyCallback, error) {
	var allowed [][]byte
	for _, k := range keys {
		pk, _, _, _, err := ssh.ParseAuthorizedKey([]byte(k))
		if err != nil {
			return nil, fmt.Errorf("host key %.30q: %w", k, err)
		}
		allowed = append(allowed, pk.Marshal())
	}
	return func(host string, _ net.Addr, key ssh.PublicKey) error {
		got := key.Marshal()
		for _, a := range allowed {
			if bytes.Equal(a, got) {
				return nil
			}
		}
		return fmt.Errorf("the host %s showed an unknown key %s — refused", host, ssh.FingerprintSHA256(key))
	}, nil
}

func (g Git) auth() (transport.AuthMethod, error) {
	if len(g.Key) == 0 {
		return nil, nil
	}
	pk, err := gitssh.NewPublicKeys("git", g.Key, "")
	if err != nil {
		return nil, fmt.Errorf("the deploy key: %w", err)
	}
	keys := g.HostKeys
	if keys == nil {
		keys = GitHubHostKeys
	}
	cb, err := HostKeyCallback(keys)
	if err != nil {
		return nil, err
	}
	pk.HostKeyCallback = cb
	return pk, nil
}

// open opens the folder's repository, or makes one (the zip's project carries none) with origin set.
func (g Git) open() (*git.Repository, error) {
	repo, err := git.PlainOpen(g.Dir)
	if errors.Is(err, git.ErrRepositoryNotExists) {
		repo, err = git.PlainInit(g.Dir, false)
	}
	if err != nil {
		return nil, err
	}
	remote := &config.RemoteConfig{Name: "origin", URLs: []string{g.URL},
		Fetch: []config.RefSpec{config.RefSpec("+refs/heads/" + branch + ":refs/remotes/origin/" + branch)}}
	if err := remote.Validate(); err != nil {
		return nil, err
	}
	cfg, err := repo.Config()
	if err != nil {
		return nil, err
	}
	cfg.Remotes["origin"] = remote
	return repo, repo.SetConfig(cfg)
}

// Fetch brings origin's main and names its version; no file of the project changes.
func (g Git) Fetch(ctx context.Context) (version.Version, error) {
	repo, err := g.open()
	if err != nil {
		return version.Version{}, err
	}
	auth, err := g.auth()
	if err != nil {
		return version.Version{}, err
	}
	err = repo.FetchContext(ctx, &git.FetchOptions{RemoteName: "origin", Auth: auth, Force: true, Tags: git.NoTags})
	if err != nil && !errors.Is(err, git.NoErrAlreadyUpToDate) {
		return version.Version{}, err
	}
	ref, err := repo.Reference(plumbing.NewRemoteReferenceName("origin", branch), true)
	if err != nil {
		return version.Version{}, fmt.Errorf("origin/%s: %w", branch, err)
	}
	n, err := count(repo, ref.Hash())
	if err != nil {
		return version.Version{}, err
	}
	return version.Version{Number: n, Commit: ref.Hash().String()}, nil
}

// count is `git rev-list --count <hash>`: every commit reachable from it.
func count(repo *git.Repository, h plumbing.Hash) (int, error) {
	it, err := repo.Log(&git.LogOptions{From: h})
	if err != nil {
		return 0, err
	}
	n := 0
	err = it.ForEach(func(*object.Commit) error { n++; return nil })
	return n, err
}

// Checkout puts the files at commit (a detached head). It is a hard reset: a file the commit does not track is
// removed, ignored ones too — so the launcher keeps its own files (the env file, its state) beside the project's folder,
// never in it (B-LAUNCH-4).
func (g Git) Checkout(ctx context.Context, commit string) error {
	if err := ctx.Err(); err != nil {
		return err
	}
	repo, err := g.open()
	if err != nil {
		return err
	}
	h := plumbing.NewHash(commit)
	if _, err := repo.CommitObject(h); err != nil {
		return fmt.Errorf("commit %s is not in the fetched history: %w", commit, err)
	}
	wt, err := repo.Worktree()
	if err != nil {
		return err
	}
	return wt.Checkout(&git.CheckoutOptions{Hash: h, Force: true})
}

// Head names the checked-out version; ok is false while the folder is still the zip's (no repository yet).
func (g Git) Head() (version.Version, bool, error) {
	if _, err := os.Stat(filepath.Join(g.Dir, ".git")); err != nil {
		return version.Version{}, false, nil
	}
	repo, err := git.PlainOpen(g.Dir)
	if err != nil {
		return version.Version{}, false, err
	}
	ref, err := repo.Head()
	if err != nil {
		return version.Version{}, false, nil
	}
	n, err := count(repo, ref.Hash())
	if err != nil {
		return version.Version{}, false, err
	}
	return version.Version{Number: n, Commit: ref.Hash().String()}, true, nil
}
