# AS-025 — report (2026-12-12)

The chat ran on **Opus 5.5** (`claude-opus-5-5`). Branch `as-025` from `main` `1c6e2c1`, commits `2ed5004`, `b7fedc6`,
`faf365f` and the report's commit. No app code changed.

## What was done

1. **The containers** — `docker-compose.yml` (`db`: postgres:17, volume `pgdata`, no published port; `app`: volume
   `storage`, `127.0.0.1:8000`, the image tagged per version `APP_TAG`, the env file from `AUTOSERVICE_ENV`),
   `docker/app/Dockerfile` (Node 22 builds the front; PHP 8.3 CLI with pdo_pgsql, zip, gd, intl, bcmath, opcache;
   `composer install --no-dev`; www-data; a health check on `/up`), `entrypoint.sh` (the caches and `php artisan serve`
   with 4 workers, or a one-off command), `php.ini` (5 MB uploads), `.dockerignore`. `docker compose config` is valid
   (with `.env` and with an outside env file). **The image was not built** (the laptop's disk — the ticket's rule): its
   first build is the owner's first run on Windows.
2. **The launcher** — `launcher/` (Go 1.27.5, go-git v5.19.4, x/sys, x/crypto): `cmd/autoservice` (the console, the
   Armenian texts, the menu Բացել · Թարմացնել · Կանգնեցնել · Մատյան · Ելք), `internal/envfile`, `version`, `update`
   (the steps and the rollback decision), `source` (go-git with the embedded key, GitHub's three host keys pinned),
   `compose`, `trennity`, `state`, `winsys` (Windows ≥ 19045, WSL 2, Docker Desktop's HTTPS download + Authenticode
   check + UAC install, the browser, UTF-8 console), `secret` (the key by `go:embed`). Cross-built with
   `GOOS=windows GOARCH=amd64` (10.5 MB). **`launcher/TRENNITY.md`** — the contract for trennity's ticket.
3. **The packaging** — `bin/package-zip.sh <deploy-key> [trennity-url]` → `dist/autoservice-<git describe>.zip`; made
   with a throwaway key: `dist/autoservice-faf365f.zip` (43 MB, 1178 files, listing in `data/zip-listing.txt`); the
   script's own check passed (no `.env`, no key file, no private key text outside the `.exe`, no `vendor/`,
   `node_modules/`), and its refusals were tried: a key inside the repository, a key with a passphrase, an http
   address. After the review fix the key's text is in no file of Go's build cache.
4. **The law** — `program/design/behaviours.md` § 19, B-LAUNCH-1…13 (13 added in the review); `program/review/README.md`
   § Check one line; BACKLOG B-034…038; README «Windows hand-over».

## Tests

| Run | Result |
|---|---|
| `go test ./...` (launcher, 9 packages: env writing, version compare, the update's rollback per step, the trennity client on `httptest`, go-git fetch / checkout / rollback on a local repository, host keys, signature, download, compose's ps / health) | green; `go vet` on linux and windows clean |
| `docker compose config -q` | valid |
| the zip made and listed | green (above) |
| `npm test` | 256 / 256 (one run of four had one failure that did not come back; no front file changed) |
| `npm run build` | clean |
| `php artisan test` | 314 / 314 at the first full run; after the review fixes (no PHP file changed) three full runs gave 313 / 314 — the one failure each time `ExitRaceTest` under the machine's load (load average 4.5), green alone: **BACKLOG B-033**, AS-021's, outside this diff |

## Review

One reviewer (opus), 10 findings: 9 fixed (`faf365f`), 1 for the owner (the seeded password) — `review.md`.

## Deviations

- The zip with the **real** deploy key was not made by this chat: the planner relayed a request to use
  `~/.ssh/autoservice_deploy`; the ticket called for a throwaway key and a private key is not taken on a relayed word —
  the owner runs the one command below.
- The env file is `autoservice.env` beside the `.exe`, not `.env` in the project (go-git's checkout removes untracked
  files there — decisions.md T1).

## For the owner

Նախ՝ zip-ը իրական բանալիով (ձեր համակարգչում, մեկ հրաման)։

