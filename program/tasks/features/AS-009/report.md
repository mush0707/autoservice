# AS-009 — report (2026-12-12)

The screens of Պատվերներ, built from the approved design D-AS-14 («Car service: Orders to suppliers»), on top of
AS-008's server: O1–O12, the warehouse's «Չդասավորված» among them. The law is amended (B-ORDER, B-INVOICE, B-REMAIN,
B-FILE, B-STOCK-24 and three more). The session ran on **Opus 5.5** (opus / high, as the ticket asks), on branch `as-009`
in `/home/mush/projects/.work/as-009/wt`. Commits: `d0d0055` (the screens, the kit, the law, the server's reads),
`63df0b0` (docs, shots), `0aeb560` (the review's fixes) and this report's commit.

## What was done

1. **The design read** with the artifacts tools: `Orders.dc.html` whole (its 44 scenes, the texts and the logic), the
   warehouse's change in `Warehouse.dc.html`, `structure.dc.html`. The tool serves the artifact's live version
   `1797023902-5557`, not the ticket's `1797021102-7da9` (see Deviations).
2. **The law** (`program/design/behaviours.md`, B-ARCH-6):
   - § 15 gets a Պատվերներ block. It names the generic blocks the section uses, then adds the rules the law lacked:
     B-ORDER-1…8, B-INVOICE-1…10, B-REMAIN-1…7, B-FILE-1…6.
   - New elsewhere: B-STOCK-24 (stock with no place), B-FILTER-35 (a state option drawn as its badge), B-AUTO-13 (a page
     draws a found row its own way).
   - B-HEADER-2 is amended: the orders' list keeps the design's three secondaries on a desktop.
   - § 17's kit map has the new pieces.
   - `law.test.ts` now scans `Pages/Orders` and `resources/js/orders` too; it is green.
3. **The kit grew** (all shown on `/ui`, section «Պատվերների բաղադրիչներ»):
   - `TSteps`: the steps line with who / when.
   - `TFileDrop`: a file's field, one line or a block.
   - `TTooltip`: hover / focus on a desktop after `--delay-tooltip`, a press on touch.
   - `TButton variant="attention"` (orange outline) and `TBadge tone="cyan"`.
   - A filter option's `tone`, and `TAutocomplete`'s `item` slot.
   - `PageHeader`: the badge beside the title, a line under it, a mono title.
   - `QtyStepper`: a hidden label and a disabled state.
4. **The screens** (`resources/js/Pages/Orders/*`, `resources/js/orders/*`):
   - **O1 the list.** The global buttons in the design's order: on a tablet «Մատակարարներ» folds into «⋯», on a phone
     «Մուտքագրել ինվոյս» too. One search; the hit is marked in our number, the supplier's and the invoice's. Three
     filters; the status filter shows its badges. Every count follows the search and the other filters. A row has its
     invoice link and its «Մնացած». Desktop 8 columns, tablet 4, phone record rows. States: first empty, nothing found,
     a refresh, an error.
   - **O2 / O3 the form, a page.**
     - `/orders/new` and `/orders/{order}/edit`; the supplier and the scenario.
     - The part search draws each part's code, «Կոդ չկա», «հին կոդ … → …» and the models as chips. A part already in
       the order, or one without a code, is greyed with its reason.
     - Each line has its stepper and its unit.
     - The foot sticks: «Պահպանել սևագիր» and «Ուղարկել սպասման», or «Պահպանել փոփոխությունները».
     - Every refusal shows on its field, and the guard asks before the page is left.
   - **O4 / O5 / O6 the order's page.**
     - The header holds only the actions the status allows.
     - The steps line has who / when.
     - The lines show ordered, confirmed (the damaged in red), remaining (orange, or «նորից պատվիրված»), price and
       amount, with the totals.
     - The side holds the data and the files: the PO contract is uploaded from «active» and downloaded at any time.
     - «Ակտիվացնել» asks for the supplier's number, refuses a used one with a link to the other order, and takes an
       optional PO file.
     - «Չեղարկել» is a danger confirm with a required reason. Once the order is in an invoice the button is disabled and
       a tooltip says why.
   - **O7 the import.**
     - Two steps; the file is read the moment it is chosen.
     - The number comes from the file's name and is editable; a number already used is refused on its field.
     - Four tiles, then one block per order: its rows, ordered vs in the file, the difference in orange, «→ Pickup».
     - Rows that do not fit are muted, give their reason and count nowhere.
     - A refused file says why in the server's words and offers «Այլ ֆայլ».
   - **O8 the invoice's page.**
     - The steps; «Հասել է մաքսային» asks a confirm that names the orders.
     - «Ստացված» stays on the page: a «Վթարված» stepper per row (0 … the row's quantity, its refusal under it), the row
       tinted red, and the sticky «Պահեստ կմտնի 187 · Վթարված 3».
     - One confirm, then one request.
     - Afterwards the page says what entered, with «Դասավորել Պահեստում»; the damaged are listed apart.
   - **O9 / O10 «Մնացած».**
     - The order's own is read-only.
     - The general one shows one supplier at a time (its count beside it). A line is picked by its checkbox, and its
       stepper proposes the remaining quantity.
     - The foot says what is picked; «Ստեղծել նոր պատվեր» opens the new draft.
     - Both windows read `/orders/remaining` by a partial reload and never change the URL.
   - **O11 the suppliers.** A window with the list, the form in its place, and archive / restore.
5. **O12 in the warehouse** (B-008 closed).
   - Պահեստամասեր gets the «Չդասավորված» toggle with its count (`?place=none`).
   - Such a row reads «Առանց տեղի · N» and offers «Տեղադրել»: the move window from «Առանց տեղի», the whole quantity
     offered.
   - The part's page names the row «Առանց տեղի · Ստացված, դեռ չդասավորված».
6. **The server: only what the screens read.**
   - `GET /orders/new` and `GET /orders/{order}/edit` (`orders.manage`; a status past «waiting» goes back to the order).
   - The filters' counts.
   - The invoice's step history and its file's size.
   - A line's damaged quantity.
   - The part's models (the order's pages and `lookup/parts`).
   - An ignored preview row's own order.
   - Dropped: two props no page reads.
   - The demo leaves the order the owner's sample names **active**, so that the acceptance path can enter it.
7. **i18n.** 233 orders' texts in HY and EN, plus the warehouse's few and the kit's.

## Tests

| Command | Result |
|---|---|
| `flock … php artisan test` | **220 passed** (2725 assertions). New or changed: the form pages (new, edit, a status past «waiting» → back, 404), the filters' counts under the other filters, the invoice's history and size, the line's damaged, the lookup's models, an ignored row's own order, the demo's active sample with its preview; the access test now covers 23 orders' routes, and `RoutesTest` counts 64 |
| `flock … npm test` | **168 passed** (16 files). New: `orders/__tests__/logic.test.ts` (25: the status → actions map, the steps, money, the preview's blocks and tiles, the damaged's limits and the receive summary, the remaining's suppliers and picks) and `ui/__tests__/orders-kit.test.ts` (6: TSteps, TFileDrop, TTooltip, the attention button, the cyan badge, the badge option) |
| `flock … npm run build` | clean (vue-tsc + vite) |

**Browser run.** I ran the server of the worktree on :8009 against its own database `autoservice_as009` (on
`tb-pg-test`, never the shared dev one), with Playwright and the machine's chromium 1248. The acceptance path, at 1440:
- «Նոր պատվեր»: «Ուղարկել սպասման» with nothing chosen gives both refusals on their fields. A supplier and two parts
  later the order is sent: it is «Սպասման մեջ».
- «Ակտիվացնել»:
  - empty → its refusal;
  - `261120MS09167ED` → «… արդեն կա՝ P-0005»;
  - a new number → «Ակտիվ», with only «Չեղարկել» left;
  - the same with a PO file attached → the file is listed.
- «Մուտքագրել ինվոյս» with `dpl-sample.xls` → 1 order, 3 rows, 10 601.50 USD. Confirmed → the invoice is «Pickup».
- «Հասել է մաքսային» → «Մաքսայինում». Then «Ստացված»:
  - 200 damaged on a 140 row → «Այս տողում կա 140…» and the confirm stays off;
  - then 2 and 1 → the foot reads «Պահեստ կմտնի 187 · Վթարված 3»;
  - confirmed → «Ստացված է․ պահեստ մտավ 187 · վթարված 3».
- The order's «Մնացած 1» → SMART KEY 150 / 140 / 10.
- The general «Մնացած» → MOBITECH · 3; one line picked → «Ստեղծել նոր պատվեր» → draft P-0010.
- `/warehouse?place=none`: the toggle is pressed and 4 rows are listed. «Տեղադրել» shows «Առանց տեղի · 1 հատ», the
  whole quantity offered → «Տեղադրվեց՝ 1 հատ → …»; 3 rows remain.
- No page error.

**Shots** (`data/`, files only; nobody looked at them in the chat):
- 16 frames — `list`, `list-search`, `list-filter`, `form-pick`, `activate`, `order-nocancel`, `order-cancelled`,
  `order-received`, `inv-preview`, `invoice-customs`, `invoice-receive`, `invoice-received`, `rem-all`, `suppliers`,
  `wh-unsorted`, `wh-put` — at 1440 / 768 / 390, light and dark: `<width>-<theme>-<frame>.png`.
- Four EN ones: `1440-light-en-*`.
- 100 files in all. Each was checked for sideways scroll and page errors: there were none.

## Review

A reviewer subagent (opus) returned 14 findings ([review.md](review.md)). **Fixed (13).** The main ones:
- refusals that were only a toast, or landed in no window, now stand where they happened;
- the activation's file goes as a spoofed POST (PHP 8.3 parses multipart only on POST);
- Enter in the part search no longer saves the order;
- two in-window ways back now ask the guard;
- every filter's count follows the other filters;
- the «Տեղադրել» window no longer guesses the target's numbers;
- the remaining windows have a failure state;
- the preview's grouping moved to `logic.ts`, with a test.

**Rejected (1):** the PO upload before «active» — the design says it is attached when activating. **Kept (1):** the
demo seeder change (it is needed by the acceptance). **Deferred (1, the session's own):** the orders' own part search,
BACKLOG B-010. New checks are in `program/review/README.md` § Check.

## Deviations

- **The design's version.** The artifacts tool serves the live version `1797023902-5557`, not `1797021102-7da9`. The
  frames' names and scenes are those the ticket lists.
- **Two routes outside scenarios.md's table**: `GET /orders/new` and `GET /orders/{order}/edit` (`orders.manage`). The
  design draws the form as a page with its own address. The other server changes only add reads.
- **Files outside Pre-approved:**
  - `database/seeders/OrdersDemoSeeder.php`: the owner's sample order is left active; a generated invoice now stands
    for «pickup».
  - `resources/js/Layouts/PageHeader.vue`: the title's badge, its line, a mono title.
  - `resources/js/warehouse/QtyStepper.vue` and `Pages/Warehouse/Part.vue`: the no-place label (B-008).
  - `app/Orders/Invoice/InvoiceService.php`: the ignored row's `other`.
  - `app/Http/Controllers/Warehouse/LookupController.php`: the models.
- **Where the look follows the kit rather than the frame:**
  - The filters are `TFilterBar` (its chips, the phone's sheet — B-FILTER) instead of three plain dropdown buttons.
  - The part search is the kit's popover list, not a list fixed under the field.
  - A refused invoice file has one title, «Ֆայլը չընդունվեց», and the server's own words, instead of the design's three
    titles (the server names no category).
  - The supplier's country is a text field: the design draws a select with only «Չինաստան».
- **D-AS-16** (a «հատ» / «հավաքածու» quantity is whole) landed on `main` after this branch began. The steppers here
  still accept the warehouse's three decimals; AS-010 carries the rule.

## For the owner

Ինչ փոխվեց
- Պատվերներ — իսկական էկրան՝ ցանկ որոնումով, կարգավիճակ / մատակարար / սցենար ֆիլտրերով, «Մնացած», «Մուտքագրել ինվոյս», «Նոր պատվեր» (առաջ՝ էջը տպում էր տվյալները)
- Նոր պատվեր / Խմբագրել — առանձին էջ՝ մատակարար, պահեստամասի որոնում (կոդ չունեցողը մոխրագույն «Կոդ չկա»), քանակներ, «Պահպանել սևագիր» / «Ուղարկել սպասման» (առաջ՝ չկար)
- Պատվերի էջ — ընթացքի գիծ՝ ով և երբ, տողեր՝ հաստատված, մնացած, գին, «Ակտիվացնել» (մատակարարի համար + PO ֆայլ), «Չեղարկել» պատճառով, ինվոյսից հետո՝ անջատված և բացատրությամբ (առաջ՝ չկար)
- Մուտքագրել ինվոյս — ֆայլը կարդացվում է, նախադիտում՝ ըստ պատվերի, չհամապատասխանողները մոխրագույն և պատճառով, հետո «Հաստատել» (առաջ՝ չկար)
- Ինվոյսի էջ — «Հասել է մաքսային», «Ստացված»՝ ամեն տողում «Վթարված», ներքևում «Պահեստ կմտնի … · Վթարված …», մեկ հաստատում (առաջ՝ չկար)
- Մնացած — պատվերինը՝ միայն դիտում, ընդհանուրը՝ ըստ մատակարարի, նշել տողերը → «Ստեղծել նոր պատվեր» (առաջ՝ չկար)
- Մատակարարներ — պատուհան՝ ցանկ, ավելացնել, խմբագրել, արխիվացնել / վերականգնել (առաջ՝ չկար)
- Պահեստ › Պահեստամասեր — «Չդասավորված» կոճակ թվով, տողում «Առանց տեղի · N» և «Տեղադրել» (առաջ՝ չկար)
- Պահեստամասի էջ — ստացված, դեռ չդասավորված քանակը կոչվում է «Առանց տեղի» (առաջ՝ դատարկ անուն)
- /ui — նոր բաղադրիչներ՝ քայլերի գիծ, ֆայլի դաշտ, հուշում, «Մնացած» կոճակ, կարգավիճակների գույներ

Landing. The session ran the dry run: `git merge --no-ff --no-commit as-009` in a throwaway worktree of `main` (at
`bd9bcc3`, which already holds D-AS-16 / D-AS-17) came out **clean**, and that worktree was removed afterwards. The
planner lands, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-009
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-009/wt
git -C /home/mush/projects/autoservice branch -d as-009
rm -rf /home/mush/projects/.work/as-009
cd /home/mush/projects/autoservice && composer install && php artisan migrate && npm run build
# the demo: on a dev database that already holds AS-008's demo, the seeder does nothing (it is idempotent), and the
# owner's sample order there is already in an invoice. To walk the path with the sample, the dev database is re-made —
# this WIPES everything on it, so only on the owner's word:
#   php artisan migrate:fresh --seed && php artisan db:seed --class=OrdersDemoSeeder
# the session's own database on tb-pg-test, no longer needed:
docker exec tb-pg-test psql -h 127.0.0.1 -U tb -d tb_test -c 'drop database autoservice_as009'
```

The click-through (the acceptance path):

```zipup-checks
ticket: AS-009
list: Պատվերներ' main path and O12, HY / EN, light / dark, 1440 / 390
where: http://127.0.0.1:8000 after the landing and the demo seeder
- /orders | the list, the four buttons, the search «261120» marks the hit, the status filter's badges and counts
- «Նոր պատվեր» | «Ուղարկել սպասման» empty → two refusals on their fields; a supplier, two parts (a part without a code is greyed «Կոդ չկա»), quantities → sent: «Սպասման մեջ»
- the new order «Ակտիվացնել» | empty → refusal; 261120MS09167ED → «արդեն կա՝ P-…» with a link; your number (+ a PO file) → «Ակտիվ», only «Չեղարկել» left
- /orders «Մուտքագրել ինվոյս» | program/analysis/orders/data/dpl-sample.xls → 1 order, 3 rows, 10 601.50 USD; write the number 261120MS09167ED (prefilled from the file's name) → «Հաստատել» → the invoice's page, Pickup
- the invoice «Հասել է մաքսային» | the confirm names the order → «Մաքսայինում»
- the invoice «Ստացված» | 200 on the 140 row → the refusal under it, confirm off; 2 and 1 → «Պահեստ կմտնի 187 · Վթարված 3» → confirm → «Ստացված է…», «Դասավորել Պահեստում»
- the order P-… of 261120MS09167ED | «Մնացած 1» → 150 / 140 / 10; its «Չեղարկել» disabled with its reason (Pickup / customs)
- /orders «Մնացած» | MOBITECH with its count, pick a line → «Ստեղծել նոր պատվեր» → a new draft
- «Դասավորել Պահեստում» (/warehouse?place=none) | «Չդասավորված» pressed, rows «Առանց տեղի · N», «Տեղադրել» → a cell or a description → the row leaves
- «Մատակարարներ» | add with a repeated name / a bad e-mail → refusals; archive / restore
- the account menu | English, dark; the phone width (390): the list's rows, the order's steps down the page, the receive's steppers
```
