# The launcher ↔ trennity contract

What `autoservice.exe` (AS-025, D-AS-49 (1a)) asks of trennity's server, for **trennity's own ticket** to build. The
launcher is written to this file; trennity being down, slow or not configured never stops it (B-LAUNCH-11) — the person
hears it once a run and works on. Code: `launcher/internal/trennity/` (the client and its tests against an `httptest`
server, which are the executable form of this contract).

## Configuration on the client's machine

`launcher.json` beside the `.exe` — `bin/package-zip.sh <key> <trennity-url>` writes the address, the token is filled
per install:

```json
{ "trennity_url": "https://trennity.example.am", "token": "<the install's token>" }
```

Without `trennity_url` or `token` the launcher does not call trennity at all (it says so once).

## Authentication

Every request carries:

| Header | Value |
|---|---|
| `Authorization` | `Bearer <token>` — one token per install, issued by trennity (its admin makes it and gives it with the zip) |
| `X-Install-Id` | the install's id: a UUID v4 the launcher draws on its first run and keeps in `launcher-state.json` |
| `Accept` | `application/json` |

Trennity answers **401** to a missing or unknown token and **403** to a token revoked; the launcher shows neither as an
error to the person beyond the one «Could not connect to trennity» line. HTTPS only (the packaging refuses another
scheme). Timeouts: 10 s a version request, 15 s a heartbeat.

## Versions

A version is named by **the number of commits on `main` up to it** (`git rev-list --count <commit>`, growing with every
commit) and the commit: the label `r<number>-<commit 7>`, e.g. `r204-9d3976f`. The launcher compares numbers only: a
higher number is newer; the same number with another commit (main rewritten) is not offered (`launcher/internal/version`).

## `GET /api/autoservice/version`

The latest version the install should run.

```json
{
  "version": "r210-abcdef1",
  "number": 210,
  "commit": "abcdef1234567890abcdef1234567890abcdef12",
  "notes": "A return window in the warehouse exit. The part search finds old codes too.",
  "released_at": "2026-12-20T10:00:00Z"
}
```

| Field | Type | Rule |
|---|---|---|
| `version` | string | the label; required |
| `number` | int | required (the launcher reads it from `version` when it is 0) |
| `commit` | string | the full hash (7 or more hex digits accepted) |
| `notes` | string | English, plain ASCII text (D-AS-54: Windows' console has no Armenian letters), at most ~500 characters — printed to the person as «What is new: …» |
| `released_at` | string | RFC 3339, UTC |

200 with the body; any other status is «unreachable». The launcher asks at its start; when the number is higher than
the running one it says «A new version is available: r210-abcdef1. Choose 'Update'.» and the notes. **The update itself never
goes through trennity**: «Update» pulls `main` from GitHub with the deploy key (B-LAUNCH-8) — trennity only tells.
Trennity's ticket decides where its «latest» comes from (GitHub's `main` read with its own key, or set by hand when a
version is released to clients).

## `POST /api/autoservice/heartbeat`

The install's state. Sent at the launcher's start (`start`), after an update (`update` or `update_failed`), after
«Stop» (`stop`) and at «Exit» (`exit`).

```json
{
  "install_id": "3f1c2a9e-8b7d-4c1e-9a2b-5d6e7f8a9b0c",
  "version": "r204-9d3976f",
  "number": 204,
  "commit": "9d3976f0123456789abcdef0123456789abcdef0",
  "launcher": "9d3976f",
  "os": "Windows 11 (build 26100) amd64",
  "containers": [
    { "service": "app", "state": "running", "health": "healthy" },
    { "service": "db", "state": "running", "health": "healthy" }
  ],
  "last_error": null,
  "event": "start",
  "at": "2026-12-12T09:30:00Z"
}
```

| Field | Type | Rule |
|---|---|---|
| `install_id` | string | the UUID of `X-Install-Id` |
| `version`, `number`, `commit` | string, int, string | what runs now; `"unknown"`, 0, `""` before the first version is known |
| `launcher` | string | the `.exe`'s own version (`git describe` at packaging) |
| `os` | string | Windows' name and build, the architecture |
| `containers` | array | `docker compose ps --all`: `service`, `state` (`running`, `exited`, …), `health` (`healthy`, `unhealthy`, `starting`, or `""`); `[]` when Docker does not answer |
| `last_error` | string or null | the last failure the person saw (a start, an update — its step and reason), cleared by the next success |
| `event` | string | `start`, `update`, `update_failed`, `stop`, `exit` |
| `at` | string | RFC 3339, UTC, the client's clock |

Trennity answers **204** (or any 2xx; the body is ignored). It keeps the last heartbeat per install (and, its ticket
decides, a history), so the owner sees each client's version, state and last error. No personal or business data of
the car service is ever sent — only the fields above.

## What trennity's ticket builds

1. A table of installs (id, token hash, name of the client, created, revoked) and an admin action that makes a token.
2. The two routes above with the bearer check, a rate limit (a launcher sends a few requests a day), and the 401 / 403.
3. «Latest version»: the label, number, commit, notes — set when a version is released to clients.
4. A page listing the installs: the client, its version against the latest, its containers, `last_error`, the last
   heartbeat's time (an install silent for over a day marked).
