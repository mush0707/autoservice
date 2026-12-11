# AS-006 — entering a part in four fields, and the sale price's own window with its history (D-AS-3, D-AS-8)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-006` from `main` (`9da6033` or later) in `/home/mush/projects/.work/as-006/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 4 — two windows on the built warehouse, a migration, a new permission, server and front together, the law amended |
| Depth | `wide` — `config/permissions.php` and the kit's shared windows change: `php artisan test` and `npm test` whole, `npm run build`, the reviewer, shots |
| Needs | AS-002 (the server), AS-003 (the screens), AS-004 — all on `main` (`578dd9c`) |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `program/analysis/warehouse/entry-and-price.md` (the approved change — **the source of truth**); `program/design/behaviours.md` § 0, § 1, § 9 (B-FORM, B-FIELD, B-AUTO, B-GUARD), § 11 (B-MODAL, B-TOAST), § 15 (B-PARTFORM, B-PICKER, B-STOCK), § 16, § 17; `trennity/analysis/autoservice-warehouse/scenarios.md` § C, § D; `trennity/analysis/autoservice-warehouse/db.md` (the `parts` and `stock` tables); the files under Engineering |
| Pre-approved | the migration of `part_price_changes` and its model; the permission `warehouse.prices.manage` («Վաճառքի գնի փոփոխում») in `config/permissions.php` (seeded to `admin`); the route `PUT warehouse/parts/{part}/price` behind it; extending `POST warehouse/stock` (`StockStoreRequest`, `StockController::store`) to the entry (a new part, the price); `sale_price` in the answer of `lookup/parts`; a lazy / optional Inertia prop for a part's price history on the warehouse's pages; a service for the price under `app/Warehouse/`; `PartRequest`, `PartService`, `PartForm.vue` losing the price; `PutModal.vue` grown into the entry window (or replaced by `EntryModal.vue`); a new `PriceModal.vue` in `resources/js/warehouse/`; `Parts.vue`, `Part.vue`, `Places.vue`, `LowStock.vue` where they open the two windows; kit growth in `resources/js/ui/` if a window needs it; `lang/{hy,en}/app.php`, `resources/js/i18n/{hy,en}.ts`; `program/design/behaviours.md` (the amendments below); tests; `README.md`, `program/README.md` |
| Not pre-approved | a `reason` column (Q3 (a)), back-dated history rows, any other table or column, a stock document / movement (D-PX-968), a new dependency, a design token (→ STOP) |

## Request
The owner, 2026-12-11 (D-AS-3): «մեր պահեստում՝ վաճառքի գինը փոփոխելու եվ դրա պատմությունը գրանցելու ֆունկցիոնալ եվ
ինտերֆեյս ունե՞նք» → «եվ վաճառքի գին դնելու/ դրա փոփոխման եվ պատմության մոդալը առանձին պետք է լինի։ Պահեստամաս
մուտքագրելիս՝ հիմա պետք է միայն գրադարան, այս պահի առկա քանակ, գտնվելու վայր եվ վաճառքի գին դրվի, ուրիշ ոչինչ
հարկավոր չէ»։

Approved the same day (D-AS-8): «D-AS-3-ով սկսենք, Q1–Q4 առաջարկվածներով».

## Questions and answers
- Q1: a part not in the library — A: (a) the entry window offers «+ Նոր պահեստամաս» with the name and the kind only, the
  rest later in the library's form (owner, 2026-12-11, D-AS-8).
- Q2: the part already lies in that place — A: (a) the typed quantity is **added** to what is there, as D1 today.
- Q3: a reason for a price change — A: (a) not needed; who and when only.
- Q4: the design — A: (a) the two windows built from the kit like the approved stock windows (put / change / move); no
  Claude Design round; the owner clicks through.

## Task
**E1 — Enter a part (Մուտքագրել).** One window (the approved «Տեղադրել» window, 560 px, grown — B-STOCK-4) with four fields
only, in this order:
1. **the part** — the library's autocomplete (name, any code, the model it fits — `lookup/parts`); when nothing fits and
   the person has `warehouse.parts.manage`, the list's last line «+ Նոր պահեստամաս «<typed>»» turns the field into two:
   the name (HY, prefilled with the typed text) and the kind (section → kind select); the part is created with those two,
   unit «հատ», no codes — the rest later in the library's form. Fixed (read-only, as today) when opened from a part's page;
2. **the quantity there is now** — the stepper (B-STOCK-7, -9); **added** to what already lies in that place (Q2), the
   result line as today (B-STOCK-12: «A-03-12-ում արդեն կա 4 → կդառնա 6»);
