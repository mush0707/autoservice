# AS-021 — the review

## Review 2026-12-12 (independent reviewer subagent, opus)

11 findings; each checked against the code before its verdict. All the fixes are in one commit after the review (see the
report); `php artisan test` 309, `npm test` 230 and `npm run build` green after them.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. The handover's sale rounded each reservation, so a line split over two places drifted from the order's total by a dram; returns of one line in parts could refund above its amount | `app/Warehouse/Exit/SaleService.php` `fromWorkOrder`; `ReturnService.php` `give` | Fix — real (333 ֏/լ, 0.5 + 0.5 → 334 vs 333). The cumulative quantity is rounded and the difference taken; B-EXIT-8, B-RETURN-2 say so; a test with 333 ֏/լ | the review's fix commit |
| 2. The race test could hang the suite: TRUNCATE before the blocker let go; `@requires` doc-comments not read by PHPUnit 12; `blocker` unconfigured in tearDown | `tests/Feature/Exit/ExitRaceTest.php` `tearDown` | Fix — the blocker rolled back and disconnected first (when configured), `#[RequiresPhpExtension]`, a failed fork fails | the review's fix commit |
| 3. A return put the «no place» rows one by one in line order — a deadlock with a writer locking by id | `ReturnService::give` | Fix — the parts' unplaced rows locked in id order before the puts | the review's fix commit |
| 4. `sale_lines.stock_id`, `write_offs.stock_id` `nullOnDelete` without an index | the migration | Fix — both indexed (the migration is this branch's, not landed) | the review's fix commit |
| 5. N+1 in `placeLabel()` on the write-offs tab and the sale's lines | `ExitController::index`, `Views::saleWithLines` | Fix — `stock.cell`, `stock.description` eager-loaded | the review's fix commit |
| 6. A direct sale of a part priced 0 with no price typed sold for 0 ֏ silently | `SaleService::sell` | Fix — refused on `lines.N.price` (0 typed stays allowed); B-SALE-2 amended (`sale_price` is not null — the case is a price of 0) | the review's fix commit |
| 7. The raw unit in six new messages (EN read «2 հատ») | `StockService::refuseAboveFree`, `set`; `RequestService`, `ReturnService`, `WriteOffService` | Fix — `__('app.units.'.$unit)` (the old `not_enough` with them) | the review's fix commit |
| 8. O10's attach to a missing order answered 404 | `RemainingService::attach` | Fix — refused on `order_id` (`attach_missing`), tested | the review's fix commit |
| 9. A cell's contents and «Չդասավորված» gave no free quantity, so a move prefilled with the whole was refused | `StockQueries::contents`, `unplaced` | Fix — `reserved` / `free` added; B-STOCK-27 says so | the review's fix commit |
| 10. A write-off with both a place and a damaged item silently took the damaged item | `WriteOffRequest::rules` | Fix — `prohibits`, refused on `stock_id` in words; B-WRITEOFF-3 | the review's fix commit |
| 11 (part). `damagedOpen` worked «what is left» out twice | `Views::damagedOpen` | Fix — the PHP filter dropped, the SQL one kept | the review's fix commit |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 11. Unpaginated damaged items and a client's purchases | `Views::damagedOpen`, `Views::purchases` | Deferred — small today; the screens that page them are AS-023's | BACKLOG B-029: AS-023 draws these lists, or more than ~100 rows |
