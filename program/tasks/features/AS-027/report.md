# AS-027 — report (2026-12-12)

The launcher speaks English (D-AS-54). Chat: Opus 5.5 (`claude-opus-5-5`), branch `as-027` from `main` at `448ab46`.

## Done

| Item | What | Commit |
|---|---|---|
| 1. The texts and the README | `launcher/cmd/autoservice/texts.go`: every one of the 55 lines the person reads in plain, short English — the meaning, the order and the placeholders kept; the two questions end with `[y/n]`. The menu: 1 Open · 2 Update · 3 Stop · 4 Log · 5 Exit. **Plain ASCII**: no `« » … — – →` either — an old console font (Windows 10's conhost) may lack them as it lacked the Armenian letters, so the dashes are `-`, the quotes `'…'`, the arrows `->`. `yes()` unchanged: `y`, `yes`, `1` and the Armenian `ա`, `այո` are a yes (its comment says so). `bin/package-zip.sh`: `ԿԱՐԴԱ.txt` → `README.txt` in English (UTF-8 with BOM, CRLF, as before), the zip's check names it. | `1da9041` |
| 2. Tests | `texts_test.go`: every string constant of `texts.go` (read with `go/parser`, so a new text cannot slip past) and every update reason is printable ASCII; the questions end with `[y/n]` and `yes()` reads it. Proven to fail on an Armenian text (put in, red, taken out). `update_test.go` compares the new «Going back failed too». | `1da9041` |
| The law | B-LAUNCH-1, -2, -3, -4, -6, -8, -9, -11, -12 and § 19's head quote the English texts; § 19 says the words are English plain ASCII (*amended AS-027*); B-LAUNCH-2 names the answers a yes takes. No id added or removed. | `1da9041` |

### Deviations (texts only, outside the pre-approved list — recorded, not logic)

1. **`launcher/internal/update/update.go`** — the six reasons of a failed update (`Decide`) and «Going back failed too» were
   Armenian and printed to the person through `txtUpdateFail`; left, the update's failure would still show «?????». Only
   the string literals and two comments changed.
2. **`launcher/TRENNITY.md`** — it quoted the Armenian lines and asked trennity for Armenian `notes`, which the launcher
   prints as «What is new: …» on the same console. The quotes are now the English texts, and `notes` is **English, plain
   ASCII** (D-AS-54). Trennity's side is not built yet, so nothing running changes; its ticket reads the contract as it is now.
3. **`launcher/internal/winsys/winsys_windows.go`** — one comment («so the Armenian lines print as letters»).
4. **BACKLOG B-038** («Armenian lines may show as boxes on Windows 10») moved to `closed/2026-12.md`: this ticket is its fix.

## Tests

| Run | Result |
|---|---|
| `go test ./...` (launcher, 10 packages) | green |
| `go vet ./...` on linux and `GOOS=windows`; `gofmt -l` | clean |
| `bin/package-zip.sh <throwaway ed25519 key> https://trennity.example.am` (under the heavy lock) | the `.exe` cross-built (windows/amd64), «1187 files checked: no secret file, no private key outside autoservice.exe»; the only warning: HEAD not on origin/main (a branch commit — expected) |
| The zip read back | top level `README.txt`, `autoservice.exe`, `launcher.json`, `version.txt`; `README.txt` has the BOM, CRLF, ASCII only, the three steps in English; the `.exe` holds «[y/n]», «There is no such choice», «Going back failed too» and not «Ընտրեք». The zip and the key removed after. |
| `php artisan test`, `npm test`, `npm run build` | not run: no PHP, TS or Vue changed (depth narrow). `law.test.ts` checks the rule ids, none changed. |

## Review

None: a texts-only change (task.md Item 3); the diff beyond texts is one test file.

## For the owner

**Landing.** The dry run (`git merge --no-ff --no-commit as-027` in a throwaway worktree of `main` at `448ab46`):
**clean**; removed after. AS-026 (not started yet) also touches `launcher/` and B-LAUNCH-6: when it lands after this one,
its new launcher lines are written in English (the test fails on anything else). The clean-up after the merge:

```sh
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-027/wt
git -C /home/mush/projects/autoservice branch -d as-027
rm -rf /home/mush/projects/.work/as-027
```

Նոր zip՝ իրական բանալիով, նշանակման (landing) և push-ից հետո։

```zipup-owner
id: AS-027-zip
kind: command
cwd: /home/mush/projects/autoservice
run: bin/package-zip.sh ~/.ssh/autoservice_deploy https://<trennity's address>
does: after as-027 is landed and main is on GitHub — builds the English autoservice.exe with the read-only key inside and makes dist/autoservice-<version>.zip with README.txt
expect: "… files checked: no secret file, no private key outside autoservice.exe" and the zip's path; no WARNING about origin/main
reversible: yes — the zip is a local file
```

Ստուգելու ցանկը՝ նույն Windows 10 համակարգչում, որտեղ «?????» էր։

```zipup-checks
ticket: AS-027
list: the English launcher on Windows 10
where: the Windows 10 computer of the screenshot, the new zip
- README.txt | opens in Notepad, three steps in English
- autoservice.exe, a double-click | every line in readable English, no «?»
- WSL 2 missing | «WSL 2 (the Linux layer Docker runs on) is not installed.» then «Install it now? … [y/n]»; y installs, then «Done. Restart the computer…»
- after the restart, a double-click | it goes on (Docker, then the first build)
- the menu | 1 Open · 2 Update · 3 Stop · 4 Log · 5 Exit; a wrong number says «There is no such choice…»
```

### Ինչ փոխվեց

- autoservice.exe — բոլոր տողերը անգլերեն են և Windows 10-ում կարդացվում են (առաջ՝ «?????»)
- autoservice.exe, WSL 2-ի և Docker-ի հարցերը — պատասխանը `y` / `n` (հայերեն «ա» / «այո»-ն էլ է ընդունվում) (առաջ՝ `[ա/ո]`)
- autoservice.exe, ցանկը — Open · Update · Stop · Log · Exit (առաջ՝ Բացել · Թարմացնել · Կանգնեցնել · Մատյան · Ելք)
- autoservice.exe, թարմացման սխալները — անգլերեն են (առաջ՝ հայերեն)
- zip-ը — ԿԱՐԴԱ.txt-ի փոխարեն README.txt՝ անգլերեն (առաջ՝ հայերեն)
