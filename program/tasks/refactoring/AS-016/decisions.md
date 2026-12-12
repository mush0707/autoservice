# AS-016 — decisions

Technical choices of the ticket session (2026-12-12); the owner's decision is D-AS-28 in
[program/decisions.md](../../../decisions.md).

1. **Damaged items refuse, they are not deleted.** The ticket lists «damaged items» among the rows that go with a part.
   A damaged item hangs on an invoice's row (`damaged_items.invoice_line_id`), so it is an invoice's record. B-PARTS-12
   keeps those records with their part, and the command already refuses on an invoice's row. The command therefore
   refuses on a damaged item too (one more invoice it names). The dev database has one damaged item, of another brand,
   so the run is unchanged.
2. **A part of another brand that fits only the make's models refuses.** The ticket reads «the parts that fit only its
   models». A part with no brand that fits only those models goes with the make. A part that carries another brand
   («Changan») is a link made by mistake, so the owner decides: it is a refusal, never a silent delete (the review's
   finding 1). The dev database has none.
3. **Matched to the brand exactly, any case; listed by a substring.** A part goes when `lower(trim(brand))` is the
   make. A part that names the make anywhere else is listed and kept: in its names, its brand («BYD Auto») or any of
   its codes. The dev database has none.
4. **`grep -ri byd` reads `grep -riw byd`.** The bare `-i` search also matches `orderByDesc` in the code, which is not
   BYD. The word search is empty but for `program/decisions.md`, `program/tasks/features/AS-007/` and this ticket's
   folder. Old screenshots of AS-006, -007, -009 and -012 report «binary file matches»: coincidental bytes in past
   records, left as they are.
5. **The BYD fixtures became Deepal.** Seal → S07, Han → L07, Yuan Plus (Atto 3) → S05 (SL03). Each test keeps its
   meaning: one brand with two models, a «(…)» aside, a trailing «EV». Where a test needs «another brand», the pair is
   Changan / Deepal.
6. **The console shows «->», not «→».** The arrow did not survive the Laravel console's output on this machine.
