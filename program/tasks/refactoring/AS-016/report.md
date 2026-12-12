# AS-016 — report (2026-12-12)

BYD is forgotten (D-AS-28). A new command, `php artisan as:forget-make BYD`, deletes a make with its models, its parts
and every row on them. It is a dry run by default and refuses where it must. BYD has left the catalogue, the fixtures,
the tests and the texts. On a copy of the dev database the command deleted 373 parts and left **263**, of Changan,
Deepal and Nevo.

The session ran on **Opus 5.5**; the ticket names sonnet / medium. It worked on branch `as-016` in
`/home/mush/projects/.work/as-016/wt`, from `main` at `faeb94a`, after AS-015 had landed. `autoservice_dev` was only
read, for the copy.

| Commit | What |
|---|---|
| `7b097f5` | the command and its test; BYD out of the catalogue, fixtures, tests and texts; B-PARTS-13 |
| `21961bd` | the review's fixes; a line in review/README § Check |
| this report's commit | the report, the review, the decisions, the ledger |

## What was done

1. **The command** `as:forget-make {make} {--apply}` (`app/Console/Commands/ForgetMake.php`).
   - **What goes:** the make (any case), its models, and the parts whose brand is the make. Parts with no brand that
     fit only its models go too.
   - **What goes with them:** codes, code and price history, model links, and stock.
   - **The dry run** prints every count, and the stock with each place's parts before → after. It also lists parts that
     only name the make (in a name, the brand or a code); those are kept.
   - **`--apply`** reads the plan again inside one transaction, with the make, its models and the parts locked, and
     deletes children first.
   - **It refuses, deleting nothing,** when such a part:
     - is on an order's line, an invoice's row (directly or through its order line), or among the damaged;
     - fits another make's model too;
     - is of another brand and fits only the make's models.
2. **BYD out of the code and the texts.**
   - `Catalogue::MODELS`: a fresh `db:seed` makes Changan, Deepal and Nevo only.
   - `VehicleMake`'s comment and `program/design/prompts/orders.md`.
   - B-FILTER-4's example («Deepal S07»).
   - The fixtures `tests/Fixtures/import/{parts,materials}.csv` (Deepal S07 / L07 / S05).
   - The PHP tests and `Tests\Warehouse\Builds` (default Deepal S07).
   - The Vitest tests.
   - README names the command.
   - `grep -rniw byd` is empty except `program/decisions.md`, the AS-007 ticket and this ticket.
3. **The law.** B-PARTS-13 is new: a make is forgotten only by this command, never from a page. Its refusals are as
   above, and it is the one exception to B-PARTS-12's «lies anywhere», by the owner's word.

## Tests

- `php artisan test`: 247 passed. `ForgetMakeTest` has 11 tests:
  - the dry run writes nothing;
  - the apply leaves no row on a deleted one, keeps Changan whole, and a second run finds nothing;
  - the refusals on an order, an invoice row alone, an invoice row through its order line, a damaged item, a part
    fitting another make too (both ways) and another brand fitting only the make;
  - a variant brand or code is listed and kept;
  - an unknown make deletes nothing.
- `npm test`: 202 passed, `law.test.ts` included.
- `npm run build`: clean.

### The run on the copy

`autoservice_as016`, made from `autoservice_dev` by `pg_dump | psql` at 04:00.

Dry run (`DB_DATABASE=autoservice_as016 php artisan as:forget-make BYD`, exit 0):

```
Dry run — would forget «BYD»
Models: Dolphin, E2, Han, Qin, Seagull, Seal, Sea Lion, Song L, Song Plus, Tang, Yuan Plus, Yuan Up
Parts by brand: BYD 373
| vehicle_makes      | 1   |
| vehicle_models     | 12  |
| parts              | 373 |
| part_codes         | 310 |
| part_code_changes  | 0   |
| part_price_changes | 5   |
| part_vehicle_model | 421 |
| stock              | 1   |
Stock that leaves the warehouse, with each place's parts before -> after:
| A-01-01 | Հետևի արգելակման կոճղակների հավաքածու | 6 հավաքածու | 1 -> 0 |
Dry run — nothing deleted. Run again with --apply to delete it.
```

`--apply` (exit 0): «Applied: «BYD» forgotten.» It deleted 1 stock row, 421 model links, 310 codes, 0 code changes,
5 price changes, 373 parts, 12 models and 1 make.

The copy afterwards:

| What | Count |
|---|---|
| parts | **263** |
| makes | Changan, Deepal, Nevo |
| models | 13 |
| stock rows | 2 |
| parts naming BYD | 0 |
| links to a missing model | 0 |

Order lines (11), invoice rows (7) and damaged items (1) are untouched. Nothing was refused and nothing was listed as
kept.

## Review

The reviewer subagent (opus) returned 6 findings: 5 fixed and 1 kept as is (damaged items refuse rather than go). The
details are in [review.md](review.md).

## Deviations

- **Damaged items refuse instead of going** (an invoice's record, B-PARTS-12): [decisions.md](decisions.md) 1.
- **A part of another brand that fits only BYD's models refuses** instead of going: decisions 2. The dev database has
  none.
- **`grep -ri byd` is read as `grep -riw byd`**, because `orderByDesc` matches the plain search: decisions 4.
- **The model.** The session ran on Opus 5.5, not sonnet.

## For the owner

Ինչ փոխվեց
- Պահեստամասեր → «Մոդել» ֆիլտրը — միայն Changan, Deepal, Nevo (առաջ՝ նաև BYD-ի 12 մոդելը)
- Պահեստամասերի ցանկը — BYD-ի 373 պահեստամասը չկա, մնում է 263-ը (առաջ՝ 636). պլանավորողը կգործարկի հրամանը dev բազայի վրա
- Որոնում «BYD» — ոչինչ չի գտնվում
- Պահեստ → A-01-01 բջիջը — դատարկ է (այնտեղ BYD-ի 6 հավաքածու արգելակման կոճղակ էր)
- Նոր տեղադրման (`db:seed`) ժամանակ BYD-ն այլևս չի ստեղծվում

```zipup-checks
ticket: AS-016
list: BYD forgotten
where: php artisan serve → http://127.0.0.1:8000 (after the planner's run on autoservice_dev)
- Պահեստամասեր → «Մոդել» ֆիլտր | Changan, Deepal, Nevo — BYD չկա
- Պահեստամասեր → որոնում «BYD» | ոչինչ չի գտնվել
- Պահեստամասեր → ընդհանուր քանակ | 263 պահեստամաս
- Պահեստ → A-01-01 | «Դատարկ»
- Պատվերներ → ցանկացած պատվեր | պատվերները և ինվոյսները նույնն են, ինչ առաջ
```

Landing. I ran the dry run myself: `git merge --no-ff --no-commit as-016` in a throwaway worktree of `main` at
`faeb94a` came out **clean**, and I removed that worktree afterwards. The planner lands it, then runs the command on
`autoservice_dev`. The dry run comes first; the apply follows only if it shows the counts above (373 parts, no refusal):

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-016
cd /home/mush/projects/autoservice
php artisan as:forget-make BYD           # the dry run: 1 make, 12 models, 373 parts, 1 stock row; no refusal
php artisan as:forget-make BYD --apply   # one transaction; then 263 parts, makes Changan, Deepal, Nevo
git worktree remove /home/mush/projects/.work/as-016/wt
git branch -d as-016
rm -rf /home/mush/projects/.work/as-016
docker exec tb-pg-test psql -U tb -d postgres -c "DROP DATABASE autoservice_as016"   # the ticket's copy
npm run build   # no migration; only test files changed on the front
```
