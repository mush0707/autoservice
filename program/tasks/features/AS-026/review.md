# AS-026 — review

## Review 2026-12-12 (independent reviewer subagent, opus)

Base `448ab46`, reviewed at `67515f2`; the instructions `program/review/README.md`, the purge first. No blocker; 6
findings, every one checked against the code before its verdict. The reviewer confirmed: every foreign key between the 22
purged tables is in `DemoDataService::LINKS`, the delete order holds every key, no real row is ever nulled or deleted, the
kept tables are never touched, the stock arithmetic follows `InvoiceService::receive` / `ReturnService` / `WriteOffService`.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. `record()` takes every row above the mark as demo — a real row committed during the run (the launcher's retry runs beside a working app) would be recorded and later purged | `DemoDataService::record`; `main.go` `loadDemo` | Fix: the demo's tables locked `SHARE ROW EXCLUSIVE` for the run (other writers wait); B-DEMO-1 says so | 1a384be |
| 2. The success answered `back()` — pressed on a demo record's own page it lands on a 404, no toast, the confirm stays | `DemoDataController::destroy` | Fix: the success opens the management's home (`/admin` since AS-024); the test presses it on a demo order's page; B-DEMO-7 | 1a384be, 8d7d1d9 |
| 3. The stock refusal ended with the real-row advice («change or leave that link») | `DemoDataService::refuseLostStock`; `app.demo.stock_hint` | Fix: its own words — put the missing quantity back or free its hold, HY / EN; B-DEMO-5 | 1a384be |
| 4. The stock's branches untested (sale, return written off, shelf / damaged write-offs, the put-back, a demo hold); `KEPT` misspelt three tables | `tests/Feature/DemoDataTest.php` | Fix: a test of every branch with the exact stock after and `as:check-whole`; a demo hold of all 3 unplaced in the purge test; the names corrected | 1a384be |
| 5. The demo rows locked children first, the services lock parents first — a deadlock while a demo work order is edited | `DemoDataService::demoSet` | Fix: the lock pass runs parents first (the delete stays children first) | 1a384be |
| 6. «Already there» read from a name the owner may rename — the launcher's retry could load the orders' demo twice | `OrdersDemoSeeder::run`, `ServiceDemoSeeder::run` | Fix: the registry first (`demo_rows` holds a supplier / a client), the name only for a database loaded before it; B-DEMO-1 | 1a384be |

The new classes of finding (a registry by id-above-a-mark, a removal answered by `back()`, a refusal's borrowed advice)
are one line in `program/review/README.md` § Check (1a384be).
