# AS-002 — the warehouse's backend: places, the parts library, stock, the import (D-PX-961 … D-PX-968, D-PX-973, D-PX-974)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-002` from `main` in `/home/mush/projects/.work/as-002/wt`. Never push. Never `git stash`. |
| Model / effort | opus / medium (trennity TR-702's build chat, Claude Opus 5.5) |
| Complexity | 4 — the warehouse's server whole: tables, rules, routes, the import |
| Depth | `wide` — shared ground: `config/permissions.php`, `HandleInertiaRequests` (the flash prop), `routes/web.php`, the seeders |
| Needs | AS-000 = TR-700 (`365756e`): the repository, the access, the kit |
| Read only | `trennity/analysis/autoservice-warehouse/db.md` (exactly it), `scenarios.md` (0, A1–D5); `trennity/tasks/TR-695…697` with their «Grown (D-PX-967)»; `trennity/analysis/autoservice-parts/README.md`; KKTK (`/home/mush/projects/github-read/kktk-api`, read-only): `app/Models/Storage*.php`, `StorageDepthController`, `StorageCellController`, `app/Services/Storage/StorageDepth{Service,Repository}.php`, their migrations and `Data/Depth/*` |
| Pre-approved | the tables of db.md §§ 2–4 and their migrations, models, seeders; services under `app/Warehouse/`; controllers, Form Requests and routes under `/warehouse/…`; permission keys `warehouse.*`; the command `as:import-parts`; `lang/{hy,en}/app.php` keys `warehouse.*`; the shared prop `flash` |
| Not pre-approved | `stock_documents`, `stock_document_lines`, `stock_movements` (out, D-PX-968); the «նյութ» flag; cell sizes; a page (`.vue`) — TR-703 draws them |

## Request

The trennity ticket TR-702 (`trennity/tasks/TR-702-autoservice-warehouse-backend/task.md`), from D-PX-974: «After TR-700: the
warehouse's implementation starts …» — this is its backend part; the screens are TR-703. The database is the one the owner
approved (D-PX-967, D-PX-968: «stock_documents, stock_document_lines, stock_movements - սրանք եվ դրանց կպնող լոգիկան պետք չէ,
մնացածը ընդունում եմ»).

## Task

1. Migrations, models, seeders: the structure (warehouses, rows, racks, cells, place_descriptions), the library (sections — the
   12 with «Շարժիչ և ռեդուկտոր», kinds, makes, models from abcmotors' list, parts, part_codes, part_vehicle_model), `stock`.
2. KKTK's warehouse construction read first and lifted as a repair where it fits (tests first), its department level dropped.
3. The rules of the scenarios as services with tests: deactivate refused while stock lies there (the reason and the count);
   the bulk cell generator with skipped codes named; the description library (normalised text, used count, autocomplete
   most-used first); any-code search without spaces / dashes; a code unique per brand (refusal names the holder); archive vs
   delete; stock put / set / move never below zero, in one transaction; the total and the low-stock list.
4. The import `php artisan as:import-parts` of TR-693's `{parts,materials,accessories}.csv` (419 / 103 / 177 rows): dry-run
   report, then apply; idempotent; materials into «Հեղուկներ և նյութեր», accessories into «Աքսեսուարներ»; the models matched
   to the seeded ones (unmatched listed).
5. Routes behind their permissions; feature tests per route, unit tests per rule; `php artisan test` green.

Out: documents, lines, movements, write-off, history, reports (D-PX-968); the «նյութ» flag; cell sizes; the pages (TR-703).

## Project

Scenarios 0, A1–A8, B1–B3, C1–C7, D1–D5. Tables: db.md §§ 2, 3, 4. The controllers answer Inertia pages (the props TR-703
draws) and three JSON lookups the pages fetch: the places' autocomplete, the part search, the cell search.

## Items

1. The ticket into the hub (this file).
2. KKTK read; the structure's tests (its behaviour, repaired), then the code.
3. The library, the stock, their rules and tests.
4. The import command and its tests.
5. Routes, controllers, Form Requests, feature tests.
6. **Docs** — README's «Where things are», «As built» in the trennity ticket.
7. **Review** — one reviewer subagent; `review.md`.
8. **Report** — `report.md`, `ledger.json`.

## Done when

- `php artisan test` green; every route behind `auth` + `active` + one listed permission; `as:import-parts` applies TR-693's
  three files and a second run changes nothing.
