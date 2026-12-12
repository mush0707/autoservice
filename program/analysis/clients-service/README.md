# Հաճախորդներ and Տեխսպասարկում (clients and service) — the pages' analysis (D-AS-20, D-AS-23)

The two pages pass the phases of [../../pages-process.md](../../pages-process.md) together (D-AS-20), each approved by
the owner before the next.

| # | Phase | State | Where |
|---|---|---|---|
| 1 | The request | **done** — D-AS-20, -23, -24, -25 (2026-12-12) | [../../decisions.md](../../decisions.md) |
| 2 | Design examples | not run (D-AS-7) | — |
| 3 | The data | does not apply (the clients are entered by hand) | — |
| 4 | The database | **answered** (D-AS-30, D-AS-32) — next: phase 5, the scenarios | [db.md](db.md) |
| 5 | The scenarios | **answered** (D-AS-36, -37) — next: phase 6, the design prompt | [scenarios.md](scenarios.md) |
| 6 | The design | **approved** (D-AS-41) — https://claude.ai/artifact/ERFUxMZXHrN19RaDdwmJLt, correction 1 (D-AS-39) | [../../design/prompts/clients-service.md](../../design/prompts/clients-service.md) |
| 7 | The behaviours | in each ticket (D-AS-17): B-CLIENT, B-CAR, B-WORK, B-SERVICE (AS-020), B-EXIT, B-SALE, B-RETURN, B-WRITEOFF (AS-021), their screens' rules (AS-022, AS-023) | `program/design/behaviours.md` |
| 8 | The tickets | AS-020 → AS-021 → AS-022 → AS-023 | `program/tasks/features/` |
| 9–10 | Land, record | — | — |

## The planner's readings (the owner corrects)

- **A client** is a person or a company: name, phone(s), e-mail, a note; for a company its tax number. A client has
  **cars**: VIN, make → model (the warehouse's makes and models), year, plate, the last mileage. A car belongs to one client
  at a time (a sold car moves to its new owner, its history stays with the car).
- **A work order** (Տեխսպասարկում): the client, the car, its mileage at arrival, the complaint; **works** (a name and a
  price in drams); **parts** — each a **sale from the warehouse** mapped to the warehouse's part (D-AS-23); statuses
  Ընդունված → Աշխատանքում → Պատրաստ → Հանձնված (and Չեղարկված); the total = works + parts; no payment tracking now.
- The client's page shows their cars and every work order; a car's page its work orders by date and mileage.

## Questions for the owner (asked 2026-12-12)

1. **When the sale happens.** (a) The parts are reserved when added to the work order and sold (the stock goes down) at
   «Հանձնված» — recommended; (b) sold at once when added.
2. **The part's price in the order.** (a) The part's sale price, editable in the order (a discount) — recommended;
   (b) always the sale price.
3. **The works.** (a) A small catalogue of works with default prices, editable per order — recommended; (b) free text and
   price each time.
4. **Who does the work.** (a) Not now — recommended; (b) a mechanic named on each work.
5. **The warehouse's sale outside the service** (a part sold over the counter, no car): (a) later, its own page —
   recommended; (b) now, with this phase.

**The answers (D-AS-24, 2026-12-12):** 1 — sold at «Հանձնված»; 2 — the sale price, editable; 3 — a services library
(managed); 4 — the warehouse has two exits, **a sale and a write-off**, both stay, and **the request is accepted in the
warehouse's block**; question 4 above (a mechanic) was not asked yet.

### The planner's readings of D-AS-24 (the owner corrects)

- A part added to a work order is **a request to the warehouse** (part, quantity, price). The warehouse sees the open
  requests in a new block **«Ելք»** and **accepts** each one, which issues the part to the work order (it is reserved).
  At the order's «Հանձնված» the sale is made: the stock goes down and the sale is recorded at the order's price.
- The same block holds the **write-off** (դուրսգրում): a part, a quantity, a place, a reason; the stock goes down at once.
  The orders' damaged items (D-AS-6 (2)) can be written off from there.
- The services library: name, default price (drams), a group; archived, not deleted.

### Questions (asked 2026-12-12)

6. **A request the warehouse cannot fill** (not enough in stock): (a) refused back to the work order with the
   available quantity, and the part may be ordered (Պատվերներ) — *recommended*; (b) accepted partly.
7. **A direct sale without a car or work order** (a part over the counter): (a) the warehouse's «Ելք» also makes a
   sale to a client (or an anonymous buyer) — *recommended*; (b) only through a work order.
8. **The write-off's reasons:** (a) a fixed list — damaged, lost, used inside the service, other (with a note) —
   *recommended*; (b) free text.
9. **A mechanic per work** (question 4 above): (a) not now — *recommended*; (b) yes.

**The answers (D-AS-25, 2026-12-12):** 6 — accepted in part; asked, then a draft order for the missing parts (some left out, quantities changed); the missing stays on the work order's line until it closes, ordered or **attached to an existing order** (and «attach» joins the orders' general «Մնացած»); the whole history stays after closing. 7 — a direct sale from the warehouse's «Ելք». 8 — a fixed list + a note. 9 — no mechanic now. **Phase 1 is complete; phase 3 (data) does not apply — the clients are entered by hand; next: phase 4, the database.**
