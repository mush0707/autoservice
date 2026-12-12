# AS-026 — the demo data: loaded by the launcher, marked, and removed by the admin's header button (D-AS-53)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-026` from `main` in `/home/mush/projects/.work/as-026/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 3 — a registry, a purge service, a header button, the launcher's seed step |
| Depth | `wide` (deletes data: the reviewer reads the purge first) |
| Needs | AS-025 on `main` (landed, dce9882). Runs beside AS-024: touch none of its files (`resources/js/Pages/Site/**`, `resources/js/site/**`, `resources/css/site.css`); in `routes/web.php` add your route only inside the management's group |
| Read only | D-AS-53; `database/seeders/*`; the tables' migrations; `launcher/` (AS-025's report and `launcher/TRENNITY.md`); `program/design/behaviours.md` § 0, § 1, the header, TConfirmDialog |
| Pre-approved | a migration `demo_rows` (table_name, row_id, created_at; unique pair); the demo seeders (`OrderScenarioSeeder`, `OrdersDemoSeeder`, `ServiceDemoSeeder`) recording every row they write (through one helper, also the stock and movements their calls make); `app/Services/DemoDataService.php` (count, purge); a route `DELETE /demo-data` with the new permission `system.demo.purge` (in `config/permissions.php`, given to `admin` by the seed); the header's button in `AppLayout` (shown only with the permission and while demo rows exist — a shared prop `demoRows`) opening `TConfirmDialog` with the counts per kind; HY / EN texts; the launcher's first bring-up running `db:seed` then the three demo seeders (once, remembered in its state), the menu's text unchanged; behaviours.md amended (B-DEMO-…) |
| Not pre-approved | deleting anything not in `demo_rows`; touching the parts library, places, makes / models, services library, users, roles (→ STOP) |

## Task
1. **Mark:** every row the three demo seeders write is recorded in `demo_rows` (a test seeds them and checks that every
   new row of the affected tables is recorded — nothing missed).
2. **Purge** (`DemoDataService::purge`, one transaction, children first): delete every recorded row and the rows made
   later that hang only on demo rows (a movement / a reservation / a stock row of a demo order or sale); stock the demo
   put is taken back so the quantities equal what the real rows make (`as:check-whole` and the stock's own checks pass
   after). **Refused** when a real row depends on a demo row (e.g. a real sale to a demo client): nothing deleted, the
   refusal names the first such rows («Իրական վաճառք S-0007-ը կապված է փորձնական հաճախորդ «Տիգրան»-ի հետ»). After:
   `demo_rows` empty, the button gone, a toast with the counts.
3. **The button:** in the header, «Հեռացնել փորձնական տվյալները» (an icon + text on a desktop, the icon with its label
   on a phone), the confirm lists the counts per kind and is irreversible (the danger variant); the law's rules.
4. **The launcher:** the first bring-up seeds the admin and the demo (D-AS-53 (1)); later runs never seed the demo again,
   even after a purge.

**Tests:** the purge's feature test (counts, the refusal with a real dependent, the route's permission refusal, a second
press with nothing left), the seeders' recording test, Vitest for the button's visibility; Go test for the launcher's
seed-once state; `php artisan test`, `npm test`, `npm run build`, `go test ./...` green.

**Acceptance (the owner clicks):** fresh `migrate:fresh --seed` + the demo seeders → the header shows the button → the
confirm with counts → after it: orders, clients, work orders, sales empty; the parts library, places and the admin
still there; the button gone.

## Items
1. The registry and the seeders' recording.
2. The purge service, its route and permission.
3. The header's button and the confirm; the law.
4. The launcher's seed step.
5. **Review** — the reviewer (`wide`, the purge first).
6. **Report** — with the landing block and the click-through list.
