# AS-027 — the launcher speaks English (D-AS-54)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-027` from `main` in `/home/mush/projects/.work/as-027/wt`. Never push. Never `git stash`. |
| Model / effort | opus / medium; say in the first answer which model the chat runs on |
| Complexity | 1 — texts only |
| Depth | `narrow` |
| Needs | AS-025 on `main`. AS-026 also touches `launcher/` (the seed step, not the texts): touch only the files below |
| Read only | D-AS-54; AS-025's report; the screenshot's lines (WSL missing → ask → install → restart → run again) |
| Pre-approved | `launcher/cmd/autoservice/texts.go` (every text in plain short English), `console.go`'s prompt hint `[y/n]` (the Armenian answers still accepted), `bin/package-zip.sh`'s `ԿԱՐԴԱ.txt` → `README.txt` in English, the Go tests that compare texts, AS-025's B-LAUNCH rules' wording in behaviours.md where it quotes a text |
| Not pre-approved | any change of the launcher's logic (→ STOP) |

## Task
Translate every launcher text to clear English for a non-technical person (e.g. «WSL 2 (the Linux layer Docker runs on)
is not installed. Install it now? Windows will ask for administrator permission. [y/n]»). Keep the meaning, the order and
the placeholders. `go test ./...` green; the `.exe` cross-built; the zip made with a throwaway key and its `README.txt`
checked.

## Items
1. The texts and the README. 2. Tests. 3. **Report** — with the landing block (short; no reviewer round for a texts-only change unless the diff goes beyond texts).
