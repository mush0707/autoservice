# autoservice — Ավտոսերվիս

The car service's system: **one repository** (D-PX-973) holding the Laravel application, its front (Inertia + Vue 3 +
TypeScript on Tabler's CSS, inside `resources/js/`), the program's hub (`program/`) and the Windows launcher
(`launcher/`, [below](#windows-hand-over-as-025)). Local only: branch `main`, no remote, nothing pushed.

## The stack

| Part | What |
|---|---|
| Server | Laravel 13 on the PHP 8.3 platform (`composer.json` `config.platform.php` 8.3.0; the machine runs 8.5) |
| Database | PostgreSQL 17 — locally the container `tb-pg-test` of trennity-blocks (`bin/test-db`): `autoservice_dev`, `autoservice_test` |
| Pages | Inertia 3 (`inertiajs/inertia-laravel`, `@inertiajs/vue3`): a controller answers `Inertia::render('<Page>')`; no JSON API (only the warehouse's three lookups a page fetches while a person types), no separate front |
| Excel | `phpoffice/phpspreadsheet` (D-AS-15): reads the supplier's invoice (.xls / .xlsx) |
| Front | Vue 3, TypeScript, Vite 7 (`laravel-vite-plugin`), Pinia (theme, toasts), vue-i18n (HY default, EN) |
| Look | `@tabler/core` (CSS only, no Bootstrap JS), `@tabler/icons-vue`; our rules on top (`resources/css/app.css`) |
| Tests | PHPUnit feature tests on PostgreSQL; Vitest + @vue/test-utils + happy-dom |

## Run it

Needs PHP ≥ 8.3 with `pdo_pgsql`, Composer, Node 20+ and Docker.

```sh
bin/test-db start                  # the container tb-pg-test (127.0.0.1:55432) + the databases autoservice_dev, autoservice_test
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed         # the access tables, the account sos.harutyunyan@hotmail.com / password, the warehouse's
                                   # places (rows A, B; racks 01–03; cells 01–06) and the parts library's sections, kinds, cars
php artisan as:import-parts        # TR-693's parts / materials / accessories: a dry run with its report…
php artisan as:import-parts --apply   # …then the import (idempotent; the folder: WAREHOUSE_IMPORT_DIR or config/warehouse.php)
php artisan as:forget-make <make>  # a make forgotten (D-AS-28): a dry run listing what goes; --apply deletes it in one transaction
php artisan as:check-whole         # reads only: no quantity in «հատ» / «հավաքածու» holds a fraction (D-AS-16); fails if one does
npm install && npm run build       # or `npm run dev` beside the server for hot reload
php artisan serve                  # http://127.0.0.1:8000 → the login → the shell; the kit at /ui, by its address only (D-AS-2)
```

The container keeps its data in memory: after it stops, run `bin/test-db start && php artisan migrate --seed` again.

## Test it

```sh
bin/test-db start && php artisan test    # PHP feature + unit tests on autoservice_test
npm test                                 # Vitest: the kit's logic and components, the shell, the login, /ui
npm run build                            # vue-tsc + vite build, must stay clean
```

## Where things are

```
app/Http/Controllers/        Auth/LoginController (the session login), PageController (the pages)
app/Http/Middleware/         HandleInertiaRequests (shared props), RequirePermission (`permission:<key>`), EnsureActive, SetLocale
app/Access/AccessSync.php    config/permissions.php → the permissions table, all given to the role admin
app/Warehouse/               the warehouse's rules (AS-002): Structure (rows → racks → cells, KKTK's repaired), Places (the
                             descriptions' library), Library (parts, codes per brand, the search, the seed Catalogue),
                             Stock (put / set / move, totals, low stock), Price (the sale price and its history, AS-006),
                             Code (a part's main code and its history, AS-007),
                             Import (as:import-parts); Text, Quantity, Refusal; Exit (AS-021, «Ելք»: RequestService — a
                             request answered by reservations, released on a cancel; SaleService — the handover's sale and a
                             direct sale `S-0001`; ReturnService `R-0001`; WriteOffService; Views; Refusal) — the stock counts
                             the free quantity (its quantity less the open reservations) wherever it is offered
app/Http/Controllers/Warehouse/  the warehouse's pages, actions (back with `flash`) and lookups; Requests/Warehouse their forms;
                             ExitController — «Ելք» (`/warehouse/exit`), its forms in Requests/Exit
app/Orders/                  the orders' rules (AS-008): OrderService (the order's life and number), SupplierService,
                             RemainingService (O9, O10 and its «attach»), MissingService (a work order's missing ordered,
                             S6), Invoice/ (InvoiceReader — the DPL's shape by PhpSpreadsheet,
                             InvoiceMatcher, InvoiceService — preview, save, customs, received); Refusal
app/Http/Controllers/Orders/ the orders' pages and actions (back with `flash`); Requests/Orders their forms
app/Clients/                 the clients' rules (AS-020): ClientService (a client, its phones, the archive), CarService (a car,
                             its VIN, the owner change), Phone (one stored form, the search's digits), Views (shared props); Refusal
app/Service/                 the service's rules (AS-020): WorkOrderService (the work order's life and number `T-0001`, works,
                             parts requests, steps, cancel), LibraryService (the services library), Totals; WorkOrderCancelled
                             (the hook «Ելք» releases the reservations on); «Հանձնել» makes the sale (AS-021); Refusal
app/Http/Controllers/Clients/, Service/  their pages and actions (back with `flash`); Requests/Clients, Requests/Service their forms
app/Console/Commands/        as:import-parts, as:check-whole, as:forget-make
config/permissions.php       every permission key a route names
routes/web.php               every page; the login is the only route without a permission
config/warehouse.php         the import's folder (WAREHOUSE_IMPORT_DIR)
database/seeders/            DatabaseSeeder → WarehouseSeeder, PartsLibrarySeeder, OrderScenarioSeeder, ServiceLibrarySeeder
                             (idempotent); DemoSeeder → OrdersDemoSeeder, ServiceDemoSeeder — the demo data, every row
                             recorded in `demo_rows` (the launcher's first start, or by --class on a dev database; AS-026)
app/Services/DemoDataService.php  the demo's registry, its counts and its purge (D-AS-53, B-DEMO-1…8); DemoDataController
                             is the header's «Հեռացնել փորձնական տվյալները» (`DELETE /demo-data`, `system.demo.purge`)
tests/Unit/Warehouse/        the warehouse's rules; tests/Feature/Warehouse/ its routes; tests/Fixtures/import a small CSV set
tests/Unit/Orders/           the orders' rules; tests/Feature/Orders/ their routes, pages, refusals and the warehouse's no-place stock
tests/Feature/Clients/, Service/  the clients' and the service's routes, props and refusals; tests/Clients/Builds their records
tests/Feature/Exit/          «Ելք», «Հանձնել», the missing: routes, refusals; ExitRaceTest — two answers racing in two processes
resources/views/app.blade.php  the one HTML page Inertia mounts into
resources/js/app.ts          createInertiaApp: the pages, the default layout, Pinia, i18n
resources/js/Pages/          the Inertia pages (Auth/Login, Home, UiKit, Warehouse/*, Orders/{Index,Form,Show,Invoice}, Clients/{Index,Show},
                             Cars/Show, Service/{Index,New,Show} — AS-022; Warehouse/Exit — «Ելք», AS-023)
resources/js/clients/        the clients' and the service's pieces (AS-022): ClientPanel, CarFields, CarModal, OwnerModal,
                             WorkOrdersTable, useClientOptions, logic.ts; resources/js/service/ — WorksCard, PartsCard,
                             PriceInput, CancelModal, LibraryModal, StatusBadge, HandOverModal (S5), MissingModal (S6, AS-023)
resources/js/exit/           «Ելք»'s windows and logic (AS-023): AnswerModal (W2), SaleModal (W3), SaleViewModal (the sale and
                             W4), WriteOffModal (W5); logic.ts, reload.ts (an optional prop read on a partial reload), types.ts
resources/js/Layouts/        the shell: AppLayout (Tabler's vertical sidebar), PageHeader, AccountMenu, nav.ts
                             — on one edge line, the page gutter (program/design/behaviours.md § 18, B-LAYOUT)
resources/js/ui/             the UI kit (thin components over Tabler's markup, listed in ui/index.ts; their logic in ui/logic/);
                             it carries the behaviours law: v-press, the overlay stack, TFilterBar + useListQuery, the guard
resources/js/orders/          the orders' windows and logic (AS-009): ImportModal, Activate / Cancel, Remaining(All)Modal,
                             SuppliersModal, StatusBadge, RemainingButton; logic.ts (status → actions, steps, money, sums)
resources/js/i18n/           HY and EN; the public site's HY (site-hy.ts, also hy.site) and RU (site-ru.ts, ru.ts)
resources/js/site.ts         the public site's own bundle (AS-024): its Inertia app, i18n, the persistent SiteLayout
resources/js/site/           the public site (AS-024): api/ (the axios client layer; api/mock/ — the mock server, fixtures,
                             requests' rules, the chat's script), chat/ (the assistant's chat), components/ (SiteLayout,
                             Emblem + MMark, SearchCard, CarCard, PartCard, RequestForm, PartOrder, SiteModal, LoadView);
                             the pages in resources/js/Pages/Site/; its view resources/views/site.blade.php
resources/css/app.css        our rules over Tabler (PX-20, -22, -23, -24, G-UX-01, -09, -16, -19, -26); the spacing scale
                             --space-1…8 and --page-gutter (§ 0, B-LAYOUT-9: no other padding, margin or gap)
resources/css/site.css       the public site's look (the dealer's colours, its own tokens --site-*, B-SITE-7, -8); its
                             pictures in public/site/
resources/css/motion.css     the motion tokens and every transition class (program/design/behaviours.md § 0)
program/                     the program's hub: tasks, backlog, review, versions, design/behaviours.md (program/README.md)
```

## Access

Login by e-mail + password only (D-PX-967) on Laravel's session (the `web` guard). Tables `users`, `roles`,
`permissions`, `role_permission`, `user_role` (`trennity/analysis/autoservice-warehouse/db.md` § 1, without
`personal_access_tokens`: no tokens, D-PX-973). One role, `admin`, holds every permission of `config/permissions.php`.
The seeded account **sos.harutyunyan@hotmail.com / `password`** — change it before a real server.

Carried over from `/home/mush/projects/trennity-blocks` (TR-694's access at `c666dd4`, TR-699's kit and shell at
`1fce88c`) by TR-700; trennity-blocks itself is untouched.

## The warehouse (AS-002)

The server of the warehouse page (scenarios `trennity/analysis/autoservice-warehouse/scenarios.md` A1–D5, the tables of
`db.md` §§ 2–4 without the documents, D-PX-968). Its screens are AS-003's (below).

| Inertia page | Route | Props |
|---|---|---|
| `Warehouse/Parts` | `GET /warehouse?q=&section=&kind=&model=&archived=&code=none` | `filters`, `parts` (25 a page: names, codes, models, `total`, `low`, `old_code` when found by an old main code), `noCodeCount`, `sections` → `kinds`, `makes` → `models`, `units`, `codeTypes`, `lowStockCount`; when asked (a partial reload): `tree`, `priceHistory` (the part named by the `X-Price-Part` header), `codeHistory` (`X-Code-Part`) |
| `Warehouse/Places` | `GET /warehouse/places?cell=&description=` | `warehouse`, `tree` (rows → racks → cells with `parts`, a cell with `quantity`), `descriptions` (with `parts`), `openCell`, `openDescription`, `lowStockCount`, `sections` (for whom keeps the library: a new part in a cell's entry) |
| `Warehouse/LowStock` | `GET /warehouse/low-stock` | `parts` (below their minimum, the furthest first: `total`, `min_stock`, `short`), `lowStockCount` |
| `Warehouse/Part` | `GET /warehouse/parts/{part}` | `part` (its fields, `codes` besides the OEM one, `model_ids`, `total`), `places` (each with its quantity), the library's lists; when asked: `tree`, `priceHistory`, `codeHistory` |

An action (`POST` / `PUT` / `DELETE` under `/warehouse/…`, `php artisan route:list --path=warehouse`) answers back to
the page with the shared prop `flash` (`type`, `message`, and what it made: `id`, the cells `created` / `skipped`, the
import's `report`); a refusal lands on its field as a validation error, in HY or EN — two land on a key no field
carries, so the page shows them beside the button: `part` (a part that still lies somewhere is not deleted) and `apply`
(the import's checked files are gone: check again). The JSON lookups:
`/warehouse/lookup/descriptions?q=` (10, prefix first, the most used first), `/warehouse/lookup/parts?q=` (20, by name or
any code — an old main code too, said by `old_code` —, with the sale price and where each lies), `/warehouse/lookup/cells?q=` (20 usable cells, «a0312» finds A-03-12).

The rules: a row, a rack or a cell is switched off, never deleted, and not while stock lies there (the reason counts the
cells and positions); a code change that would relabel stock is refused; a code is unique among the parts of one brand
(the refusal names the holder); a part is archived, and deleted only while it lies nowhere and no order or invoice names
it (the refusal names them — B-PARTS-12); quantities are thousandths in integers (`App\Warehouse\Quantity`), never below
zero, every change in one transaction; **a part in «հատ» or «հավաքածու» (`Part::WHOLE_UNITS`) takes whole numbers only**
— the entry, the change, the move, the minimum, an order's line, the remaining's new quantity, the damaged, each refused
on its field by `Quantity::refuseFraction` (D-AS-16, B-STOCK-25); «լ», «կգ», «մ» keep three decimals; a part becomes a
whole unit only while none of its quantities holds a fraction (B-PARTFORM-8); a description is the same place whatever
its case or spaces.

### The entry and the sale price (AS-006, D-AS-3)

`program/analysis/warehouse/entry-and-price.md` (E1, E2, C3 / C4 changed). **The entry** is `POST /warehouse/stock`
(`warehouse.stock.receive`): the part (`part_id`) or a new one by its name, kind and code (`new_part.{name_hy, kind_id,
oem_code}` — needs `warehouse.parts.manage`, made with unit «հատ» and its main code — AS-007), the quantity added to the place, the place, and the
sale price (`sale_price`, whole drams; required for a new part or one at 0; a different number needs
`warehouse.prices.manage`) — the three writes in one transaction. **The price window** is `PUT /warehouse/parts/{part}/price`
(`warehouse.prices.manage`). Every change of a price writes one `part_price_changes` row (who, when, old → new, `null` old
for the first price) with the part's row locked (`App\Warehouse\Price\PriceService`); the same price writes nothing; the
history reads in Asia/Yerevan time. The library's part form no longer carries the price; the import sets none.

### A part's code (AS-007, D-AS-10, D-AS-11)

`program/analysis/warehouse/codes.md` (K1, C3 / C4 / E1 changed). A new part needs its main code (`parts.oem_code`, the
maker's): the library's form (`oem_code`), the entry (`new_part.oem_code`) and the import (a new row without `oem_code`
is a row error) refuse it without one. **The code window** is `PUT /warehouse/parts/{part}/code` (`warehouse.parts.manage`):
the code and its `oem` row in `part_codes` change together with one `part_code_changes` row (who, when, old → new, `null`
old for the first code, `old_code_norm` for the search), the part's row locked (`App\Warehouse\Code\CodeService`); the
same code (ignoring case, spaces and dashes) writes nothing; the old main code leaves `part_codes`, so another part of the
brand may take it (C4 holds against current codes), and the search still finds the part by it. The form's edit, the
entry and the import never change a main code. The first import's parts without one stay (`oem_code` null, Q1 (a)): the
list's `?code=none` lists them, and the entry refuses them on `part_id` until they get a code.

### The screens (AS-003)

Built on the approved design «Car service: Login and Warehouse» (D-PX-975) from the kit (`resources/js/ui/`) under the
behaviours law; the pages are `resources/js/Pages/Warehouse/{Parts,Places,LowStock,Part}.vue`, their pieces
`resources/js/warehouse/` (the part form, the makes and the import windows, the place picker, the stock windows — the
entry `EntryModal` and the price window `PriceModal` since AS-006, the code window `CodeModal` since AS-007 — the section
card; `logic.ts`, `entry.ts` and `codes.ts` are the page logic Vitest reads). What a screen keeps where: the list's search, section, kind,
model, archive and page in the URL (`useListQuery`); the opened cell or description in the URL (`?cell=`,
`?description=` — the server sends it); `?put=1` on a part opens its entry window, `?code=1` its code window; the part page's `tree` comes only when
the picker asks for it («Ծառից», a partial reload). The import window takes the person's files (AS-017): the dry run
is `POST /warehouse/import` with `apply` false and one to three files `parts` / `materials` / `accessories` (each refused
on its field), kept in the private disk under `imports/<user>/<token>/` — the report carries the `token`; the apply is
the same route with `apply` true and the `token` alone (the files are deleted after); `DELETE /warehouse/import/{token}`
drops them when the window is left; `GET /warehouse/import/sample/{parts|materials|accessories}` is the kind's sample
(`App\Warehouse\Import\Samples`, from the importer's columns). The server's folder (`config/warehouse.php`) is
`php artisan as:import-parts`'s only. A server must take 5 MB a file and three at once: PHP's `upload_max_filesize ≥ 5M`,
`post_max_size ≥ 16M` (the defaults are 2M / 8M).

## The orders (AS-008, AS-009)

Պատվերներ (`program/analysis/orders/scenarios.md` O1–O12, the tables of `program/analysis/orders/db.md` §§ 1–4, approved
D-AS-12, -13): the server (AS-008) and the screens to the approved design D-AS-14 (AS-009 — the law's B-ORDER, B-INVOICE,
B-REMAIN, B-FILE, B-STOCK-24 in `program/design/behaviours.md` § 15). Sample data on the dev database: `php artisan db:seed
--class=OrdersDemoSeeder` (suppliers, orders in every status, three invoices, and the active order the owner's DPL sample
`program/analysis/orders/data/dpl-sample.xls` names — enter it from «Մուտքագրել ինվոյս»).

| Inertia page | Route | Props |
|---|---|---|
| `Orders/Index` | `GET /orders?q=&status=&supplier=&scenario=` | `filters`, `orders` (25 a page, newest first: number, scenario, supplier, status, `supplier_order_no`, `invoice`, `lines_count`, `remaining_count`, date), `statuses`, `scenarios`, `suppliers` (all, for the filter and the window), `remainingCount`, `counts` (each filter's numbers — per status, supplier, scenario — under the search and the other filters) |
| `Orders/Form` | `GET /orders/new`, `GET /orders/{order}/edit` (`orders.manage`; a status past `waiting` goes back to the order) | `order` (null for a new one; the header and `lines` with the part and its models), `suppliers` (the active ones and the order's own), `scenarios` |
| `Orders/Index` + `remaining` | `GET /orders/remaining?supplier=` | the same, and `remaining` (`supplier`, `lines`: order, part, ordered, confirmed, remaining) — the general «Մնացած» (O10) |
| `Orders/Show` | `GET /orders/{order}` | `order` (the header, `lines` with confirmed / remaining / `carried_to` / the invoice's `price` / `damaged` and the part's models, `history` who · when · from → to, `files`), `remaining` (O9) |
| `Orders/Invoice` | `GET /orders/invoices/{invoice}` | `invoice` (number, supplier, currency, status, `history` (one who · when per step), `size`, `orders`, every row — `is_ignored` with its `reason`, `damaged` —, `totals` of the rows that count) |

The screens open their windows over the list without changing the URL (B-BASE-13): O9 and O10 read `/orders/remaining` by a
partial reload (`only: ['remaining']`, `preserveUrl`); a direct visit to `/orders/remaining` opens O10 at once. The order's
part search is the warehouse's `GET /warehouse/lookup/parts` (it now sends each part's `models`).

The actions answer back with `flash` (a new order and a saved invoice open their own page). **The invoice** (O7): `POST
/orders/invoices/preview` with `file` answers the page back with `flash.type` `preview` and `flash.preview` (the number
prefilled from the file's name, the supplier, the currency, `orders` → their rows and lines ordered vs in the file,
`ignored`, `totals`) — nothing written; `POST /orders/invoices` sends the same file again with `number` and saves it under
the locks (the file in `storage/app/private/invoices/`). The reader (`App\Orders\Invoice\InvoiceReader`) finds the header
row by its names (`SUPPLIED PARTS NO`, `DESCRIPTION`, `QTY`, `… UNIT PRICE (XXX)`, `… AMOUNT (XXX)`, `ORDER NO`; `CASE NO`,
`PACKAGE NO`, `REMARK` when there), case and spaces ignored, the sheet `PL` skipped, the totals row skipped; money in the
currency's minor units (a price with more decimals than the currency has is refused, never rounded). A row's order is
the `active` order whose supplier number equals its `ORDER NO` (letters and digits, any case); its line is found by a
current code of the line's part, then by an old main code; a row that does not fit — or whose quantity has a fraction
while its part is in «հատ» / «հավաքածու» (B-INVOICE-11) — is kept, ignored with its reason and counted nowhere.
`PUT /orders/invoices/{invoice}/customs` and `/received` (`damaged[<row id>]`) step the invoice and all its orders;
«received» puts each row's good quantity into the warehouse with **no place** and the damaged into `damaged_items`, in one
transaction.

The rules: our number `P-0001` comes from the sequence `orders_number_seq` in the order's transaction (never reused, a
refused create leaves a gap); the statuses move only `draft → waiting → active → pickup → at_customs → received`, the
cancel (with its reason) only from `draft`, `waiting`, `active`; every step writes `order_status_changes`; an order is
edited only in `draft` / `waiting`; the supplier's number is unique per supplier (the refusal names the other order); a
part without a code is not ordered; «Մնացած» are the lines of the orders in an invoice whose `is_filled` is false — a new
order from them (one supplier) fills them with `carried_to_line_id`, and a removed or cancelled new line gives them back.
**The warehouse** (O12): `stock` may hold one row per part with no place; `GET /warehouse?place=none` is «Չդասավորված»
(`unplacedCount`, each row's `unplaced` — the row the move window places), and the move (D3) takes it as its source.

## Clients and service (AS-020)

The server of `program/analysis/clients-service/scenarios.md` C1–C6, S1–S4, S7–S9 on `db.md` §§ 1–3 (D-AS-30); the
screens to the approved design D-AS-41 (AS-022 — S5's and S6's windows are AS-023's). «Հանձնել» (the sale), the warehouse's
answer to a part request and the missing parts' order are AS-021's. The rules: `program/design/behaviours.md` B-CLIENT,
B-CAR, B-SERVICE, B-WORK (the screens: B-CLIENT-11…13, B-CAR-9…11, B-SERVICE-5, B-WORK-17…22).

| Inertia page | Route | Props |
|---|---|---|
| `Clients/Index` | `GET /clients?q=&kind=&car=with\|without&archived=1` | `filters`, `clients` (25 a page: main phone, plates, `last_visit`, `open_count`), `makes` → `models`, `counts` (kind, car, archived — under the search and the other filters) |
| `Clients/Show` | `GET /clients/{client}?tab=wos\|buys` | `client` (phones `phone` / `display`, `open_count`, `since`), `cars` (with `last_visit`), `workOrders` (with `total`, `works`), `purchases`, `makes`; when asked (`?client_q=`): `clientOptions` |
| `Cars/Show` | `GET /cars/{car}` | `car` (with `owner`), `owners` (the history), `workOrders` (mileage, total, `works`, the client who brought it), `makes`; when asked (`?client_q=`, a partial reload): `clientOptions` |
| `Service/Index` | `GET /service?q=&status=&parts=waiting\|missing` | `filters`, `workOrders` (25 a page, open first: client, car, `total`, `waiting`, `missing`), `statuses`, `library` (groups → services with `used`, the archived marked), `counts` (status, parts — under the search and the other filter) |
| `Service/New` | `GET /service/new?client=&car=` (`service.manage`) | `client` (with its cars; never an archived one), `carId`, `makes`; when asked (`?client_q=`): `clientOptions` |
| `Service/Show` | `GET /service/{workOrder}` | `workOrder` (client, car, mileage, complaint, `history`, `works`, `parts` with `issued` / `missing` / `amount`, `totals`, `is_open`, `sale`), `library` (every work with `used`, the archived marked — S3's picker offers the active) |

The actions (`php artisan route:list --path=clients`, `--path=cars`, `--path=service`, `--path=services`) answer back with
`flash` (`type`, `message`, `id`; a new client also `car_id`); a value another record holds (a phone, a ՀՎՀՀ, a VIN) is
refused on its field and `flash` carries `{type: 'refused', field, message, link: {kind, id, label}}` (B-CLIENT-5).


## Windows hand-over (AS-025)

The car service reaches a client as **one zip** (D-AS-47, -49): the project, `autoservice.exe` and `ԿԱՐԴԱ.txt`. The
`.exe` (Go, `launcher/`) installs WSL 2 and Docker Desktop when missing (with the person's consent), brings the app and
PostgreSQL 17 up in containers, opens `http://localhost:8000`, carries «Թարմացնել» (a pull of GitHub's `main` with a
read-only deploy key) and tells trennity the install's version and state. Its rules: `program/design/behaviours.md`
§ 19 (B-LAUNCH); trennity's side: [launcher/TRENNITY.md](launcher/TRENNITY.md).

| Path | What |
|---|---|
| `docker-compose.yml` | `db` (postgres:17, volume `pgdata`) and `app` (volume `storage`, `127.0.0.1:8000`); the image tagged per version (`APP_TAG`); the env file from `AUTOSERVICE_ENV` (the launcher's), else `.env` |
| `docker/app/` | the image: Node builds the front, PHP 8.3 runs `php artisan serve` (4 workers); `php.ini` (5 MB uploads); `entrypoint.sh` (the caches, the server — or a one-off command) |
| `launcher/` | the Go module: `cmd/autoservice` (the console and its menu), `internal/` — `envfile`, `version`, `update` (the steps and the rollback decision), `source` (go-git, GitHub's host keys), `compose`, `trennity`, `state`, `winsys` (Windows, WSL, Docker Desktop's download and signature, UAC), `secret` (the key, embedded at packaging) |
| `bin/package-zip.sh` | builds the `.exe` (`GOOS=windows GOARCH=amd64`) with the key and makes `dist/autoservice-<git describe>.zip`; checks its listing |

```sh
cd launcher && ~/.local/go/bin/go test ./...                       # the launcher's tests (Go from go.dev under ~/.local/go)
docker compose config -q                                           # the compose file (never `build` on this laptop)
bin/package-zip.sh ~/keys/autoservice_deploy https://trennity…     # the zip: HEAD (pushed to GitHub's main first)
```

**The deploy key.** The owner makes it once: `ssh-keygen -t ed25519 -N '' -f ~/keys/autoservice_deploy` (outside this
repository), and adds the `.pub` on GitHub → the repository → Settings → Deploy keys, **«Allow write access» off**. The
script refuses a key inside the repository or with a passphrase; anyone holding the `.exe` can read the repository with
it — a new key (and a new zip) revokes the old one.

**On the client's computer** beside the `.exe`: `app/` (a checkout of `main` after the first update — a file put there
by hand is removed by the next one), `autoservice.env` (the `APP_KEY` and the database password, written on the first
run, kept), `launcher.json` (`trennity_url` — https only —, the install's `token`, an optional `repository` for a test install), `launcher-state.json`, `version.txt`, `launcher.log`.
The seeded account is the one above, its password `password`: the app has no page to change it yet (BACKLOG B-034) —
change it before the zip reaches a client.
The first start also loads the demo data once (`DemoSeeder`, B-DEMO-8; `launcher-state.json`'s `demo`); the admin removes it
with the header's «Հեռացնել փորձնական տվյալները», and no later start brings it back.
