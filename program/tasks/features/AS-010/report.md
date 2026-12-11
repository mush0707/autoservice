# AS-010 — report (2026-12-12)

For a part in «հատ» or «հավաքածու», every quantity is now a whole number (D-AS-16). «լ», «կգ» and «մ» keep three
decimals as before. The law also gets AS-008's two rules it lacked (D-AS-17).

The session ran on **Opus 5.5** (opus / medium, as the ticket asks), on branch `as-010` in
`/home/mush/projects/.work/as-010/wt`, from `main` at `acf6df0` (AS-009 landed). The commits:

| Commit | What |
|---|---|
| `181241c` | the server rule, the front, the tests |
| `b702228` | the law |
| `af7b2da` | the refused point's note and the shots |
| `567f3dc` | docs |
| `db3b556` | the review's fixes |
| this report's commit | the report, the review, the ledger |

## What was done

1. **The server rule, used everywhere.**
   - `Part::WHOLE_UNITS = ['հատ', 'հավաքածու']` lists the units, and `Quantity::fits` / `Quantity::refuseFraction` is
     the one rule.
   - It runs in the services, so no path can skip it:
     - the entry, the change and the move (`StockService::put` / `set` / `move`; a new part made in the entry is in
       «հատ», and its refusal leaves nothing behind);
     - the minimum (`PartService::fill`);
     - an order's lines, new and edited (`OrderService::checkedLines`);
     - the general «Remaining»'s new quantity (`RemainingService::newOrder`);
     - the damaged at «Ստացված» (`InvoiceService::receive`).
   - Each refusal lands on its field in the ticket's words: «Քանակը պետք է ամբողջ թիվ լինի (հատ)» /
     «… (հավաքածու)», and in EN «The quantity must be a whole number (pcs / sets)».
   - **A path the ticket did not name:** a part changed to «հատ» while one of its counted quantities holds a fraction is
     refused on «Միավոր» (B-PARTFORM-8). Without this, a fraction could still reach «հատ».
2. **The invoice.**
   - A row whose quantity has a fraction while its line's part is counted whole is ignored with that reason, in the
     preview and on the invoice page. It fills nothing, so its line stays remaining (B-INVOICE-11).
   - A file whose every matched row is such a fraction says so, instead of «no active order».
3. **The data check.** `php artisan as:check-whole` reads only. It looks at stock, order lines (ordered and confirmed),
   counted invoice rows, the damaged and the minimum, and fails if any of these holds a fraction in these units. On the
   dev database on 2026-12-12 it found **0**, so there was no STOP.
4. **The front.**
   - The kit has a new directive, `v-digits` (B-FIELD-8): a field that refuses anything but digits on typing, pasting or
     dropping.
   - `QtyStepper`, «Փոխել» (`QtyModal`) and the minimum (`PartForm`) use it for a whole unit, with `inputmode="numeric"`.
     `useWh().wholeErr` gives the server's words.
   - A refused point is not silent: «Քանակը պետք է ամբողջ թիվ լինի (հատ)» stays under the field until the field is left,
     and a live region announces it. So «1.5» typed fast becomes «15» only with the reason in view.
   - A fraction that is in a field anyway (the part was switched under a typed 1.5) is shown as an error, and every save
     stays off: the entry, the move, the change, the minimum, the order's form, the general «Մնացած», the receive.
5. **The law** (`program/design/behaviours.md`).
   - Amended: B-STOCK-10 (the precision: whole for «հատ», «հավաքածու»), B-FIELD-5, B-PARTFORM-4, B-INVOICE-5, B-INVOICE-6.
   - Added: B-STOCK-25, B-FIELD-8, B-PARTFORM-8, B-INVOICE-11, and `v-digits` in the kit map.
   - AS-008's two rules (D-AS-17):
     - **B-PARTS-12**: a part that lies anywhere, or that an order or an invoice names, is never deleted. «Ջնջել» opens
       the refusal with archiving, no confirm. The refusal names up to three orders or invoices, then «+N». The server
       says the same, and the part's page gets it as `deleteRefused`.
     - **B-REMAIN-8**: a carried line returns to «Մնացած» when its new order's line is removed or that order is
       cancelled. `OrderService::release` cites it, and `OrderServiceTest` already covers it.
   - `law.test.ts` is green.
