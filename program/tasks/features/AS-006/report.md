# AS-006 — report (2026-12-11)

Entering a part in four fields and the sale price's own window with its history (D-AS-3, D-AS-8). Run on **Opus 5.5**
(opus / high, as the ticket asks), branch `as-006` in `/home/mush/projects/.work/as-006/wt`. Commits: `64868b7` (the
server), `63d80ba` (the windows, the pages, the law), `2abde11` (a fix and the shots), `0820bc1` (docs), `04d0493` (the
review's fixes), and this report's commit.

## What was done

1. **The database** — `part_price_changes` (id, part_id → parts cascade, old_price null for the first price, new_price,
   user_id → users restrict, created_at timestamptz; index part_id, created_at desc), the model `PartPriceChange`,
   `App\Warehouse\Price\PriceService` (`change()`: the part locked, the same price writes nothing, the price and its row
   in one transaction; `history()`: newest first, Asia/Yerevan time).
2. **The price's route** — `warehouse.prices.manage` («Վաճառքի գնի փոփոխում», seeded to `admin`), `PUT
   warehouse/parts/{part}/price` (`PriceRequest`, `PriceController`); the optional prop `priceHistory` on Պահեստամասեր
   (the row's part by the `X-Price-Part` header) and on the part's page. `PartRequest` / `PartService` lost the price
   (C3 / C4 changed): a new part starts at 0, an edit keeps it.
3. **The entry's server** — `POST warehouse/stock` takes `part_id` or `new_part.{name_hy, kind_id}` (403 without
   `warehouse.parts.manage`) and `sale_price` (a change 403 without `warehouse.prices.manage`; required for a new part or
   one at 0); the new part, the price change and the stock in one transaction. `lookup/parts` answers `sale_price` and
   `places`.
4. **The law** — B-STOCK-2, B-PARTFORM-1, -4, B-PICKER-12 amended; B-STOCK-19…22, B-PRICE-1…8, B-AUTO-11 added; § 17
   gains the warehouse's windows and `createLabel`. `law.test.ts` now also reads `resources/js/warehouse/` and
   `Pages/Warehouse/`, green.
5. **The front** — `EntryModal.vue` (PutModal grown: part / quantity / place / price; «+ Նոր պահեստամաս «…»» → name and
   section → kind; the result line; the price prefilled, its change said, read-only without the key) from Պահեստամասեր's
   main «Մուտքագրել» («Նոր պահեստամաս» secondary), the part's page («Տեղադրել», `?put=1` from Քիչ մնացորդ) and a cell;
   `PriceModal.vue` (current price, new price, «Պահպանել» off on the same number, the history, «Պահպանված է» and the new
   row lit, the window stays open) from a row's «⋯» and the part's page («Փոխել», or «Պատմություն» for whom only looks).
   `PartForm.vue` without the price. Kit: `TAutocomplete`'s `createLabel`, a stacked `TDataTable` row's «⋯».
6. **Tests and shots** — below.

## Tests

| Command | Result |
|---|---|
| `flock … php artisan test` | 143 tests, 1415 assertions passed |
| `flock … npm test` | 13 files, 126 tests passed |
| `flock … npm run build` | clean (vue-tsc + vite) |

New: `tests/Unit/Warehouse/PriceServiceTest.php` (change, same price, the first price's «—», a refusal on its field, the
order and the Yerevan clock, the delete cascade); `tests/Feature/Warehouse/PriceRoutesTest.php` (save, same price, every
wrong price, 403, guest, the history only on a partial reload — the part page and the list's header);
`tests/Feature/Warehouse/EntryRoutesTest.php` (a library part with a new price and again «+3», no price → unchanged, a new
part, a refused put leaves no part / price row / description, every refusal on its field, both 403s, hand-made requests
without the prices' key); the library form never sets a price; the import writes no row; `lookup/parts`' price and
places; Places' `sections`, Parts' optional `tree`. Vitest: `resources/js/warehouse/__tests__/entry.test.ts` (the price
parse, the prefill / required / changed, the price window's off save, the result line), `createLabel`, the stacked
row's «⋯». `WarehouseAccessTest` and `RoutesTest` count 36 / 41 routes.

**Browser run** (the worktree's server, port 8006, Playwright with the machine's chromium 1248): the acceptance path at
1440 — a library part, 3, A-01-01, 21 000 → toast «… 3 հավաքածու → A-01-01 · նոր գինը՝ 21 000 ֏»; the same part and cell
again → «A-01-01-ում արդեն կա 3 հավաքածու → կդառնա 6 հավաքածու»; a new part by name and kind → saved; a row's «⋯» →
«Վաճառքի գին» → 22 500 → the row «— → 22 500 ֏» lit at the top; on the part's page «Փոխել» → 23 000 → «Պահպանված է», the
page's price 23 000 ֏; the library's form has no price field. No page error.

**Shots** (`data/`, files only): Պահեստամասեր with the entry window filled (`<w>-<theme>-entry.png`), its new-part state
(`-entry-new.png`), the price window with its history (`-price.png`) at 1440 / 768 / 390, light and dark — 18 files; no
horizontal scroll and no page error measured on each.

## Review

Reviewer subagent (opus), [review.md](review.md): 6 findings (1 medium, 5 low) — 5 fixed in `04d0493`, 1 kept as is (two
parts: `places` in the lookup, the history without a cap), 0 deferred, 0 rejected, 0 owner. Two lines added to the
review's § Check.

## Deviations

- `lookup/parts` answers `places` besides the pre-approved `sale_price` (the result line when the part is picked there).
- Places sends `sections` (a new part from a cell's entry) and Parts an optional `tree` (the entry's «Ծառից») — props not
  named in Pre-approved; no new route or table.
- `resources/css/app.css` gained two classes (`.tb-field-short`, `.tb-price-history`) — no token; `law.test.ts`'s sources
  widened; `program/review/README.md` (two § Check lines), `program/analysis/README.md` (the status) — outside the
  Pre-approved list, asked by the protocol and the docs item.
- The shots needed data: the dev database `autoservice_dev` was migrated (`part_price_changes`), the 630 parts imported
  (`as:import-parts --apply`) and seeded; the browser run left real rows there (stock in A-01-01 / A-01-02, the part
  «Փորձնական մաս AS006», a few price changes) — the owner sees them while clicking through.
- The part page's and the cell's buttons keep their words («Տեղադրել», «Տեղադրել պահեստամաս»); the window is titled
  «Մուտքագրել պահեստամաս» ([decisions.md](decisions.md)).

## For the owner

Ինչ փոխվեց
- Պահեստամասեր — գլխավոր կոճակը «Մուտքագրել» է՝ մեկ պատուհան չորս դաշտով․ պահեստամաս, հիմա առկա քանակ, տեղ, վաճառքի գին (առաջ՝ գլխավորը «Նոր պահեստամաս» էր, տեղադրում՝ միայն պահեստամասի էջից կամ բջջից)
- Մուտքագրման պատուհան — գրադարանում չգտնված անունի համար «+ Նոր պահեստամաս «…»»՝ անուն և բաժին → տեսակ, մնացածը՝ հետո գրադարանում (առաջ՝ նախ գրադարանի ձևով)
- Մուտքագրման պատուհան — գինը լրացված է ներկա գնով, այլ թիվ գրելիս ասում է «19 500 ֏ → 21 000 ֏ · կգրանցվի գնի պատմության մեջ» (առաջ՝ գին չկար)
- Պահեստամասերի ցանկ — տողի «⋯» → «Վաճառքի գին»՝ ներկա գին, նոր գին, պատմություն՝ ամսաթիվ-ժամ, ով, հին → նոր (առաջ՝ չկար)
- Պահեստամասի էջ — գնի կողքին «Փոխել» (կամ «Պատմություն»՝ միայն դիտողի համար) բացում է նույն գնի պատուհանը (առաջ՝ գինը միայն ցույց էր տրվում)
- Պահեստամասի ձև (գրադարան) — գնի դաշտ այլևս չկա (առաջ՝ գինը այնտեղ էր դրվում)
- Հեռախոսում պահեստամասերի տողն ունի իր «⋯» կոճակը (առաջ՝ չկար)
- Նոր իրավունք՝ «Վաճառքի գնի փոփոխում» (admin դերը ունի)

Landing (the dry run done: `git merge --no-ff --no-commit as-006` in a throwaway worktree of `main` — **clean**, removed
after). The planner lands, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-006
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-006/wt
git -C /home/mush/projects/autoservice branch -d as-006
rm -rf /home/mush/projects/.work/as-006
cd /home/mush/projects/autoservice && php artisan migrate && php artisan db:seed && npm run build
```

Before the landing the worktree's server is up on http://127.0.0.1:8006 (sos.harutyunyan@hotmail.com / `password`);
after it, `php artisan serve` on http://127.0.0.1:8000.

```zipup-checks
ticket: AS-006
list: the entry and the sale price
where: http://127.0.0.1:8006 (before the landing) · http://127.0.0.1:8000 (after)
- Պահեստամասեր → «Մուտքագրել» | a part from the library, 3, a cell, a new price → the toast, the row lit, its price
- the same part into the same cell again | the line «… կա 3 → կդառնա 6» before the save
- «Մուտքագրել» → a name that is not in the library → «+ Նոր պահեստամաս «…»» | name and kind → saved; the part is in the library
- a part's row «⋯» → «Վաճառքի գին» | a new price → the history shows you, now, old → new, the row lit; the same price keeps «Պահպանել» off
- a part's page → «Փոխել» beside the price | the same window; the page's price changes after the save
- «Նոր պահեստամաս» / «Խմբագրել» | the library's form has no price
- each window with a field left wrong | every refusal under its field
- HY / EN, light / dark, 1440 / 390 | the two windows fit, nothing scrolls sideways
```
