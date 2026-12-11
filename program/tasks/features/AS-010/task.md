# AS-010 — a quantity in «հատ» (and «հավաքածու») is a whole number only (D-AS-16)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-010` from `main` **after AS-009 has landed** in `/home/mush/projects/.work/as-010/wt`. Never push. Never `git stash`. |
| Model / effort | opus / medium; say in the first answer which model the chat runs on |
| Complexity | 3 — one rule over the warehouse's and the orders' quantities, server and front, with their tests |
| Depth | `wide` — the shared quantity logic (`app/Warehouse/Quantity.php`, `resources/js/warehouse/logic.ts`) used by two sections: `php artisan test` and `npm test` whole, `npm run build`, the reviewer, shots of two refusals |
| Needs | AS-008, AS-009 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `program/decisions.md` D-AS-16; `program/design/behaviours.md` § 0, § 1, B-STOCK-7, -9, -10, -13, B-FIELD-*; the files below |
| Pre-approved | `app/Warehouse/Quantity.php` (a whole-units rule by unit), `app/Models/Part.php` (which units are whole), the Form Requests and services that take a quantity (`app/Http/Requests/{Warehouse,Orders}/*`, `StockService`, `OrderService`, `RemainingService`, `InvoiceService` / `InvoiceReader`), `PartRequest` (the minimum); `resources/js/warehouse/logic.ts` (`qtyError`, `step`), `QtyStepper.vue` and the orders' quantity fields; i18n HY / EN, `lang/{hy,en}/app.php`; `program/design/behaviours.md` (B-STOCK-10's precision line, B-INVOICE's ignored reasons, the two rules of item 3); `resources/js/Pages/Warehouse/Part.vue` (the delete refusal's words); tests |
| Not pre-approved | changing a column's type, rounding or changing stored data (→ STOP if any fraction is found in these units) |

## Request
The owner, 2026-12-12 (D-AS-16): «հատը միայն ամբողջ թիվ թող լինի» → «այո, հավաքածուն էլ ամբողջ թիվ թող լինի».

## Task
For a part whose unit is **«հատ» or «հավաքածու»** (the owner confirmed «հավաքածու», 2026-12-12), every
quantity is a whole number; «լ», «կգ», «մ» keep three decimals as today.
- **Refused on its field**, HY / EN: «Քանակը պետք է ամբողջ թիվ լինի (հատ)» — in the entry, change, move, the part's
  minimum, an order's line, the general «Remaining»'s new quantity, the damaged quantity at «Ստացված».
- **The front** says it before the server: the stepper and the fields of such a part take digits only (`inputmode`
  numeric, no decimal point accepted), the error under the field (B-STOCK-13).
- **The invoice**: a row whose quantity has a fraction for such a part is ignored with that reason (the ignored rows' rule,
  D-AS-12).
- **The data**: a check that no stock, order line, invoice row, damaged item or minimum of these units holds a fraction
  (none on 2026-12-12) — a migration-free test or command; a fraction found → STOP.

**Acceptance (the owner clicks):** «Մուտքագրել» → a part in «հատ» → 1.5 cannot be typed / is refused with the words above;
a part in «լ» → 1.5 is accepted; a new order → a line in «հատ» → 2.5 refused.

## Project
Behaviour rules: B-STOCK-7, -9, -10, -13, B-FIELD-*, and AS-009's B-ORDER / B-INVOICE / B-REMAIN where they name a quantity;
B-STOCK-10's «the unit's precision kept» amended to say whole units for «հատ», «հավաքածու». No table changes.

## Engineering
### Done — what exists
- `app/Warehouse/Quantity.php:13-40` — `toMilli`, `format`, `human` (three decimals)
- `app/Models/Part.php` — `UNITS` = հատ, լ, կգ, մ, հավաքածու
- `resources/js/warehouse/logic.ts:19,141,152` — `toMilli`, `qtyError`, `step`
- quantities taken in `app/Http/Requests/Warehouse/{PlaceRequest,StockUpdateRequest}.php`, `app/Http/Requests/Orders/OrdersRequest.php`, `app/Orders/{OrderService,RemainingService}.php`, `app/Orders/Invoice/{InvoiceService,InvoiceReader}.php`

### Planned
- One server rule (by the part's unit) used by every request and service above; one front helper used by the stepper and the orders' fields.
- Tests: each route's refusal for «հատ» and acceptance for «լ»; the invoice's ignored row; Vitest for the helper and the stepper.

## Sources
- `program/decisions.md` D-AS-16; the files above; the data check of 2026-12-12 (0 fractions in these units)

## Items
1. The server rule and its use everywhere — tests.
2. The front helper, the stepper, the orders' fields — Vitest.
3. The law: B-STOCK-10 (and the orders' blocks) amended; **and AS-008's two rules the law lacks (D-AS-17):** a part that
   lay anywhere **or is in an order or an invoice** is never deleted — «Ջնջել» is replaced by archiving with that reason
   (a B-PARTS rule; `Part.vue`'s refusal text names the order / invoice); a carried line returns to «Մնացած» when its new
   order's line is removed or that order is cancelled (a B-REMAIN rule) — `law.test.ts` green.
4. The three test commands green; shots of the two refusals (1440, 390, light).
5. **Docs** — `README.md` if it names the precision.
6. **Review** — the reviewer (depth `wide`).
7. **Report** — with the landing block and the click-through list.

## Done when
- No fraction can be saved for «հատ» / «հավաքածու» anywhere; «լ», «կգ», «մ» unchanged; the three commands green; the report,
  the review and the ledger written on `as-010`.
