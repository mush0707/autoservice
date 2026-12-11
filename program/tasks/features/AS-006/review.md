# AS-006 — review

## Review 2026-12-11 (reviewer subagent, opus)

Base `4c3fbe8`, the diff to `0820bc1` (the shots excluded); instructions [program/review/README.md](../../../review/README.md).
6 findings: 0 high, 1 medium, 5 low. Fixed in `04d0493`; the three test commands green again after it.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. The entry sent the prefilled price even when untouched: a price changed meanwhile by another person was written back to the old one, in this person's name, with no word in the toast (medium) | `resources/js/warehouse/EntryModal.vue`, `submit()` | **Fix**: `sale_price` is sent only when the person changed it or must give it (a new part, a part at 0) | `04d0493` |
| 2. A person without `warehouse.prices.manage` could reach `PriceService::change` with the «same» price read unlocked in `authorize()` (a race, hand-made request only) | `StockStoreRequest::salePrice()` | **Fix**: `salePrice()` is null without the key; the write path checks it again | `04d0493` |
| 3. `authorize()` answered 403 for an unknown `part_id` with a price, and for an explicit `new_part: null` | `StockStoreRequest::authorize()` | **Fix**: `filled('new_part')`; an unknown part goes on to the rules (422 on `part_id`); feature test added | `04d0493` |
| 4. `PriceService::change` refused on `price`, a field the entry does not draw | `app/Warehouse/Price/PriceService.php`, `change()` | **Fix**: the refusal's field is a parameter; the entry passes `sale_price`; unit test added | `04d0493` |
| 5. `max-width: 300px` / `max-height: 320px` written inline in two windows | `EntryModal.vue`, `PriceModal.vue` | **Fix**: `.tb-field-short`, `.tb-price-history` in `resources/css/app.css` | `04d0493` |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 6a. `lookup/parts` answers `places` too, beyond the pre-approved `sale_price` | `LookupController::parts()` | **Kept**: the result line «կա 3 → կդառնա 6» (B-STOCK-12, the acceptance) needs it when the part is picked in the autocomplete; one `whereIn`, not N+1; named in the report's deviations | — |
| 6b. The history has no limit | `PriceService::history()` | **Kept**: a price changes rarely; the list scrolls inside the window (B-MODAL-3); a cap is a choice of what to hide, not needed today | — |

Two lines added to [review/README.md](../../../review/README.md) § Check: a prefilled value sent back unchanged; a
permission checked only in `authorize()`.
