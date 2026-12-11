# AS-016 — BYD out everywhere, the database included (D-AS-28, D-PX-981)

| Field | Value |
|---|---|
| Type / version | refactoring · Unassigned |
| Branch | `as-016` from `main` **after AS-015 has landed** in `/home/mush/projects/.work/as-016/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / medium; say in the first answer which model the chat runs on |
| Complexity | 2 — a one-off data command, the catalogue, the fixtures and tests |
| Depth | `standard` — `php artisan test`, `npm test`, `npm run build`; the command's dry run and apply on a copy of the dev database (`autoservice_as016`, made from `autoservice_dev`), its counts in the report; no shots |
| Needs | AS-015 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `program/decisions.md` D-AS-28; `program/backlog/INTAKE-2026-12-12-byd-and-landing.md` item 1; `program/design/behaviours.md` § 1, § 15 (B-PARTS, B-STOCK, B-CODE, B-PRICE); `app/Warehouse/Library/Catalogue.php`; `app/Console/Commands/ImportParts.php` |
| Pre-approved | a command `as:forget-make {make} {--apply}` (dry run by default, one transaction); `Catalogue.php`, `VehicleMake.php`'s comment; the tests and fixtures that name BYD (swap to Changan / Deepal / Nevo); `behaviours.md` examples and one B- rule for the command; `program/design/prompts/orders.md` and the analyses' mentions |
| Not pre-approved | a migration that deletes data (the data goes by the command, the planner runs it); trennity's files (TR-706 cleans them); the AS-007 ticket's history files (a past record — leave them) (→ STOP) |

## Request
D-AS-28: «BYD-ն մոռացիր բոլոր տեղերում, եվ ջնջիր նրա մասին ամբողջ ինֆոն»; on the warehouse's database: «այո».

## Task
1. **The command.** `php artisan as:forget-make BYD` prints what it would delete: the make, its models, the parts of
   that brand (`parts.brand`, case-insensitive) and the parts that fit only its models, and every row that hangs on
   them — codes, code and price history, model links, stock (with the cells' totals), damaged items. It **refuses**
   (prints why, deletes nothing) if a part is on an order's line or an invoice's row, or fits a model of another make
   too — the planner then asks the owner. `--apply` deletes it all in one transaction and prints the counts. A part
   that only names BYD in its name but is of another brand is listed, not deleted. Feature-tested (the dry run writes
   nothing; the refusals; the apply leaves no row pointing at a deleted one; Changan untouched).
2. **The code and the tests.** BYD leaves `Catalogue::MODELS` (so a fresh `db:seed` never makes it again), comments,
   the fixtures (`tests/Fixtures/import/*.csv`), the PHP and Vitest tests, `program/design/behaviours.md`'s examples
   and `program/design/prompts/orders.md` — each mention swapped for Changan / Deepal / Nevo or removed.
   `grep -ri byd` over the repo (but `program/decisions.md`, the intake, the AS-007 ticket) comes back empty.
3. **The law (D-AS-17).** One rule: a make is forgotten only by that command, never a part on an order or invoice.
4. **The run.** On `autoservice_as016` (a copy of dev): the dry run and the apply, their output in the report. The
   planner runs it on `autoservice_dev` at landing.

**Acceptance (the owner clicks):** Պահեստամասեր → the make filter: Changan, Deepal, Nevo — no BYD; search «BYD» —
nothing; the counts the report gives (about 263 parts left).

## Items
1. The command and its feature test.
2. The catalogue, fixtures, tests, texts, docs.
3. The law's rule.
4. `php artisan test`, `npm test`, `npm run build` green; the run on the copy.
5. **Review** — the reviewer (data deletion).
6. **Report** — the landing block with the command for `autoservice_dev`, and the click-through list.

## Done when
- The command deletes BYD's data safely on the copy; no mention of BYD left; the tests and the build green; the report
  and the ledger written on `as-016`.
