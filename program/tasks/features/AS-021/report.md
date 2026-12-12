# AS-021 — report (2026-12-12)

The warehouse's «Ելք» server (D-AS-41), on Opus 5.5 (opus / high). Branch `as-021` from `main` eb88649 (AS-020 landed),
worktree `/home/mush/projects/.work/as-021/wt`. Commits: 7c02cdb (the server, the law, the tests), c977a9a (the review's
fixes), and this report's commit.

## What was done

- **The tables of db.md § 4** (`2026_12_12_000004_create_warehouse_exit_tables.php`): `stock_reservations`, `sales`
  (`S-0001` from a sequence, one per work order), `sale_lines`, `sale_returns` (`R-0001`), `sale_return_lines`, `write_offs`
  (the reasons and «Այլ»'s note as CHECKs). The readings inside db.md are in [decisions.md](decisions.md) (a reservation is
  open while it exists; `stock_id` of the history null once its place is emptied).
- **The free quantity** (B-STOCK-27): a place's quantity less its open reservations — counted by the move, the set (never
  below what is held), the write-off and the direct sale, under the rows' lock; given by the part's page, a cell's contents,
  «Չդասավորված» and the part search.
- **W2 — a request answered** (`PUT /warehouse/exit/requests/{line}`): from one or more places, in full, in part or «Չկա»;
  reserved, the stock unchanged; refused above a place's free quantity, above the asked, a place of another part, a
  fraction of «հատ», twice, or on a closed order.
