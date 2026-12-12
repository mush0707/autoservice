# AS-028 — the launcher's Docker Desktop download resumes and retries instead of failing

| Field | Value |
|---|---|
| Type / version | bugs · Unassigned |
| Branch | `as-028` from `main` in `/home/mush/projects/.work/as-028/wt`. Never push. Never `git stash`. |
| Model / effort | opus / medium; say in the first answer which model the chat runs on |
| Complexity | 2 |
| Depth | `narrow` |
| Needs | AS-027 on `main`. AS-026 also touches `launcher/` (the seed step): touch only the download's files below |
| Read only | AS-025's report, `launcher/internal/winsys/winsys.go` (the download at ~line 137), `launcher/cmd/autoservice/main.go`'s Docker step |
| Pre-approved | `launcher/internal/winsys/winsys.go` (and a new `download.go` beside it), their Go tests, `texts.go` new lines for the retry (English, D-AS-54), the B-LAUNCH rule of the download amended in behaviours.md |
| Not pre-approved | any other launcher step (→ STOP) |

## The bug (the owner, Windows 10 Pro 19045, 2026-12-12)
`Downloading Docker Desktop… 90% (519 / 576 MB)` then `The installation failed. (read tcp …:443: wsarecv: A connection
attempt failed because the connected party did not properly respond…)`. One dropped connection loses the whole 576 MB;
the next run starts from 0.

## Task
- The download writes to `<file>.part` and **resumes** with an HTTP `Range` request from its size (a server answering
  200 instead of 206 → start over); a **stall timeout** (no bytes for 60 s) instead of one 60-min ceiling; **up to 5
  retries** with a growing wait (5, 10, 20, 40, 60 s), each said in one line («Connection lost at 90%. Retrying in 10 s
  (2 of 5)…»); the `.part` kept between runs, so a new run continues; the checksum / signature check (as AS-025) only on
  the complete file, a mismatch deletes it and starts over once; after the last retry: «Could not download Docker
  Desktop. Check the internet connection and run autoservice.exe again — it continues where it stopped. Or install
  Docker Desktop yourself from https://www.docker.com/products/docker-desktop/ and run autoservice.exe again.»
- Go tests on an `httptest` server that drops the connection mid-file, answers 200 to a Range, and stalls.
- `go test ./...` green; the `.exe` cross-built.

## Items
1. The download with resume and retries; its tests. 2. **Report** — with the landing block.
