# The warehouse — entering a part and the sale price's window (D-AS-3) — approved (D-AS-8)

A change to the built warehouse (AS-002, AS-003), not a new page: the phases of [pages-process.md](../../pages-process.md)
start at 4 (the database) — 2 and 3 do not apply. The approved base: `trennity/analysis/autoservice-warehouse/db.md` and
`scenarios.md`. **Status: approved 2026-12-11 (D-AS-8)** — the database, the scenarios and Q1–Q4 as recommended (a); built by AS-006.

## The database — what is added (phase 4)

| table | columns | notes |
|---|---|---|
| `part_price_changes` (new) | id, part_id, old_price (integer drams, null for the first price), new_price (integer drams), user_id (who), reason (text, null — only if the owner wants it, Q3), created_at (when) | written in the same transaction as `parts.sale_price`; never edited or deleted; newest first |

Nothing else changes: `parts.sale_price` stays the current price; `stock` stays as it is (the entry writes one `stock` row).
The parts' import (C7) that sets a price writes a history row too, by the person who ran it.

## The scenarios — what changes (phase 5)

- **E1 Enter a part (new; replaces C3 + D1 for the everyday work).** One window, from Պահեստամասեր's main button and from a
  part's page. Four fields only:
  1. the part — picked from the library (search by name, any code, the model it fits);
  2. the quantity there is now;
  3. the place — a cell (from the tree / by code) or a description (B3);
  4. the sale price — prefilled with the part's current price; a different number is written to the price history.
  Refusals on their fields: no part, quantity not a positive number, no place / a switched-off cell, price not a whole
  number ≥ 0.
- **E2 The sale price's window (new).** From a part's row and its page: the current price, the new price, save; below it
  the history — date and time, who, old → new (and the reason, Q3). The same price again writes nothing.
- **C3 / C4 (changed).** The library's part form loses the sale price (the price is set only in E1 and E2).
- D2 change, D3 move, D4, D5 — unchanged.

## Open questions

- **Q1.** A part that is not in the library (630 are there now): (a) the entry window offers «+ Նոր պահեստամաս» with
  the name and the kind only, the rest later — *recommended*; (b) only from the library — a new part first through the
  library's form.
- **Q2.** The part already lies in that place: (a) the typed quantity is added to what is there (as D1 today) —
  *recommended*; (b) it replaces it («there is now» = a count).
- **Q3.** A reason for a price change (e.g. «մատակարարի գինը բարձրացավ»): (a) not needed — who and when — *recommended*;
  (b) an optional text field.
- **Q4.** The design (phase 6): (a) the two windows built from the kit like the approved stock windows (put / change /
  move), the owner clicks through — *recommended*; (b) drawn in Claude Design first on the approved warehouse design.

## The answers (D-AS-8, 2026-12-11)

Q1 (a), Q2 (a), Q3 (a), Q4 (a) — the recommended ones: «D-AS-3-ով սկսենք, Q1–Q4 առաջարկվածներով». So `part_price_changes`
has no `reason` column; the history starts today (no back-dated rows for the prices already set); the parts' import sets no
price today (`PartsImporter` has none), so it writes no history row.
