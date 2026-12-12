# AS-025 — decisions

The owner's answers come from D-AS-47 and D-AS-49 (`program/decisions.md`); no STOP was raised. The technical choices
of this ticket, 2026-12-12 (the ticket session, Opus 5.5):

| # | Choice | Why |
|---|---|---|
| T1 | The zip's layout: `autoservice/{autoservice.exe, app/, autoservice.env (first run), launcher.json, launcher-state.json, version.txt, ԿԱՐԴԱ.txt}` — the project in `app/`, the launcher's files beside it | go-git's forced checkout is a hard reset that **removes untracked and ignored files** (`.env` too — caught by the source test); `app/` holds only what git tracks |
| T2 | The env file is `autoservice.env` beside the `.exe`; compose reads it by `--env-file` and `env_file: ${AUTOSERVICE_ENV:-.env}` | T1; a developer's `docker compose config` still reads `.env` |
| T3 | The deploy key is embedded by `go:embed` from `launcher/internal/secret/files/deploy_key` (git-ignored, copied there for the one build, removed by the script's trap; a Go test fails while it exists) — not by `-ldflags -X` | a key on the `go build` / linker command line is readable in `ps` by any local user while it runs |
| T4 | GitHub's three SSH host keys pinned from `https://api.github.com/meta` (read 2026-12-12) | the client has no `known_hosts`; trusting the first key would let a network in the middle take the key's session |
| T5 | Docker Desktop is checked by its Authenticode signature (Valid, `O=Docker Inc`), not a pinned SHA-256 | the official URL serves the latest build; a pinned hash breaks with every Docker release. The SHA-256 is written to `launcher.log` |
| T6 | A version is `r<commits on main>-<commit 7>`; the zip carries `version.txt` (`<commit> <number>`) | a monotonic number to compare without tags; the same count `git rev-list --count` and go-git's log walk give |
| T7 | One image tag per version (`autoservice-app:r206-b7fedc6`); the update builds beside the running one, migrates in a `run --rm` container, then swaps; two images kept | B-LAUNCH-9: a failed build or migration never touches the running app |
| T8 | The seed runs once (state `seeded`); the access sync on every start and update through `php artisan tinker --execute=…AccessSync…->sync()` | the full seed brings back a make `as:forget-make` removed; the app's code was not to change (an `as:sync-access` command is BACKLOG B-036) |
| T9 | `php artisan serve` with `PHP_CLI_SERVER_WORKERS=4` in one PHP 8.3 CLI image, not FPM + nginx | one container, no process supervisor; a car service's few users; the ticket allowed either |
| T10 | The app binds to `127.0.0.1` by default (`APP_BIND` in the env file opens it) | the seeded admin password is known (BACKLOG B-034) |
| T11 | Go 1.27.5 installed under `~/.local/go` from go.dev's tarball, its SHA-256 checked against go.dev's JSON (`174b28ea…ff91`) | the ticket's pre-approval |
