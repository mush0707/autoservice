# AS-020 — Clients / Service server: clients, cars, the services library, work orders (D-AS-41)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-020` from `main` **after AS-014 has landed** in `/home/mush/projects/.work/as-020/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 4 — two new sections' server, phones and VINs unique, numbering, the work order's steps |
| Depth | `wide` — migrations, `config/permissions.php`, `routes/web.php`: `php artisan test` and `npm test` whole, `npm run build`, the reviewer |
| Needs | AS-014 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; **`program/analysis/clients-service/db.md` and `scenarios.md` (answered — the source of truth)**; `program/analysis/clients-service/README.md`; `program/decisions.md` D-AS-20, -23…25, -30, -32, -36, -37, -39, -41; `program/design/behaviours.md` § 0, § 1, § 15–18; `app/Warehouse/`, `app/Orders/` (the services' style: one transaction, `Refusal::on`, locks, the `P-0001` numbering); `program/review/README.md` |
| Pre-approved | migrations and models of `db.md` §§ 1–3 (`clients`, `client_phones`, `cars`, `car_owner_changes`, `service_groups`, `services`, `work_orders`, `work_order_status_changes`, `work_order_works`, `work_order_parts` — `order_line_id` nullable, filled by AS-021); `app/Clients/`, `app/Service/`; their controllers and Form Requests; the routes of C1–C6, S1–S4, S7–S9 with `clients.view`, `clients.manage`, `service.view`, `service.manage`, `services.manage` in `config/permissions.php`; the sections leaving `PageController::section` with **interim Inertia pages** (`Clients/Index`, `Clients/Show`, `Cars/Show`, `Service/Index`, `Service/Show`) that dump their props in a `<pre>` — AS-022 draws them; a seeder of service groups / services and, for the dev database only, a demo seeder (the design's sample clients, cars, work orders in every status); `lang/{hy,en}/app.php`; **`program/design/behaviours.md` — new blocks B-CLIENT, B-CAR, B-SERVICE, B-WORK (what is allowed, refused, counted, kept — D-AS-17)**; tests; `README.md` |
| Not pre-approved | any table or column outside `db.md`; the warehouse's «Ելք», reservations, sales (AS-021); real screens (AS-022) (→ STOP) |

## Request
The owner, 2026-12-12: Clients and Service together (D-AS-20), the answers D-AS-23…25, -30, -36, -37, the design approved
(D-AS-41). Verbatim in `program/decisions.md`.

## Task
The server of scenarios C1–C6, S1–S4, S7–S9 (S5's sale and S6's ordering come with AS-021), answering Inertia props:

- **Clients** (C1–C3): the list (search name / phone / plate / VIN, filters person / company, with / without a car,
  archived; the last visit, the open work orders' count), create / edit with phones (one required; **a phone another
  client holds refused** with that client's name and link — D-AS-30; stored normalised, `+374…`), a company's ՀՎՀՀ
  (8 digits, unique), archive / restore (refused while a work order is open).
- **Cars** (C4–C6): create / edit (make → model, year ≤ this year, plate, VIN 17 characters unique when given, mileage),
  the owner change with `car_owner_changes`, the car's page props (owners, work orders with mileage).
- **The services library** (S9): groups and services, price in whole drams, archive.
- **Work orders** (S1–S4, S7, S8): the list (filters status, the parts' state; search number / client / phone / plate /
  VIN; open first); create (`T-0001`, concurrency-safe, never reused; the mileage ≥ the car's last, refused naming it;
  the car's mileage raised); works (from the library, the name and price copied; or typed); parts as **requests**
  (`requested`, the price prefilled from the part's sale price, editable; whole for «հատ» / «հավաքածու»; a part without a
  code refused); the steps `accepted → in_work → ready` with `work_order_status_changes`; cancel before
  `handed_over` with a reason (the reservations' release is AS-021's — leave a hook); nothing edited after
  `handed_over` / `cancelled`; the total.
- **The law (D-AS-17):** B-CLIENT, B-CAR, B-SERVICE, B-WORK in `behaviours.md` (§ 15), each rule with its source.

**Acceptance (the owner, after AS-022):** for this ticket the report shows it by tests and the interim pages' props.

## Items
1. Migrations, models, services, controllers, requests, routes, permissions, seeders.
2. The law's blocks.
3. Feature tests per route and its refusals (the phone, the VIN, the mileage, the steps, the edits after closing).
4. `php artisan test`, `npm test`, `npm run build` green.
5. **Review** — the reviewer (`wide`).
6. **Report** — with the landing block (migrate, seed, the demo seeder on dev) and what AS-021 / AS-022 take over.