3. **the place** — the picker as today (cell / description, B-PICKER-*); fixed when opened from a cell;
4. **the sale price** — whole drams, prefilled with the part's current price (empty and required for a new part or a
   price of 0); a different number is saved as a price change (written to the history). A person without
   `warehouse.prices.manage` sees the price read-only.

Save once: the new part (if any), the stock and the price change **in one transaction**; a refusal stays on its field
(no part, quantity ≤ 0 or beyond the unit's precision, no place / a switched-off cell, price not a whole number ≥ 0, a
new part with no name or kind). The toast names the part and the place; the changed rows light up (B-STOCK-15).

Opened from: **Պահեստամասեր's main button** «Մուտքագրել» (`warehouse.stock.receive`; the library's «Նոր պահեստամաս»
stays, as a secondary button, for `warehouse.parts.manage`), a part's page (its «Տեղադրել» becomes this window with the
part fixed), a cell (A7, the place fixed), Քիչ մնացորդ's «Տեղադրել» (as today, through the part's page).

**E2 — The sale price's window (Վաճառքի գին).** From a part's row (its actions menu) and its page (a «Փոխել» beside the
price), for `warehouse.prices.manage`; a person with only `warehouse.view` sees the history read-only from the part's page.
Top: the current price, the new price field, «Պահպանել» (off while the number equals the current one — B-STOCK-11's
pattern). Below: the history, newest first — date and time (as the clock says, Asia/Yerevan), who, old → new (old «—»
for the first price). The same price writes nothing. Empty history: «Գինը դեռ չի փոխվել». Saved: the window stays open,
the new row lights at the top of the history, one toast; the page's price changes after the server's answer.

**C3 / C4 (changed).** The library's part form loses the price (its «Վաճառք» section keeps the unit); editing a part never
changes its price. A new part from the library starts with price 0.

**Acceptance (the owner clicks):** Պահեստամասեր → «Մուտքագրել» → a part from the library, 3, a cell, a new price → the
toast, the row's stock and price; the same part into the same cell again → «կա 3 → կդառնա 6»; a name that is not in the
library → «+ Նոր պահեստամաս» → name and kind → saved, the part is in the library; a part's row → «Վաճառքի գին» → a new
price → the history shows you, now, old → new; the library's form has no price; every refusal on its field; HY / EN,
light / dark, 1440 / 390.

**Out of scope:** a purchase price, a reason for a change, editing or deleting a history row, D2 / D3 (unchanged), the
orders (D-AS-4).

