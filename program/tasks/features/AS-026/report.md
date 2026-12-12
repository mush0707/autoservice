# AS-026 — report (2026-12-12)

The demo data (D-AS-53): loaded by the launcher at its first start, every row marked, and removed by the admin's header
button. Model: Claude Opus 5.5 (`claude-opus-5-5`). Branch `as-026` (worktree `/home/mush/projects/.work/as-026/wt`),
commits 5b594c8, 7a1f3d8, 8152f01, b6b6df1, 67515f2, 1a384be (the review's fixes), 8d7d1d9 (main merged in: AS-024's
site and `/admin`, AS-027's English launcher), and this report's commit.

## What was done

1. **The registry.** Migration `demo_rows` (table_name, row_id, created_at; unique pair). `DemoDataService::record` runs a
   demo seeder in one transaction with the demo's 22 tables locked against other writers and records every row above each
   table's mark. `OrdersDemoSeeder` and `ServiceDemoSeeder` go through it; the new `DemoSeeder` runs both and is the
   only way the demo enters a production database. «Already there» is now read from the registry (B-DEMO-1).
2. **The purge.** `DemoDataService::purge` does everything in one transaction. It locks the demo rows (parents first),
   adds their owned children (lines, history, files, phones, works, part requests and their holds, sale / return lines),
   and refuses if a real record points at a demo row, naming the first three (B-DEMO-4). It also refuses if the demo's
   stock is no longer free in the warehouse (B-DEMO-5). Then it deletes children first, takes the demo's net stock back
   (the unplaced row first, a place at 0 removed) and empties the registry. The demo's files go after the commit.
   `DELETE /demo-data` is behind `system.demo.purge` (new key, given to admin by the seed). The shared prop `demoRows`
   carries the counts per kind, and only to the key's holder.
3. **The button.** `Layouts/DemoButton.vue` stands before the account in both top bars. On a desktop it is an outlined
   danger button with icon and text; in the phone / tablet bar, the icon alone, named by its label. It opens the kit's
   `TConfirmDialog` with the counts per kind and what stays. A refusal stays in the confirm. A success shows a toast with
   the counts and opens `/admin`, and the button is gone. The law: a new block, B-DEMO-1…8; B-LAUNCH-6 amended; a kit-map row.
4. **The launcher.** The first start: seed → access sync → `db:seed --class=DemoSeeder` once. This is kept in
   `launcher-state.json`'s `demo` (`pending` → `done`). If loading fails, the launcher says so, the app runs, and the
   next start tries again; no start after that loads it, also after a purge. An install seeded before this version
   never gets it. Its two lines are in `texts_demo.go` (English, D-AS-54); `texts.go` is untouched.

Choices and one deviation (the stock is not recorded, its share is computed from the demo's documents): `decisions.md`.

## Tests

| Run | Result |
|---|---|
| `php artisan test` (after the merge of main) | 340 passed (DemoDataTest 8: every written row recorded and nothing missed, the production guard, the shared counts per person, the purge with its later parts / kept tables / stock / files / `as:check-whole` / a second press, the refusal by a real sale and a real order named, the stock refusal, the stock's every branch, 403 and the login) |
| `npm test` | 292 passed (`demo.test.ts`: visibility, the list, the confirm's focus, one delete, the toast). In one full run under load, `/ui`'s smoke render timed out twice; it passes alone and in the next full run |
| `npm run build` | clean |
| `go test ./...`, `go vet` (linux, windows) | green (the demo's once-state, its compose command) |

One `ExitRaceTest` failure in one full PHP run under load (a timing race test outside the change); it passed alone and in
every later full run.

## Nothing broken — measured

Chrome on a copy of the dev database with the demo loaded: the header and the confirm at **1440, 768, 390 × light, dark ×
HY, EN** = 24 measured, **0 findings**. The checks were sideways scroll, overlapping top-bar controls, a button that
wraps or is cut, a touch target under 44, and the confirm off the screen or scrolling sideways. Then, end to end: the
refusal (a real sale to a demo client) stays in the confirm with its words; the purge shows the toast with the counts,
the button goes, parts / places / admin stay. Script `data/shots.mjs`, results `data/measure-*.json`, shots
`data/{header,confirm}-<width>-<theme>.png`, `refused-*`, `purged-1440-light.png`.

## Review

One independent reviewer (opus), 6 findings: **6 fixed**, none deferred (`review.md`). One new check line in
`program/review/README.md`.

## For the owner

### Ինչ փոխվեց
- Վերնագիծ — ադմինը տեսնում է «Հեռացնել փորձնական տվյալները» կոճակը, քանի դեռ փորձնական տվյալներ կան (նախկինում՝ չկար)։
- Հաստատման պատուհան — թվարկում է, թե քանի մատակարար, պատվեր, ինվոյս, հաճախորդ, մեքենա, տեխսպասարկում կհեռացվի, և ինչ կմնա։
- Հեռացումից հետո — պատվերները, հաճախորդները, տեխսպասարկումները դատարկ են, պահեստամասերը, տեղերը և ադմինը մնում են, կոճակը անհետանում է, toast-ը ցույց է տալիս թվերը։
- Եթե իրական գրառումը կապված է փորձնականի հետ (օր․՝ իրական վաճառք փորձնական հաճախորդին) — ոչինչ չի ջնջվում, պատուհանում գրված է, թե որ գրառումն է խանգարում։
- Գործարկիչ (.exe) — առաջին գործարկման ժամանակ ադմինի հետ միասին լցնում է նաև փորձնական տվյալները՝ մեկ անգամ, հեռացնելուց հետո այլևս չի բերում։

### A question (the session did not decide it)

D-AS-53 says that a real record tied to a demo record stops the removal. There is a trap. A sale is never deleted in the
app, so after «Հանձնել» on a demo work order (which makes a sale) or a sale to a demo client, the demo can never be
removed again. Such a sale is very likely while you try the demo out.

```zipup-stop
id: AS-026-Q1
question: Փորձնական տվյալների հետ փորձարկելիս ստեղծված վաճառքը (օր․՝ փորձնական տեխսպասարկման «Հանձնել»-ը կամ վաճառք փորձնական հաճախորդին) արգելափակո՞ւմ է հեռացումը։
a: Այո, ինչպես հիմա | ոչինչ չի ջնջվում, պատուհանը նշում է վաճառքը. քանի որ վաճառքը չի ջնջվում, փորձնական տվյալները այլևս չեն հեռացվի
b: Ոչ, դա էլ է փորձնական (recommended) | գրառումը, որը կապված է միայն փորձնական գրառումների հետ (վաճառք փորձնական հաճախորդին, վերադարձ, դուրսգրում), հեռացվում է նրանց հետ, պահեստի քանակը վերադառնում է. արգելափակում է միայն այն, ինչը կապված է նաև իրական գրառման հետ — նոր տոմս
free: yes
```

### Click-through

On a fresh database (it erases the dev database's data):

```zipup-owner
id: AS-026-run
kind: command
cwd: /home/mush/projects/autoservice
run: php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder && php artisan serve
does: a fresh database with the admin, the library and the demo data (every row marked), then the app
expect: «The orders' demo…» and «The service's demo…», then the server on http://127.0.0.1:8000
reversible: no
```

Below is the list to click through once the app is up.

```zipup-checks
ticket: AS-026
list: the demo's removal
where: http://127.0.0.1:8000/login (sos.harutyunyan@hotmail.com / password)
- /admin header | the red-outlined «Հեռացնել փորձնական տվյալները» before the account; on a phone only its icon
- the button | the confirm: the counts per kind (3 մատակարար, 8 պատվեր, 3 ինվոյս, 4 հաճախորդ, 5 մեքենա, 4 տեխսպասարկում), what stays, «Չեղարկել» focused
- «Հեռացնել» | a toast with the counts, the page /admin, the button gone
- /orders, /clients, /service | empty
- /warehouse, /warehouse/places | the parts and the places still there; you can still sign in as the admin
```

### Landing

The session checked the merge with a dry run: `git merge --no-ff --no-commit as-026` in a throwaway worktree of `main`
(`0859754`), then removed it. The first dry run conflicted because `main` had moved: AS-024 and AS-027 had landed.
`main` was merged into `as-026` (8d7d1d9), resolving the conflicts by keeping both sides. A second dry run on `main` is
**clean** (main at `5033b79`). Clean-up after landing:

```sh
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-026/wt
git -C /home/mush/projects/autoservice branch -d as-026
rm -rf /home/mush/projects/.work/as-026
```
