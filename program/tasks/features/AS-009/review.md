# AS-009 — review

## Review 2026-12-12 (reviewer subagent, opus)

The reviewer read `git diff b686df4..as-009` (without the shots) against the ticket, `program/analysis/orders/scenarios.md`,
the behaviours law and [program/review/README.md](../../../review/README.md). It returned 14 findings (the last one is two
items); the session checked each one against the code. One more item was found by the session itself (**Deferred**).
Every fix is in `0aeb560`.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #1 The activate window drew no `status` refusal (an order cancelled meanwhile): the spinner stopped and nothing was said | `orders/ActivateModal.vue` | **Fix**: the refusal stands in the window (B-CONFIRM-7) | `0aeb560` |
| #2 Refusals only as a toast: the customs and receive confirms (the receive's confirm even closed), «Ուղարկել սպասման», the PO upload | `Pages/Orders/Invoice.vue` `customs`, `receive`; `Pages/Orders/Show.vue` `toWaiting`, `upload` | **Fix**: the confirm keeps its reason inside; a row's refusal stays under its row; the order's step refusal is an alert on the page; the upload's under its button (B-TOAST-3, B-FILE-3) | `0aeb560` |
| #3 The activation sent its file as a multipart PUT; PHP 8.3 (the platform) parses multipart only on POST — every activation would be refused on a PHP 8.3 server | `orders/ActivateModal.vue` `save` | **Fix**: POST with `_method: 'put'`. Checked in the browser with and without a file | `0aeb560` |
| #4 Enter in the part search (a scanner's Enter) submitted the whole form and saved the order | `Pages/Orders/Form.vue` | **Fix**: the page is no longer a `<form>`; only its buttons save (B-FIELD-6) | `0aeb560` |
| #5 Typed values lost without the guard: the receive's «Չեղարկել», the suppliers' «Ցանկին» | `Invoice.vue` `stopReceive`; `orders/SuppliersModal.vue` `backToList` | **Fix**: both ask the guard while dirty (B-GUARD-2) | `0aeb560` |
| #6 The filters' counts were global; every scenario showed the total | `Orders\PageController::listProps` `counts`, `facet`; `Index.vue` | **Fix**: each filter's options are counted under the search and the other filters, per scenario too. Test `test_the_lists_filter_counts` | `0aeb560` |
| #7 «Տեղադրել» from Պահեստամասեր claimed the target holds 0 (the window had no `places`) | `warehouse/MoveModal.vue` `result` | **Fix**: without the part's places the line names the target without guessing its numbers (B-STOCK-12) | `0aeb560` |
| #8 O9 / O10's read had no failure state; the spinner came at once | `Index.vue` `loadRemaining`; `Remaining(All)Modal.vue`; `orders/useSlow.ts` | **Fix**: a failed read shows `TErrorState` with retry in the window; the loading line after `--delay-loading` (B-STATE-4, -7) | `0aeb560` |
| #9 O10's picking offered to a viewer; a 20 px checkbox on a tablet | `orders/RemainingAllModal.vue` | **Fix**: picking only with `orders.manage`; the checkbox in a 44 px label (B-NEVER-1) | `0aeb560` |
| #10 The edit form showed the first scenario, not the order's | `Form.vue` `scenario` | **Fix** | `0aeb560` |
| #11 The first empty list showed «Նոր պատվեր» twice | `Index.vue` header | **Fix** (B-STATE-2) | `0aeb560` |
| #12 Dead props (`Show`'s `suppliers`, `Index`'s `activeSuppliers`), an unused CSS rule and expose; README stale | `PageController`, `Show.vue`, `Index.vue`, `app.css`, `TTooltip.vue`, `README.md` | **Fix**: dropped; tests assert they are gone | `0aeb560` |
| #13 The preview's grouping untested; a comment that promised field errors on the form | `orders/ImportModal.vue` → `logic.ts` `previewGroups`; `Show.vue` | **Fix**: the grouping in `logic.ts` with two Vitest cases; the comment corrected | `0aeb560` |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| (session) The order's part search is the warehouse's `lookup/parts` (`warehouse.view`) | `Pages/Orders/Form.vue` `partSource` | Real for a future role; today only the admin exists and holds both keys. AS-008 left the choice to AS-009 | BACKLOG B-010: the first role that orders but does not see the warehouse |

### Rejected

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #14b The PO upload is offered only from «active», though the server takes it in draft / waiting | `Show.vue` `canUpload` | The approved design draws it so: «PO պայմանագիրը կցվում է ակտիվացնելիս» for a draft and a waiting order, the upload from active on | — |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #14a `OrdersDemoSeeder` changed, outside Pre-approved | `database/seeders/OrdersDemoSeeder.php` | The acceptance needs the owner's sample order **active** («against a demo order whose supplier number is 261120MS09167ED»); AS-008's demo had already read it as an invoice. Dev data only; named in the report's deviations | — |

New checks added to [review/README.md](../../../review/README.md) § Check («Learnt in AS-009's review»).
