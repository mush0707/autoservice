# AS-028 — review

## Review 2026-12-12 (general-purpose reviewer subagent, opus; instructions program/review/README.md; base 0859754 → 54652c3)

No high finding. The reviewer confirmed the Range / If-Range / 206 / 200 / 416 handling, the stall timer, the retry
count, the cancellation and the tests' proof of the drop, 200-to-Range and stall cases.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1 (medium) A check that cannot run (PowerShell blocked) deleted the file and downloaded 576 MB again, then said «not Docker's» | `download.go` `Download`; `winsys_windows.go` `VerifyInstaller` | Fix — `ErrCannotCheck`: the file is kept as the `.part`, the error returned at once | dbc6501 |
| 2 (medium) A complete download thrown away by a later failure (refused UAC, failed install, closed window) | `main.go` `installDocker`; `download.go` `Download` | Fix — `KeepForNextRun` after a failed install; a complete file left by a closed window goes back to the `.part`, the server's 416 finds it whole, it is checked again; `Discard` only after a successful install | dbc6501 |
| 3 (low) Two failure lines after a second failed check | `main.go` `installDocker` | Fix — `errSaid` | dbc6501 |
| 4 (low) A download refused for good (4xx, disk) had no way out | `main.go`, `texts.go` `txtDownloadNo` | Fix — the line names the manual-install address | dbc6501 |
| 6 (low) «Continuing the earlier download» said on every retry; «at 0%» after a 416 / wrong offset | `download.go` `attempt` | Fix — said only on a run's first attempt; the total reset with a deleted `.part` (a 503 still reads «Connection lost», the ticket's wording) | dbc6501 |
| 7 (low) The stall test's 200 ms could fire during the TLS handshake on a busy machine | `download_test.go` `TestDownloadStall` | Fix — 1 s | dbc6501 |
| 8 (low) Tests replaced the global `http.DefaultTransport` | `download_test.go` `newServer` | Fix — the package's `client.Transport`, restored in `t.Cleanup` | dbc6501 |
| 9 (low) B-LAUNCH-3 did not name what is not retried | `behaviours.md` B-LAUNCH-3 | Fix — 4xx / plain-HTTP redirect / disk not retried, the 5 retries per run, 416 at its size complete, the kept file | dbc6501 |
| 10 (low) `main.go` is outside Pre-approved | `main.go` `installDocker`, `installFailed` | Fix — named as a deviation in the report and the ledger (the change stays inside the Docker download step) | report.md |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 5 (low) The retry count is not reset when an attempt made progress | `download.go` `fetch` | Kept — the ticket says «up to 5 retries»; the `.part` makes the next run continue, and B-LAUNCH-3 now says the count is per run | — |
