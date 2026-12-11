# AS-010 — review

## Review 2026-12-12 (reviewer subagent, opus)

The reviewer read `git diff acf6df0..as-010` against the ticket, the behaviours law and
[program/review/README.md](../../../review/README.md). It returned 6 findings, and the session checked each one against
the code: all six are real. Five are fixed in `db3b556`, and one is deferred. The three new classes of finding are now
lines in review/README.md § Check.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #1 The data check and the unit-change guard counted **ignored** invoice rows. B-INVOICE-11 keeps a fraction row on purpose, so `as:check-whole` failed right after an invoice with such a row | `CheckWholeQuantities::fractions`, `PartService::holdsFraction` | **Fix**: `Part::quantityRows()` leaves out `invoice_lines.is_ignored`. Tested: an ignored fraction row → the check passes and the unit switch is allowed | `db3b556` |
| #2 The invoice page said «a whole number» for a fraction row whose code is not a line of its order (the preview said «not in the order») | `Orders\PageController::invoice` | **Fix**: the reason is `quantity_whole` only when the row's order has a line of that part (one query for every order). Tested | `db3b556` |
| #4 `v-digits` read only `InputEvent.data`: a drop or paste carrying `dataTransfer` got through, and an IME composition cannot be cancelled | `ui/digits.ts` | **Fix**: it now reads `dataTransfer` too, and an empty `data` counts as missing. For an insert that cannot be cancelled it still sends `digits-refused`, and the value's own check shows the error and keeps the save off. B-FIELD-8 now says so. Vitest covers the drop | `db3b556` |
| #5 The note was not reliably announced: the hint had no live role, and the stepper's `role=status` was created with its text already in it | `QtyStepper`, `QtyModal`, `PartForm` | **Fix**: a visually hidden `role=status` region that is always rendered and changes only its text, in all three places | `db3b556` |
| #6 A file whose every matched row was a fraction was refused as «no active order of ours» | `InvoiceMatcher::match` | **Fix**: a new refusal, `file_rows_whole` (HY / EN), names the rows and asks to fix the quantities in the file. Tested | `db3b556` |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #3 Nothing locks the part across a unit change and a quantity write: a լ → հատ switch racing an entry of 1.5 լ could leave a fraction (uncertain) | `PartService::update`, `StockService::put`, the orders' services | Real but narrow: one admin today. `as:check-whole` would find the result | BACKLOG **B-011**, trigger: a second person who edits parts or enters stock (with B-001) |
