# The warehouse — a part's code required, and its change with a history (D-AS-10 (3)) — approved (D-AS-11)

A change to the built warehouse (AS-002, AS-003, AS-006), not a new page: the phases of
[pages-process.md](../../pages-process.md) start at 4 (the database) — 2 and 3 do not apply. **Status: approved 2026-12-11
(D-AS-11)** — the database, the scenarios and Q1–Q4 as recommended (a); **built** (AS-007, 2026-12-11).

The owner, 2026-12-11 (D-AS-10): «ապրանքը չի կարող կոդ չունենալ, դա բացառի համակարգում։ ապրանքը կարող է պատկանել մի
քանի մոդելի … նաեվ ժամանակի ընթացքում ապրանքները իրենց կոդը update են անում՝ դա մեզ մոտ պետք է աշխատի նույն
մեխանիզմով՝ որով վերջում համալրեցինք վաճառքի գնի մոդուլը».

## What is there today

- A part has a main code `parts.oem_code` (optional) and a brand, plus other codes `part_codes` (type `oem`,
  `aftermarket` or `supplier`, optional, repeatable); all edited in the library's form (C3 / C4); a code is unique within
  a brand (C4).
- A part fits several models (`part_vehicle_model`, a multi-select in the form) — **already works**; 630 of 631 parts
  have models.
- **272 of the 631 parts have no code at all** (no `oem_code`, no other code) — rows of the first import (TR-693).
- AS-006's entry creates a new part with the name and the kind only — no code.

## The database — what is added (phase 4)

| table | columns | notes |
|---|---|---|
| `part_code_changes` (new) | id, part_id, old_code (null for the first code), new_code, user_id (who), created_at (when) | written in the same transaction as `parts.oem_code`; never edited or deleted; newest first — the same shape as `part_price_changes` (AS-006) |

`parts.oem_code` becomes **required** for every new or edited part (the database's `not null` once the 272 are resolved,
Q1). An old code stays findable: the part search and an invoice's row match a part by its current code, its other codes
**and its old codes** (`part_code_changes.old_code`, normalised as `part_codes.code_norm`).

## The scenarios — what changes (phase 5)

- **K1 The code's window (new; as E2 for the price).** From a part's row («⋯» → «Կոդ») and its page («Փոխել» beside the
  code), for `warehouse.parts.manage`: the current code, the new code, save; below it the history — date and time, who,
  old → new. Refusals on the field: empty, the same code, a code another part of the same brand already holds (with that
  part's name and a link, as C4). The same code writes nothing.
- **C3 / C4 (changed).** A new part in the library's form requires its code; on an existing part the code is read-only in
  the form (changed only in K1, as the price left the form in AS-006). Other codes (aftermarket, supplier) stay in the form.
- **E1 (changed).** AS-006's «+ Նոր պահեստամաս» in the entry asks the name, the kind **and the code**.
- **Search.** A part is found by an old code too, with «հին կոդ → <current>» beside it.

## Questions for the owner

- **Q1. The 272 parts without a code.** (a) They stay, marked «Կոդ չկա» with a filter, and cannot be entered or ordered
  until a code is given (in K1) — *recommended*; (b) they are archived until someone gives them a code.
- **Q2. Which code is required.** (a) The main code (the manufacturer's — for Changan its part no, as in the invoice) —
  *recommended*; (b) at least one code of any type.
- **Q3. The other codes' changes.** (a) Only the main code has the history; other codes stay freely edited in the form —
  *recommended*; (b) every code through K1 with history.
- **Q4. The design.** (a) Built from the kit like AS-006's price window, the owner clicks through — *recommended*;
  (b) drawn in Claude Design first.
