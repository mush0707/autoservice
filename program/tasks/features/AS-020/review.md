# AS-020 — review

## Review 2026-12-12 (reviewer subagent, opus)

Base `d9c6b44`, the code at `3dc68b7`; the fixes at `597cf8c`. 13 findings: 11 fixed, 1 deferred, 1 kept as is.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. A person's ՀՎՀՀ left from the company mode refused on a field the person's form does not draw | `Requests/Clients/ClientRequest::rules` | Fix — `exclude_unless:kind,company` (B-CLIENT-3: dropped, not refused); test with «12» | `597cf8c` |
| 2. A work's / a part line's edit sent the old price back (AS-006) | `WorkRequest`, `PartLineRequest`, `WorkOrderService::updateWork` / `updatePart` | Fix — every edit key `sometimes`, only the sent keys written; tests: a quantity alone keeps a price changed meanwhile, a price alone keeps the name | `597cf8c` |
| 3. A car's edit without a mileage set it to 0 | `CarService::update` | Fix — kept when not sent (B-CAR-4); test | `597cf8c` |
| 4. The owner change and a work order's create locked client and car in opposite orders (a deadlock is a 500) | `CarService::changeOwner` | Fix — the client first, then the car, as `create` | `597cf8c` |
| 5. «Հանձնված» refused by the Form Request's generic words, not B-WORK-9's | `StepRequest` | Fix — taken by the request, refused by the service naming both statuses; test pins the words | `597cf8c` |
| 6. «091» found no phone (the leading 0 stripped before counting) | `Phone::searchDigits` | Fix — three typed digits are a phone search; B-CLIENT-4 worded; unit and route tests | `597cf8c` |
| 7. The unit change's refusal and B-PARTS-12 did not name the work orders | `lang/*/app.php` `warehouse.unit_fraction`; `behaviours.md` B-PARTS-12 | Fix — both name them (B-ARCH-6 amendment) | `597cf8c` |
| 8. The library seeder matched by `name_en`: an owner's rename duplicated on the next `db:seed` | `ServiceLibrarySeeder::run` | Fix — seeds an empty library only (B-SERVICE-1); test renames then seeds | `597cf8c` |
| 9. A group's unique name checked without a lock | `LibraryService::saveGroup` | Fix — a transaction with an advisory lock | `597cf8c` |
| 11. Missing 403 / guest / scoped-binding tests | `tests/Feature/{Clients,Service}` | Fix — every write route's 403 and guest redirect, PUT / DELETE of another order's work or part → 404. The unique-violation race (B-CLIENT-6) stays covered by the code path only: forcing the race between the check and the write needs a hook in the service | `597cf8c` |
| 13. The demo seeder outside one transaction; a part with an empty code would stop it halfway | `ServiceDemoSeeder::run` | Fix — one transaction, empty codes left out | `597cf8c` |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 10. `work_order_parts.order_line_id` `nullOnDelete` could drop a work order's «Պատվիրված» link | migration `create_clients_and_service_tables` | Deferred — AS-021 fills the column and decides restrict or give-back | B-027 — AS-021 |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 12. Files outside Pre-approved: `ForgetMake`, `PartService::namedIn`, `Part::QUANTITY_COLUMNS`, `User::permissionKeys` | as named | Kept — the first three keep the new foreign keys from a 500 and the whole-units rule true (decisions 12, B-CAR-8); the last makes the keys' order independent of the collation (decision 13). Named in the report | — |

New class of finding → `program/review/README.md` § Check: «Learnt in AS-020's review» (a seeder matching by a renamable
name, opposite lock orders, a demo outside one transaction, a uniqueness without lock or index, a collation-decided order).
