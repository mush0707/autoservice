# Հաճախորդներ and Տեխսպասարկում (clients and service) — the pages' analysis (D-AS-20, D-AS-23)

The two pages pass the phases of [../../pages-process.md](../../pages-process.md) together (D-AS-20), each approved by
the owner before the next.

| # | Phase | State | Where |
|---|---|---|---|
| 1 | The request | written 2026-12-12; the first answers D-AS-23; questions below | [../../decisions.md](../../decisions.md) |
| 2 | Design examples | not run (D-AS-7) | — |
| 3 | The data | none expected (the clients are entered by hand) — to confirm | — |
| 4 | The database | after 1's answers | `db.md` |
| 5 | The scenarios | after 4 | `scenarios.md` |
| 6 | The design | after 5 | `program/design/prompts/clients-service.md` |
| 7–10 | Behaviours, tickets, land, record | — | — |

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