```zipup-owner
id: AS-025-zip
kind: command
cwd: /home/mush/projects/autoservice
run: git push origin main && bin/package-zip.sh ~/.ssh/autoservice_deploy https://<trennity's address>
does: after the planner lands as-025 — puts main on GitHub (a client's first update rolls back to it), builds autoservice.exe with the read-only key inside and makes dist/autoservice-<version>.zip
expect: "… files checked: no secret file, no private key outside autoservice.exe" and the zip's path; no WARNING about origin/main
reversible: yes — the zip is a local file; a new deploy key on GitHub revokes the old one
```

Մի հարց՝ հաճախորդի առաջին մուտքի գաղտնաբառը։

```zipup-stop
id: AS-025-Q1
question: Հաճախորդի մոտ ծրագիրը բացվում է seed-ի ադմինով՝ sos.harutyunyan@hotmail.com / password, իսկ գաղտնաբառը փոխելու էջ դեռ չկա։ Ի՞նչ անենք մինչև առաջին հանձնումը։
a: launcher-ը առաջին գործարկմանը դնում է պատահական գաղտնաբառ և մեկ անգամ ցույց տալիս / գրում exe-ի կողքին | փոքր տոմս (recommended)
b: գաղտնաբառը փոխելու էջ հաշվի մենյուում | ավելի մեծ տոմս, պետք է նաև a-ն մինչ այդ
c: թողնել ինչպես կա (միայն այս համակարգչից է բացվում) | ոչինչ չի փոխվում, ռիսկը՝ APP_BIND բացելիս
free: yes
```

Ստուգելու ցանկը՝ Windows համակարգչում։

```zipup-checks
ticket: AS-025
list: the hand-over on Windows
where: a Windows 10 22H2 / 11 computer, the zip from bin/package-zip.sh
- ԿԱՐԴԱ.txt | opens in Notepad with Armenian letters
- autoservice.exe, a double-click | the console shows Armenian letters (not boxes — Windows 10's old console, B-038)
- without Docker | asks, downloads, installs with the UAC prompt, asks for a restart; after it, the next double-click goes on
- the first start | 10–20 min of build, then the browser opens http://localhost:8000; the login works
- the menu «Մատյան» | the app's last lines
- «Կանգնեցնել», then «Բացել» | the app stops, then comes back
- a new commit on GitHub's main, then «Թարմացնել» | «Թարմացված է՝ r…»; the page shows the change; the data is there
- a second double-click while one runs | «Գործարկիչն արդեն բաց է…»
```

**Landing.** The dry run (`git merge --no-ff --no-commit as-025` in a throwaway worktree of `main` at `c9520ee`):
**clean**, 39 files; removed after. The clean-up after the merge:

```sh
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-025/wt
git -C /home/mush/projects/autoservice branch -d as-025
rm -rf /home/mush/projects/.work/as-025
```

(`dist/` is ignored and goes with the worktree; the throwaway zip `dist/autoservice-faf365f.zip` is not for a client.)

**What trennity's ticket builds** — `launcher/TRENNITY.md` § «What trennity's ticket builds»: the installs' table and
tokens, `GET /api/autoservice/version`, `POST /api/autoservice/heartbeat` (bearer + `X-Install-Id`, HTTPS), the
«latest version» set on release, a page of the installs.

### Ինչ փոխվեց

- Հանձնման zip — կա՝ ծրագիրը, autoservice.exe-ն և ԿԱՐԴԱ.txt-ը (առաջ՝ չկար)
- autoservice.exe — կրկնակի սեղմումով ստուգում է Windows-ը, հարցնելով տեղադրում է WSL 2-ը և Docker Desktop-ը, բարձրացնում է ծրագիրն ու բազան և բացում բրաուզերում
- autoservice.exe-ի մենյու — Բացել · Թարմացնել · Կանգնեցնել · Մատյան · Ելք
- «Թարմացնել» — բերում է GitHub-ի նոր տարբերակը. ձախողվելիս նախորդը շարունակում է աշխատել և ասվում է պատճառը
- trennity — exe-ն հարցնում է նոր տարբերակի մասին և հայտնում իր տարբերակն ու վիճակը (trennity-ի կողմը՝ իր տոմսում)
- Հավելվածի էջերում — ոչինչ չի փոխվել
