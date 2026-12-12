# AS-028 — report (2026-12-12)

Model: Claude Opus 5.5 (opus / medium). Branch `as-028` in `/home/mush/projects/.work/as-028/wt`, base `0859754`;
commits `54652c3` (the download), `dbc6501` (the review's fixes), and this report's.

## What was done

- **`launcher/internal/winsys/download.go`** (new; the old `Download` moved out of `winsys.go`): the installer is written
  to `<file>.part` and resumed with `Range: bytes=<size>-` plus `If-Range` (the server's strong ETag, else its
  Last-Modified, kept in `<file>.part.tag`); a 206 must start at the `.part`'s size, a 200 starts over, a 416 at the
  `.part`'s own size means it is already whole. **Stall timeout** 60 s (no byte → the connection dropped, also covering
  connect and headers) instead of the 60-min ceiling. **5 retries** after 5, 10, 20, 40, 60 s for a lost connection, a
  stall, a short body, an HTTP 5xx / 408 / 429; an HTTP 4xx, a redirect to plain HTTP or a disk error is not retried.
  The `.part` is kept on a failure, so the next run continues. The **check** (Authenticode, as AS-025) runs only on the
  complete file; a failure deletes it and downloads once more from the start; a check that cannot run keeps the file.
  The SHA-256 for the log is taken from the complete file.
- **`launcher/cmd/autoservice/main.go`** `installDocker` (*deviation*: not in Pre-approved, but the download's lines must
  be said by its caller; the change stays inside the Docker download step — its options, its lines, its errors — plus
  `installFailed`'s early return for a failure already said): the progress, «Continuing the earlier download from 90%»,
  «Connection lost at 90%. Retrying in 10 s (2 of 5)...», the ticket's final line, and a finished but not installed file
  (refused UAC, failed install) kept for the next run instead of deleted.
- **`texts.go`**: five lines (plain ASCII, D-AS-54 — the ticket's «—» written « - »).
- **`winsys_windows.go`** `VerifyInstaller`: one line — a failure to run PowerShell wraps `ErrCannotCheck` (from the review).
- **The law**: B-LAUNCH-3 amended (the resume, the stall, the retries, what is not retried, the kept file).
  `review/README.md` § Check: AS-028's lesson.

## Tests

| Run | Result |
|---|---|
| `go test ./...` (launcher, 10 packages) | green |
| `go test -count=5 ./internal/winsys/ ./cmd/...` | green (no flake) |
| `go vet ./...` on linux and `GOOS=windows` | clean |
| `GOOS=windows GOARCH=amd64 CGO_ENABLED=0 go build -trimpath -ldflags "-s -w" ./cmd/autoservice` | builds, 10.5 MB (without the deploy key; `bin/package-zip.sh` builds the real one) |

The new tests (`download_test.go`, on `httptest` TLS servers): the whole file; plain HTTP, a 404 and a redirect to plain
HTTP refused with no retry; **the connection dropped at 90 %** → one retry asking `bytes=54000-` with `If-Range "v1"`,
the file whole; **a 200 to a Range** → the `.part` thrown away, the file whole; a changed file (another ETag) → starts
over; **a stall** → dropped after the stall time, resumed from 30 000 bytes; 5 retries then `ErrGaveUp` with the `.part`
kept, and the next run continuing from it; a `.part` already whole (416); the check failing once → downloaded again from
the start, twice → `ErrCheckFailed` and nothing left; a check that cannot run → the file kept and the next run fetching
nothing; cancellation during the wait; `Content-Range` parsing. No PHP / Vitest / `npm run build`: no app file changed.
Not proven here: Docker's real CDN honouring Range (it is a standard CDN; a server that does not → a 200 → start over).

## Review

One reviewer (opus), 10 findings: 9 fixed (2 medium — a finished download no longer lost by a later failure, a check
that cannot run no longer a bad file), 1 kept as is (the retry count per run, as the ticket says). [review.md](review.md).

## For the owner

Ինչ փոխվեց
- autoservice.exe-ի Docker Desktop-ի ներբեռնումը — կապը կտրվելիս այլևս չի ձախողվում. սպասում է (5, 10, 20, 40, 60 վ) և շարունակում է նույն տեղից, ամեն փորձը մեկ տողով («Connection lost at 90%. Retrying in 10 s (2 of 5)...») (առաջ՝ 90%-ին «The installation failed» և ամբողջը կորած)
- 60 վայրկյան ոչինչ չեկավ — կապը փակվում ու նորից է փորձվում (առաջ՝ կարող էր կախված մնալ մինչև 60 րոպե)
- 5 փորձից հետո — «Could not download Docker Desktop… run autoservice.exe again — it continues where it stopped», կամ Docker-ը ձեռքով տեղադրելու հասցեն. հաջորդ գործարկումը շարունակում է մնացածից («Continuing the earlier download from 90%») (առաջ՝ զրոյից)
- UAC-ին «ոչ» ասելիս կամ տեղադրումը ձախողվելիս ներբեռնված ֆայլը պահվում է, հաջորդ անգամ նորից չի ներբեռնվում (առաջ՝ ջնջվում էր)

Ստուգելու համար (Windows 10/11, Docker Desktop չտեղադրված, նոր .exe-ով).

```zipup-checks
ticket: AS-028
list: the Docker download resumes
where: a Windows PC without Docker Desktop, the new autoservice.exe
- the download at ~50% | unplug the network for 2 minutes: «Connection lost at …%. Retrying in … s (1 of 5)...» lines appear, then plug it back — it continues from that percent, not from 0
- the download at ~50% | close the window, open autoservice.exe again, answer y: «Continuing the earlier download from …%»
- the end of the download | «Checking the downloaded file's signature (Docker Inc)...» then «Installing Docker Desktop» as before
- the UAC prompt | answer No, open autoservice.exe again, answer y: the signature is checked again with no new download
```

Landing — the dry run (`git merge --no-ff --no-commit as-028` in a throwaway worktree of `main`, removed after):
**clean**. The clean-up after the merge:

```zipup-owner
id: AS-028-cleanup
kind: shell
cwd: /home/mush/projects/autoservice
run: git worktree remove /home/mush/projects/.work/as-028/wt && git branch -d as-028 && rm -rf /home/mush/projects/.work/as-028
does: removes AS-028's worktree, branch and working folder after the planner merged it
expect: no output; `git worktree list` no longer shows as-028
reversible: no (the branch is on main by then)
```

The client gets the fix only with a new zip (`bin/package-zip.sh`): the launcher does not update itself (BACKLOG B-035).
