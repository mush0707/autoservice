# AS-025 — the Windows launcher (`.exe`) and the hand-over zip (D-AS-47, -49)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-025` from `main` in `/home/mush/projects/.work/as-025/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 4 — a new Go program, the containers' files, the packaging script |
| Depth | `wide` |
| Needs | — (independent of AS-024; touches none of its files) |
| Read only | D-AS-47, -49; `README.md`, `.env.example`, `composer.json`, `package.json`, `config/database.php` (what the app needs to run) |
| Pre-approved | `launcher/**` (the Go module: `go.mod`, `cmd/autoservice/main.go`, its packages and Go tests); `docker/**` and `docker-compose.yml` (the app image: PHP 8.3-FPM + nginx or `php artisan serve`, Node only at build; PostgreSQL 17; a named volume for the data and `storage/`); `bin/package-zip.sh` (builds the `.exe` with `GOOS=windows GOARCH=amd64`, makes `dist/autoservice-<version>.zip` with the project from `git archive` and the `.exe`); `dist/` in `.gitignore`; Go installed under `~/.local/go` from go.dev's official tarball (checksum checked) if missing; `README.md`'s new section «Windows hand-over» |
| Not pre-approved | building a Docker image on this laptop (the disk is nearly full — `docker compose config` only); a deploy key or any secret in the repository or the zip's committed files; a change of the app's code; trennity's own code (→ STOP) |

## Task
**The `.exe`** (`autoservice.exe`, one file, a console window with plain HY lines, no GUI library), run by a double-click:
1. **Check and install:** Windows 10 / 11 64-bit; WSL 2 and Docker Desktop — when missing, download Docker Desktop's
   official installer, run it with the person's consent (UAC), wait, and say when a restart is needed (then continue on
   the next run); git is not required (the update uses the embedded key through go-git or the archive, see 3).
2. **Bring the project up:** the first run writes `.env` (a fresh `APP_KEY`, a random database password — kept only on
   that machine), `docker compose up -d`, waits for the health check, runs the migrations and the seed once, opens
   `http://localhost:8000` in the browser. Next runs: up, migrate, open. A menu: Բացել · Թարմացնել · Կանգնեցնել ·
   Մատյան (the last 200 log lines) · Ելք.
3. **Update (pull):** from `git@github.com:mush0707/autoservice.git` `main` with a **read-only deploy key** put into the
   binary at packaging (`-ldflags` / `embed` from a path given to `bin/package-zip.sh`, never committed); fetch →
   rebuild → migrate → up, keeping the database volume; on a failure the previous version stays running and the reason
   is said.
4. **Connect to trennity:** at start and after an update, `GET <trennity>/api/autoservice/version` (the latest version
   and its notes) and `POST <trennity>/api/autoservice/heartbeat` (the install's id, its version, the containers'
   state, the last error) — the base URL and a per-install token in a config file next to the `.exe`; **the contract
   written in `launcher/TRENNITY.md`** for trennity's ticket; when trennity cannot be reached the launcher works on and
   says so once.

**The zip:** `bin/package-zip.sh <deploy-key-path> [trennity-url]` → `dist/autoservice-<git describe>.zip` = the
project (`git archive HEAD`, no `.env`, no `vendor`, no `node_modules`) + `autoservice.exe` + `ԿԱՐԴԱ.txt` (three
steps in Armenian).

**Tests:** Go unit tests for the steps' logic (env writing, version compare, the update's rollback decision, the
trennity client against an `httptest` server); `docker compose config` valid; the `.exe` cross-built; the zip made with a
throwaway key and its listing checked (no secret files). The app's `php artisan test`, `npm test`, `npm run build` stay
green.

**Acceptance (the owner):** on a Windows machine — unzip, double-click, Docker installed if missing, the app opens at
`localhost:8000`, login works; «Թարմացնել» after a new commit on GitHub brings it in.

## Items
1. The compose files and the app's image definition.
2. The Go launcher with its tests; `TRENNITY.md`.
3. The packaging script; the zip made and listed.
4. **Review** — the reviewer (`wide`, security first: the key, the `.env`, the downloads' checksums).
5. **Report** — with the landing block, the owner's steps on Windows, and what trennity's ticket must build.