- **S5 — «Հանձնել»** (`PUT /service/{workOrder}/handover`, `service.manage`): from «Պատրաստ», one transaction — the sale of
  the work order's client at the order's prices (a line's amount rounded once, so the sale equals the order), the stock
  down, the reservations closed; an unanswered request named in the answer and kept as not issued.
- **S7 — the cancel** releases the reservations by itself (the AS-020 hook).
- **S6 — «Պատվիրել պակասը»** (`POST /service/{workOrder}/missing`, `orders.manage`): which lines and how many → a new draft
  (no supplier) or attached to a `draft` / `waiting` order (B-ORDER-9); the link kept; a cancelled order gives it back.
  **O10's «Կցել պատվերին»** (`POST /orders/remaining/attach`) for the general «Մնացած» (B-REMAIN-9).
- **W3** a direct sale (a client required), **W4** a return (good → no place, broken → written off), **W5** a write-off
  (reasons, the orders' damaged items by reference).
- **W1** the page `GET /warehouse/exit` (`warehouse.exit`, new in `config/permissions.php`): three tabs, the sale / the part's
  places / the client picker on a partial reload; **an interim page** `Warehouse/Exit.vue` showing the props until AS-023.
  **The nav count** `exitRequests`, only to `warehouse.exit` holders. S8 gets its `sale`, C3 its `purchases` («Գնումներ»).
- **The law (D-AS-17)**: B-EXIT-1…14, B-SALE-1…3, B-RETURN-1…6, B-WRITEOFF-1…4, B-STOCK-27, B-ORDER-9, B-REMAIN-9; amended
  B-CLIENT-10, B-WORK-9, B-WORK-14, B-PARTS-12 (a sold or written-off part is never deleted; `as:forget-make` too).
- Closed **B-026** (the minimum's server name «Նվազագույն քանակ») and **B-027** (the order links: kept `nullOnDelete`, a
  cancel clears them). Opened **B-028** (W6 on the part's page — AS-023), **B-029** (two lists to paginate).

## Tests

- `php artisan test` — **309 passed** (4240 assertions); `npm test` — **230 passed**; `npm run build` — clean.
- New: `tests/Feature/Exit/ExitRoutesTest.php` (16 tests: the tables, every refusal on its field, the free quantity in each
  place that offers stock, the handover's one transaction and its refusal leaving nothing, the cancel, the sale, the return
  limits and rounding, the write-off and the damaged items, S6 and O10's attach rules, every route's 403 / guest, the partial
  reloads) and `ExitRaceTest.php` — **two answers racing in two real processes** (forked, both seen waiting on the place's
  lock, then let go): one reserves, the other is refused «A-01-01-ում ազատ է միայն 1 հատ»; the records committed, every table
  emptied after.
- Changed to the new shape: RoutesTest (97 routes), SchemaTest, WarehouseAccessTest (44 warehouse routes), the lookup and
  «Չդասավորված» props, the part deletion's words.

## Review

The reviewer (opus) gave 11 findings: 10 fixed (the rounding drift, the race test's hang, a return's lock order, two
indexes, an N+1, a part priced 0, the units in EN, a 404, the free quantity in two more props, one write-off source), 1
deferred (B-029). Details: [review.md](review.md). AS-021's lesson is a line in `program/review/README.md` § Check.

## Deviations

None from Pre-approved. Choices inside the scenarios: [decisions.md](decisions.md) (S6 under `orders.manage`; «Հանձնել»
only from «Պատրաստ»; S6 only while the work order is open).

## For the owner

Ինչ փոխվեց — ինտերֆեյսում գրեթե ոչինչ (էկրանները AS-023-ում են), սերվերն արդեն անում է հետևյալը.
- Պահեստ → «Ելք» (`/warehouse/exit`) — ժամանակավոր էջ՝ տվյալներով․ բաց հարցումները, վաճառքները, վերադարձները, դուրսգրումները (առաջ՝ չկար)
- Տեխսպասարկման հարցումը պահեստը պատասխանում է մեկ կամ մի քանի տեղից՝ ամբողջությամբ, մասամբ կամ «Չկա»․ մասերը պահվում են դարակում (առաջ՝ հարցումը միշտ «Սպասում է պահեստին» էր)
- Պահված քանակը ուրիշը չի կարող տեղափոխել, վաճառել կամ դուրս գրել․ մերժումն ասում է՝ քանի հատ է պահված (առաջ՝ պահում չկար)
- «Հանձնել» — ստեղծում է վաճառք S-0001՝ պատվերի գներով, պահեստը նվազում է, չպատասխանված հարցումները նշվում են (առաջ՝ հանձնել հնարավոր չէր)
- Չեղարկելիս պահված մասերն ինքնաբերաբար ազատվում են (առաջ՝ պահում չկար)
- «Պատվիրել պակասը» — նոր սևագիր պատվեր կամ կցում սևագիր / սպասման մեջ պատվերին․ «Մնացած»-ում էլ կա «Կցել պատվերին» (առաջ՝ միայն նոր պատվեր)
- Ուղիղ վաճառք հաճախորդին, վերադարձ R-0001 (սարքինը՝ «Չդասավորված», վնասվածը՝ դուրսգրում), դուրսգրում պատճառով (առաջ՝ չկար)
- Պահեստի ընտրացանկի համար՝ բաց հարցումների թիվը (ցուցանակը կնկարվի AS-023-ում)
- Հաճախորդի էջի «Գնումներ»-ի տվյալները (վաճառքներ և վերադարձներ)

The click-through for now is the interim page's data (the screens come with AS-023):

```zipup-checks
ticket: AS-021
list: the warehouse's «Ելք» server through its interim page
where: php artisan migrate && php artisan serve → http://127.0.0.1:8000
- /warehouse/exit | the open requests with their places and free quantity (after a part is asked on a work order)
- /warehouse/exit?tab=sales | the sales and the returns
- /warehouse/exit?tab=write-offs | the write-offs and the damaged items still to write off
- /service/{a handed-over order} | `sale` with its S- number
- /clients/{a client} | `purchases`
```

### Landing

The dry run (`git merge --no-ff --no-commit as-021` in a throwaway worktree of `main` eb88649, removed after): **clean**.
After the planner merges:

```zipup-owner
id: AS-021-cleanup
kind: shell
cwd: /home/mush/projects/autoservice
run: git worktree remove /home/mush/projects/.work/as-021/wt && git branch -d as-021 && rm -rf /home/mush/projects/.work/as-021
does: removes the ticket's worktree, branch and working folder after the merge
expect: no output; `git worktree list` shows only main
reversible: no (the branch is merged into main first)
```
