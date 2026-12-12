# AS-025 — review

## Review 2026-12-12 (independent reviewer subagent, opus)

Base `1c6e2c1`, reviewed at `b7fedc6`; the instructions `program/review/README.md`, security first (the key, the env
file, the downloads). No blocker; 10 findings. Every finding checked against the code before its verdict.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. The deploy key stays in Go's build cache after packaging (the compiled `secret` package) | `bin/package-zip.sh` (the `go build`) | Fix: the build gets `GOCACHE` inside the stage, removed with it; checked — the key's text is in no file of `~/.cache/go-build` after a run | faf365f |
| 2. A window closed during an update leaves the state on the old version while files / image / schema moved | `cmd/autoservice/main.go` `menuUpdate`, `prepare`; `state.State.UpdatingFrom` | Fix: the update's start is saved; the next start puts the files back and runs the version it started from (B-LAUNCH-9) | faf365f |
| 3. A rollback after migrate puts the previous code on a migrated schema; «migrations only add» is not true here | `internal/update/update.go` `Decide`; the law | Fix (the rule): B-LAUNCH-13 — a migration keeps the previous version working (expand, then contract), a review check line; the message says the database stays on the new structure. A dump/restore is BACKLOG B-037 | faf365f |
| 5. The signer check by a regex over the whole DN can be met by a quoted CN | `internal/winsys/winsys.go` `CheckSignature` | Fix: `SplitDN` honours quotes, exactly one `O=` must be Docker Inc; tests with the forged subjects | faf365f |
| 6. PowerShell's typographic single quotes not doubled | `winsys.PSQuote` | Fix: ’ ‘ ‚ ‛ doubled too | faf365f |
| 7. Every `Start-Process` failure reported as «UAC declined» | `winsys.ElevatedScript`, `runElevated` | Fix: 1223 only for ERROR_CANCELLED in the exception chain, else exit 9009 with the reason | faf365f |
| 8. A lost state file runs the seed again; a lost env file gives a password the database refuses | `main.go` `bringUp`, `prepare`; `compose.HasData`, `DataVolumeExists` | Fix: no seed on a database holding an account; a missing env file with the volume present is refused in words (B-LAUNCH-4, -6) | faf365f |
| 9. Health fixed to 127.0.0.1 breaks a LAN-only `APP_BIND`; a rollback of an unknown version brings up «unknown» | `main.go` `prepare`; `update.fail` | Fix: health asked where the app listens; `Version.Tag()` («local» when unknown) used by both | faf365f |
| 10. Small divergences: the heartbeat's 15 s capped at 10 s; a bare Enter exits; no version GET after an update; `repository` undocumented; http trennity accepted at runtime; failed images kept | `trennity.go`, `main.go`, README, the law | Fix each: the client's ceiling 30 s (contexts set 10 / 15 s); Enter shows the menu; `offer` after an update; README and B-LAUNCH-8; HTTPS only (loopback excepted); a failed version's image removed | faf365f |

### Owner

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 4. A client's install seeds the admin with the public password `password` | `DatabaseSeeder::ADMIN_PASSWORD`; the launcher's seed | Owner: what a client's first login is — a choice of access. Meanwhile the app listens on 127.0.0.1 only and every start warns when `APP_BIND` opens it (faf365f); BACKLOG B-034 | `zipup-stop` AS-025-Q1 in report.md |
