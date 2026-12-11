# AS-008 — review

## Review 2026-12-12 (reviewer subagent, opus)

The reviewer read `git diff 3bd3cc6..HEAD` against the ticket, `program/analysis/orders/{db,scenarios}.md` and
[program/review/README.md](../../../review/README.md). It returned 10 findings; the session checked each one against the
code. It also found one item itself while writing the tests (the last row of **Deferred**).

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #1 A cancelled order kept its supplier number locked. An order re-made after a cancel (the only way to fix an active order, D-AS-4) could not be activated with the contract's number, so its DPL could never be read | `create_orders_tables` `orders_supplier_order_no_unique`; `OrderService::bySupplierNumber` | **Fix**: the index and the check leave out cancelled orders. The cancelled order keeps the number in its history. Test `test_a_cancelled_order_frees_its_number_for_the_order_made_again` | the review's commit |
| #2 A formula cell (`=C2*D2`, common in AMOUNT) was read as its text, and the row was refused | `InvoiceReader::value` | **Fix**: a formula gives its cached result (`getOldCalculatedValue`), or its calculated one. Test `test_a_formula_cell_is_read_as_its_value` | the review's commit |
| #3 In the general «Մնացած», a part without a code was refused on `lines.{i}.part_id`, a field that window does not draw | `RemainingService::newOrder` | **Fix**: the code is checked on the picked line first, and the refusal lands on `lines.{i}.line_id`. Covered in `RemainingServiceTest` | the review's commit |
| #4 The invoice page put «code not in the order» on every ignored row whose order was found, `code_ambiguous` rows too | `Orders\PageController::invoice` | **Fix**: a new reason `code_unmatched`, «does not fit one line of P-…», which is true in both cases. The exact reason needs a column outside db.md, and the preview already shows it | the review's commit |
| #5 Every viewer got the suppliers' phones, e-mails and notes | `Orders\PageController::listProps` `suppliers` | **Fix**: everyone gets id, name and active. The contacts and the count go only to `suppliers.manage`. Covered in `OrdersPagesTest` | the review's commit |
| #7 The whole workbook was loaded before the row limit was checked, so a huge file gave a 500 | `InvoiceReader::read` | **Fix**: `listWorksheetInfo` first, then refuse on `file_too_long` before `load` | the review's commit |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #8 Two suppliers' active orders with one short number refuse a file as «two suppliers», even when the codes fit only one | `InvoiceMatcher::match` | Real but rare: the supplier numbers are long contract numbers (`261120MS09167ED`) | BACKLOG B-007: the first refusal of a real file for this reason |
| #9 The warehouse's built screens do not name the no-place row: the part's page shows a blank place, and `Parts.vue`'s `only` lacks `unplacedCount` | `Warehouse/Part.vue` `placeName`, `Warehouse/Parts.vue` `useListQuery` | Real. They are screens, which is AS-009's scope (O12 «Չդասավորված» and «Տեղադրել» are its items). Named in the report as AS-009's | BACKLOG B-008: AS-009 |
| (the session) `WarehouseRequest::messages` uses flat keys `gt.numeric`, `max.string`, `min.numeric`. Laravel reads a size rule's custom message by the rule only (`gt` → `['numeric' => …]`), so those warehouse messages never show: English defaults appear instead (G-UX-05) | `app/Http/Requests/Warehouse/WarehouseRequest.php` `messages()` | Real, in the warehouse (outside this ticket's Pre-approved). Fixed for the orders' requests (`OrdersRequest`) | BACKLOG B-009: the next change of `WarehouseRequest` |

### Rejected

None.

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| #6 «the unit's precision» is not enforced per unit (0.5 of a «հատ» passes) | `OrderRequest`, `ReceiveRequest`, `RemainingOrderRequest` | The warehouse has no precision per unit either: its rule is three decimals (`numeric(12,3)`, `decimal:0,3`), and that is the reading kept here. A whole-number rule for «հատ» would be a change to the warehouse too, and the owner can ask for it | — |
| #10 The number test exercises the sequence on two connections, not two `create` calls; the receive test fails on a refusal, not on `put` itself | `OrderServiceTest`, `InvoiceServiceTest` | The service takes the number only from that sequence inside its transaction, so the sequence's guarantee is the service's. A refusal after the first `put` exercises the same rollback | — |

### Owner

None.