## Project
Built from the kit and the approved warehouse windows (Q4 (a)); no new Claude Design round — phase 6 does not apply.
Scenarios: E1, E2, C3, C4 of `program/analysis/warehouse/entry-and-price.md`; D1, A7, B3 of trennity's `scenarios.md`.
Design rules: G-UX-05 (errors on their fields), G-UX-19 (windows on a phone) of `trennity/design/rules.md`.
Behaviour rules it touches: B-STOCK-1…18, B-PICKER-1…13, B-PARTFORM-1, -4, B-AUTO-*, B-FORM-*, B-FIELD-*, B-GUARD-*,
B-MODAL-*, B-TOAST-*, B-FEEDBACK-1, -3, -10, B-NEVER-8. **The law is amended in this ticket (B-ARCH-6, phase 7):**
B-STOCK-2 (the entry is the «Տեղադրել» window with four fields and its own openers), B-PARTFORM-1 (the price leaves the
form), and a new block **B-PRICE-n** in § 15 (the price window: who opens it, the off save on the same number, the history's
order and columns, the saved row's light-up, read-only without the permission, never an optimistic price); the new part
inside the autocomplete as a B-AUTO rule if § 9 does not already carry «create from the typed text». § 17's kit map gains
the new windows. `law.test.ts` green.

Tables: `parts.sale_price` (stays the current price), `stock` (D1 as today), `part_kinds`, and the new `part_price_changes`:

| column | type | notes |
|---|---|---|
| id | bigint pk | |
| part_id | fk → parts, cascade on delete | a part that is deleted (never stocked, C5) takes its history |
| old_price | unsigned bigint, null | null for the first price |
| new_price | unsigned bigint | whole drams |
| user_id | fk → users, restrict | who |
| created_at | timestamptz | when; no `updated_at` — a row is never edited |

Index `(part_id, created_at desc)`. Written in the same transaction as `parts.sale_price`, the row locked.

## Engineering
### Done — what exists
- `routes/web.php:75` — `POST warehouse/stock` (`warehouse.stock.receive`) → `StockController::store`, `StockStoreRequest` (`part_id` + `PlaceRequest::placeRules()`)
- `app/Warehouse/Stock/StockService.php:23` — `put()`: one transaction, adds to the place's quantity, marks a description used
- `app/Warehouse/Library/PartService.php:106` — sets `sale_price` on create / update; `app/Http/Requests/Warehouse/PartRequest.php:22,39` — the price's rule
- `app/Models/Part.php:12-21` — `sale_price` fillable, default 0, integer cast
- `app/Http/Controllers/Warehouse/PageController.php:117` — the part's props; `LookupController` — `lookup/parts`
- `resources/js/warehouse/PutModal.vue` — D1's window (part autocomplete when opened from a cell, `PlacePicker`, `QtyStepper`, the result line)
- `resources/js/warehouse/PartForm.vue:33,113,175` — the price field
- `resources/js/Pages/Warehouse/Parts.vue:202,214` — the main button «Նոր պահեստամաս»; `Part.vue:60-92,269` — the put window, `?put=1`, the price shown
- `resources/js/Pages/Warehouse/LowStock.vue:40` — «Տեղադրել» → the part's page `?put=1`
- `config/permissions.php:8-14` — the warehouse's permissions
- `app/Warehouse/Import/PartsImporter.php` — sets no price (so writes no history)

### Planned
- Migration + `PartPriceChange` model; a price service (`change(Part, int $drams, User)`: lock the part, same price → nothing, else update + history row).
- `warehouse.prices.manage` in `config/permissions.php`; `PUT warehouse/parts/{part}/price` + its Form Request (`price` required integer 0…2 000 000 000).
- `StockStoreRequest` / `StockController::store`: `part_id` **or** `new_part.{name_hy, kind_id}` (the latter refused 403 without `warehouse.parts.manage`), `sale_price` (optional; a change refused 403 without `warehouse.prices.manage`); one transaction over the three writes.
- The history to the front through Inertia (an optional / lazy prop loaded by a partial reload when the window opens) — no new JSON route.
- `PartRequest`, `PartService`, `PartForm.vue`: the price out; `lookup/parts` answers `sale_price`.
- Front: the entry window, `PriceModal.vue`, the openers; i18n HY / EN (`wh.entry.*`, `wh.price.*`); validation texts in `lang/{hy,en}/app.php`.
- Tests: feature tests for both routes and every refusal (no permission 403, guest → login, each field), the transaction (a failing stock write leaves no new part and no price row), same price → no row, history order; the import writes no row; Vitest for the entry's logic (the new-part switch, the price's prefill and «changed», the result line) and the price window's off-save; `RoutesTest` stays green.

## Sources
- `program/analysis/warehouse/entry-and-price.md`, `program/decisions.md` (D-AS-3, D-AS-8)
- `routes/web.php`, `config/permissions.php`, `app/Warehouse/Stock/StockService.php`, `app/Http/Requests/Warehouse/{StockStoreRequest,PartRequest}.php`, `app/Models/Part.php`
- `resources/js/warehouse/{PutModal,PartForm}.vue`, `resources/js/Pages/Warehouse/{Parts,Part,LowStock}.vue`
- `program/design/behaviours.md` § 15

## Items
1. The database: the migration, the model, the price service with its tests.
2. The price's route and permission (E2's server), the history prop; the part form's price out (C3 / C4) — tests.
3. The entry's server: `POST warehouse/stock` grown (new part, price) in one transaction — tests.
4. The law: B-STOCK-2, B-PARTFORM-1 amended, B-PRICE-n written, B-AUTO if needed, § 17 — `law.test.ts` green.
5. The entry window (E1) and its openers; the price window (E2) and its openers; the library's form without the price — Vitest.
6. The three test commands green; shots in `data/` — Պահեստամասեր with the entry window, the new-part state, the price window with its history, at 1440 / 768 / 390, light and dark.
7. **Docs** — `README.md`, `program/README.md` (the warehouse's row, the new permission), `entry-and-price.md`'s status «built».
8. **Review** — the reviewer (depth `wide`).
9. **Report** — with the landing block and the click-through list.

## Done when
- A part is entered in one window with four fields (a new one by name and kind), its quantity added to the place, its
  price changed and recorded; the price window shows who and when, old → new; the library's form has no price.
- The three test commands green; the report, the review and the ledger written on `as-006`.
