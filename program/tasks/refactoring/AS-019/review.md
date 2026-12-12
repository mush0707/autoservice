# AS-019 — review

## Review 2026-12-12 (general-purpose reviewer subagent, opus)

Base `fa1ad09`, the code commit `1bbf4cf`; instructions [program/review/README.md](../../../review/README.md). 6 findings,
all minor: 6 fixed in the review's commit.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. The ticket's «compact stepper» not done: the «Նոր պատվերում» column took the window's free width (273 px at 1440) | `orders/RemainingAllModal.vue`, the stepper's `<th>` | Fix — the column is `w-1` now: it takes only the stepper's own width (143 px); the window 983 → 854 px; B-TABLE-12 says it | the review's commit |
| 2. A text that is not a name (an ignored row's reason) can still widen the window | `orders/ImportModal.vue`, the reason line | Fix — the reason has the name's measure (`tb-cell-text`); a new § Check line («A width any text can drive») | the review's commit |
| 3. The law says the phone's table scrolls; on a phone these windows show record rows | `behaviours.md` B-MODAL-2; `TModal.vue`'s docblock | Fix — «its table becomes record rows (B-TABLE-7) or scrolls inside» | the review's commit |
| 4. B-CODE-1 and B-ORDER-4 still said md 500 px | `behaviours.md` | Fix — 540 px, as B-MODAL-2 and B-PRICE-1 | the review's commit |
| 5. B-TABLE-12 says every heading stays on one line; the name headings had no `text-nowrap` | the three windows' name `<th>` | Fix — `text-nowrap` on them | the review's commit |
| 6. The test found the CSS block by its comment; the contain scoping not held; PriceModal, CodeModal and a tablet width not measured | `ui/__tests__/modal-size.test.ts`; `data/widths.txt` | Fix — the block found by its selector, its media checked at 576 px, every rule in it held to `tb-modal-fit`; widths re-measured with PriceModal and CodeModal at 1440 (540 px, no scroll) and the general «Մնացած» at 768 (the screen narrower than its columns: it scrolls inside, as B-MODAL-2 allows) | the review's commit |
