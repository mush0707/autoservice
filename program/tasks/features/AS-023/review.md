# AS-023 — review

## Review 2026-12-12 (independent reviewer subagent, claude-opus-5-5)

The diff `7c20d63..cbeeb22` (the shots left out) read against the ticket, `program/review/README.md`, the law and CLAUDE.md:
12 findings — 0 high, 3 medium, 9 low. Each checked against the code by the session.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Commit |
|---|---|---|---|
| 1. A toast's «Բացել» after a sale (the tab then changes) calls `openSale` of a page instance the GET visit remounted — nothing opens | `Pages/Warehouse/Exit.vue` `sold()`, `returned()` | Fix: the actions navigate by the sale's link (`openSaleLink`), the window opens on arrival (B-EXIT-16, B-TOAST-10) | the review's commit |
| 2. `openSale` without a latest-only guard: open A, then B — A's answer may land in B's window | `Exit.vue` `openSale()` | Fix: a sequence number; the answer is taken only for the sale asked last and only when its id matches (B-SEARCH-10) | same |
| 3. O10's orders cut by a global `limit 50` and filtered in the browser: a supplier's older drafts vanish | `Orders\PageController::remaining`, `Orders\Views::attachable` | Fix: the remaining lines' suppliers' orders, 50 each (`attachableFor`); a test that another supplier's order is not sent | same |
| 4. `feed`, `damagedCount`, `lowStockCount` (and the tabs' lists) computed on every partial reload | `ExitController::index` | Fix: closures | same |
| 5. The return's «Հետ» then «Վերադարձնել» throws away what was typed | `exit/SaleViewModal.vue` `startReturn()` | Fix: the picks are kept until the window opens anew (B-NEVER-7) | same |
| 6. O10's attach: the window closable while it sends; a line's refusal from the attach shown under the select | `orders/RemainingAllModal.vue` | Fix: `:persistent="busy"`; `lineErr` reads both forms | same |
| 7. The raw stored unit in a translated message («a whole number for հատ» in EN) | `SaleModal`, `WriteOffModal`, `MissingModal` | Fix: `unit()` (AS-021's lesson) | same |
| 8. The part's movements: a broken return and a damaged item's write-off drawn «−» though the stock did not move | `Views::partMovements`, `Part.vue` `mvRows` | Fix: `from_stock`; only a move of stock has a sign; B-EXIT-22 amended | same |
| 9 (in part). S6's async orders overwrite a choice already made; a failed read says «no orders» | `service/MissingModal.vue` | Fix: a choice made is kept; a failed read shows `TErrorState` with «Կրկին փորձել» | same |
| 10. `openOrders` readable by a `service.view`-only person | `Service\PageController::show` | Fix: null unless `orders.manage`; tested | same |
| 11. The nav count's words on a plain span's `aria-label` are not read | `Layouts/AppLayout.vue` | Fix: the number `aria-hidden`, the words in a `visually-hidden` span; the smoke test reads them | same |
| 12. A client's name on the part's page for one with `warehouse.view` alone | `Views::partMovements` | Fix: the name only to `clients.view` or `warehouse.exit` (B-EXIT-22); tested | same |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger |
|---|---|---|---|
| 9 (the rest). S6's two tiles and the order list are `aria-pressed` buttons, not one radio group with arrows | `service/MissingModal.vue` | Real, cheap to postpone: press and Enter work; a kit tile choice serves S2 and S6 together | B-032 |

New classes of finding: one line «Learnt in AS-023's review» in `program/review/README.md` § Check.
