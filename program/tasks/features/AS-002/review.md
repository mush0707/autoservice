# AS-002 — review

## Review 2026-12-11 (general-purpose subagent, opus)

The first run was cut by an API error («SSL certificate has expired») before it answered; the second run's findings:

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. Saving a part's card drops its OEM codes after the first (the import keeps every code of `a \| b`, the card sent no `oem` rows back) | `Warehouse\PageController::part()`, `PartService::syncCodes()` | Fix: the card's `codes` are every code but the one in `oem_code`; a test sends the card back and keeps all three | see `report.md` |
| 2. A kind made by a row the import refuses stays in the cache after its savepoint rolls back → the next row's FK error crashes the whole import | `PartsImporter::file()`, `kind()` | Fix: the kinds a refused row made are forgotten (cache and `new_kinds`); a test with a refused row then a good row of the same new kind | see `report.md` |
| 3. `Quantity::toMilli` refuses `.5`, `+1`, `0007.250` that `decimal:0,3` lets through → 500 | `App\Warehouse\Quantity::toMilli()` | Fix: it reads what the rule lets through; unit and feature tests | see `report.md` |
| 4. A refused move / put still adds its typed description to the library | `PlaceRequest::place()`, `StockController` | Fix: the place and the action in one transaction; a test | see `report.md` |
| 5a. Two first puts of one part in one place at once → unique violation, 500 | `StockService::put()` | Fix: the insert in a savepoint; the loser adds to the winner's row | see `report.md` |
| 5b. Opposite moves could deadlock (source locked, then destination) | `StockService::move()` | Fix: both rows locked in id order | see `report.md` |
| 7. `as:import-parts` exits 0 when rows were refused | `ImportParts::handle()` | Fix: exit 1 when the report has errors; a test | see `report.md` |
| 9a. `db:seed` (also the permission sync) brings the demo row A back after a person renamed it | `WarehouseSeeder::run()` | Fix: the demo places only into an empty warehouse; a test | see `report.md` |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 5c. Switch-off / delete checks not locked against a put | `StructureService::set*Active()`, `DescriptionLibrary::delete()` | real, one admin today | B-001 |
| 5d. Code-per-brand check without a lock or a constraint | `PartService::syncCodes()` | real, one admin today | B-002 |
| 9b. The low-stock list is not paginated | `PageController::lowStock()` | small while minimums are set by hand | B-003 |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 6. Two refusals on keys no field carries (`part`, `apply`) | `PartService::delete()`, `PartsImporter::run()` | Both actions are buttons, not fields: the page shows the error beside the button; the keys are written in README «The warehouse» for TR-703 | — |
| 8a. `CLAUDE.md` edited outside Pre-approved | `CLAUDE.md` | One line naming the three JSON lookups the ticket itself allows, so the next chat does not read them as a breach; told to the owner in the report | — |
| 8b. `import_dir` defaults to a path on this laptop | `config/warehouse.php` | The program runs only here (no server, no remote); `WAREHOUSE_IMPORT_DIR` is documented for the day it moves | — |