6. **Docs.** `README.md` names the whole units, `as:check-whole`, the invoice's new ignored reason and the delete rule.

## Tests

| Command | Result |
|---|---|
| `flock … php artisan test` | **233 passed**. New: `tests/Feature/WholeUnitsTest.php` (13 tests) covers each route's refusal for «հատ» / «հավաքածու» and its acceptance for «լ», «կգ», «մ»: the entry (with a new part), the change, the move, the minimum, the unit change, an order (new and edited), the remaining, the damaged, the invoice's preview, save and page, a code not in the order keeping its own reason, a file of fractions only, the EN words, the data check, the delete reason. Earlier tests that need fractions now use «լ», «կգ», «մ» parts |
| `flock … npm test` | **178 passed**. New: `warehouse/__tests__/whole.test.ts` covers the helper, `qtyError`'s `whole`, `v-digits` (keys, paste, drop), the stepper's keyboard, its error and its note; `orders/__tests__/logic.test.ts` covers `damagedProblem` and `pickedSummary` with a whole unit |
| `flock … npm run build` | clean (vue-tsc + vite) |

**Browser run.** The worktree's server ran on :8010 against its own database `autoservice_as010` on `tb-pg-test`, with
the demo and one «լ» part added. I used Playwright with chromium 1248.
- Typing «1.5» into the entry for a «հատ» part gives «15» with the note under the field.
- A 1.5 already in that field, and a 2.5 in an order's «հատ» line, show «Քանակը պետք է ամբողջ թիվ լինի (հատ)».
- A «լ» part takes «1.5» with the decimal keyboard and no message.
- No page error and no sideways scroll, at 1440 and 390.

**Shots** (`data/`, light, files only; nobody looked at them in the chat):
- `1440-` and `390-light-entry-typed.png`
- `1440-` and `390-light-entry-whole.png`
- `1440-` and `390-light-order-whole.png`

## Review

The reviewer subagent (opus) returned 6 findings ([review.md](review.md)).
- **Fixed (5):**
  - the data check and the unit guard now leave out the ignored invoice rows;
  - the invoice page's reason is now right for a code that is not in the order;
  - `v-digits` now reads a drop's or a paste's `dataTransfer`, and says an insert it cannot cancel;
  - the note is in an always-present live region;
  - a file of fractions only now says so.
- **Deferred (1):** locking the part across a unit change and a quantity write — **B-011**.
- The three new classes of finding are now lines in `program/review/README.md` § Check.

## Deviations

