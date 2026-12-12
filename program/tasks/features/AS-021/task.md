# AS-021 — the warehouse's «Ելք» server: requests answered, reservations, sales, returns, write-offs, the missing ordered (D-AS-41)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-021` from `main` **after AS-020 has landed** in `/home/mush/projects/.work/as-021/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 5 — the stock goes down and comes back, reservations against free quantity, money, one transaction over several tables, the orders touched |
| Depth | `wide` — migrations, the warehouse's stock, the orders: `php artisan test` and `npm test` whole, `npm run build`, the reviewer |
| Needs | AS-020 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; **`program/analysis/clients-service/db.md` and `scenarios.md` (answered — the source of truth)**; `program/analysis/clients-service/README.md`; `program/decisions.md` D-AS-20, -23…25, -30, -32, -36, -37, -39, -41; `program/design/behaviours.md` § 0, § 1, § 15–18; `app/Warehouse/`, `app/Orders/` (the services' style: one transaction, `Refusal::on`, locks, the `P-0001` numbering); `program/review/README.md`; `program/analysis/orders/db.md`, `scenarios.md` O2, O10 |
| Pre-approved | migrations and models of `db.md` § 4 (`stock_reservations`, `sales`, `sale_lines`, `sale_returns`, `sale_return_lines`, `write_offs`); `app/Warehouse/Exit/` (or the like); `StockService` / `StockQueries` (the free quantity = quantity − open reservations, everywhere stock is offered or moved); the work order's handover and cancel (AS-020's hooks); the orders' draft creation and «attach» (`app/Orders/`); the routes of W1–W5, S5, S6 with `warehouse.exit` in `config/permissions.php`; the shared prop of the unanswered requests' count (for the nav badge, only for `warehouse.exit`); **an interim Inertia page** `Warehouse/Exit` dumping its props; `lang/{hy,en}/app.php`; **`behaviours.md` — B-EXIT, B-SALE, B-RETURN, B-WRITEOFF, and B-STOCK / B-ORDER amended (the free quantity, the attach)**; tests |
| Not pre-approved | any table or column outside `db.md`; a payment; real screens (AS-023) (→ STOP) |

## Request
As AS-020; the warehouse's two exits and the request accepted in the warehouse (D-AS-24 (4)), partial acceptance and the
missing ordered or attached (D-AS-25 (6)), a direct sale with a client (D-AS-25 (7), D-AS-30), write-off reasons
(D-AS-25 (8)), the return (D-AS-32), handing over with an unanswered request (D-AS-37 Q1), the nav count (D-AS-37 Q4).

## Task
- **Answer a request** (W2): the places with their **free** quantity; reserve from one or more (`stock_reservations`),
  in full or in part, or «Չկա» (0); `issued_quantity` set, `status` answered; refused above a place's free quantity;
  rows locked. Every place that offers stock (moves, the entry, write-offs, sales) counts the free quantity, not the raw.
- **Hand over** (S5): one transaction — the reservations become a `sale` (`S-0001`, the work order's client) with
  `sale_lines` at the order's prices, the stock down, the reservations closed; a request not answered is left out and
  named in the answer (D-AS-37); the order `handed_over`.
- **Cancel** (S7): the reservations released.
- **The missing** (S6): which lines and how many → a new draft order (O2) or attach to a `draft` / `waiting` order
  (D-AS-36: only those) — a new line or the quantity added; `order_line_id` set; also offered in the orders' general
  «Մնացած» (O10) as «Կցել պատվերին».
- **A direct sale** (W3): a client required (D-AS-30), lines with place, quantity, price; `S-…`; the stock down.
- **A return** (W4): from a sale, ≤ sold less returned; good → stock with no place; broken → a write-off `damaged`;
  `R-0001`.
- **A write-off** (W5): reason from the fixed list, a note for «Այլ»; the orders' damaged items written off by reference.
- **The nav count**: the unanswered requests, shared to `warehouse.exit` holders.
- **The law (D-AS-17)**: the blocks above.

## Items
1. Migrations, models, services, routes, permission, the shared count.
2. The law's blocks and amendments.
3. Feature tests: every refusal, the free quantity under concurrency (two answers racing), the handover's one
   transaction, the attach rules, the return limits.
4. `php artisan test`, `npm test`, `npm run build` green.
5. **Review** — the reviewer (`wide`).
6. **Report** — with the landing block.