- Outside Pre-approved:
  - `app/Console/Commands/CheckWholeQuantities.php` (the ticket asks for «a test or command»);
  - `app/Http/Controllers/Warehouse/PageController.php` (the `deleteRefused` prop for B-PARTS-12);
  - `app/Http/Controllers/Orders/PageController.php` (the invoice page's reason);
  - `InvoiceMatcher` (the ignored reason);
  - the kit's new directive `resources/js/ui/digits.ts` with `plugin.ts` / `index.ts`;
  - `EntryModal`, `MoveModal`, `QtyModal`, `PartForm`, `useWh`, `Orders/Invoice.vue`, `RemainingAllModal` (through
    `orders/logic.ts`);
  - `program/review/README.md`, `program/backlog/BACKLOG.md`.
- A rule the ticket did not name: a part cannot become «հատ» / «հավաքածու» while a counted quantity holds a fraction
  (B-PARTFORM-8). Without it, D-AS-16 could be broken through the part's form.
- The front refuses the point as it is typed (the ticket's «no decimal point accepted»). Because «1.5» typed fast would
  otherwise turn into a quiet «15», a note under the field says why until the field is left (B-FIELD-8).
- The texts: `lang` gets `app.units`, `qty_whole`, `unit_fraction`, `invoice_ref`, `orders.ignored.quantity_whole`,
  `orders.file_rows_whole`; the i18n files get `wh.putWin.qtyWhole`. `part_in_orders` now names the orders / invoices.

## For the owner

Ինչ փոխվեց
- Մուտքագրել / Փոխել / Տեղափոխել — «հատ» կամ «հավաքածու» պահեստամասի քանակում կետ կամ ստորակետ չի գրվում, թվային ստեղնաշար է բացվում, իսկ կետ սեղմելիս դաշտի տակ գրվում է «Քանակը պետք է ամբողջ թիվ լինի (հատ)» (առաջ՝ 1.5 հատ ընդունվում էր)
- «լ», «կգ», «մ» պահեստամասեր — 1.5 և մինչև երեք նիշ տասնորդական, ինչպես առաջ
- Նոր պատվեր / Խմբագրել — «հատ» տողում 2.5-ը մերժվում է նույն բառերով, պահպանելը անջատված է (առաջ՝ ընդունվում էր)
- Ընդհանուր «Մնացած» — նոր քանակը «հատ»-ի համար միայն ամբողջ (առաջ՝ կոտորակ էլ էր անցնում)
- Ինվոյսի «Ստացված» — «Վթարված»-ը «հատ» տողում միայն ամբողջ (առաջ՝ 0.5 էլ էր անցնում)
- Մուտքագրել ինվոյս — «հատ» պահեստամասի կոտորակային քանակով տողը անտեսվում է «Քանակը պետք է ամբողջ թիվ լինի (հատ)» պատճառով (առաջ՝ հաշվվում էր)
- Պահեստամասի ձև — նվազագույնը «հատ»-ում միայն ամբողջ, իսկ միավորը չի դառնում «հատ», եթե պահեստում / պատվերում կա կոտորակային քանակ (առաջ՝ թույլատրվում էր)
- Պահեստամասի էջ › «Ջնջել» — եթե պահեստամասը պատվերում կամ ինվոյսում է, միանգամից բացվում է պատճառը՝ պատվերների համարներով, և «Արխիվացնել» (առաջ՝ նախ «Ջնջե՞լ» հարց, հետո մերժում առանց համարների)

Landing. I ran the dry run: `git merge --no-ff --no-commit as-010` in a throwaway worktree of `main` (`acf6df0`) came
out **clean**, and that worktree was removed afterwards. The planner lands, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-010
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-010/wt
git -C /home/mush/projects/autoservice branch -d as-010
rm -rf /home/mush/projects/.work/as-010
cd /home/mush/projects/autoservice && composer install && npm run build   # no migration in this ticket
php artisan as:check-whole                                                 # 0 fractions expected
docker exec tb-pg-test psql -h 127.0.0.1 -U tb -d tb_test -c 'drop database autoservice_as010'
```

The click-through (the acceptance path):

```zipup-checks
ticket: AS-010
list: a quantity in «հատ» / «հավաքածու» is whole, «լ» keeps decimals
where: http://127.0.0.1:8000 after the landing
- Պահեստ › «Մուտքագրել» → a part in «հատ» | type 1.5: the point is not typed, the note «Քանակը պետք է ամբողջ թիվ լինի (հատ)» stands under the field; on a phone the keyboard is digits only
- Պահեստ › «Մուտքագրել» → a part in «լ» (make one in the part form if none) | 1.5 is accepted and saved
- a part's page → a place's «Փոխել» / «Տեղափոխել» (a «հատ» part) | no point typed; whole numbers save as before
- the part form of a «հատ» part | the minimum takes digits only; switching a «լ» part with 1.5 in an order to «հատ» → refused on «Միավոր»
- Պատվերներ › «Նոր պատվեր» → a line in «հատ» | 2.5 cannot be typed; pasting 2.5 → the refusal under the line and the save off
- an invoice with a «հատ» row of 2.5 | the preview shows it ignored with «Քանակը պետք է ամբողջ թիվ լինի (հատ)»; it fills nothing
- the invoice's «Ստացված» | «Վթարված» in a «հատ» row takes whole numbers only
- a part that is in an order → «⋯» › «Ջնջել» | the refusal names the order (P-…) and offers «Արխիվացնել», no «Ջնջե՞լ» question
```
