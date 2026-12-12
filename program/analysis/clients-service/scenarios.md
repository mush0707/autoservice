# Հաճախորդներ / Տեխսպասարկում — the scenarios (phase 5) — answered (D-AS-36, -37)

On D-AS-20, -23…25, -30, -32 and [db.md](db.md). Who: a person with the permission named; the admin has all. Every
refusal stands on its field in words the person can act on (G-UX-05), HY and EN. Every screen uses the kit and the law
(`program/design/behaviours.md`); every rule below becomes a B- rule with its ticket (D-AS-17).

## Հաճախորդներ `/clients` (`clients.view`)

- **C1 The list.** Columns: the name (a company with its badge), the main phone, the cars (plates as chips, «Մեքենա
  չկա» when none), the last visit (the last work order's date), the open work orders (count). Search by name, phone,
  plate, VIN; filters: person / company, with or without a car, archived. Newest first, paginated. Empty: «Հաճախորդներ
  դեռ չկան» + «Նոր հաճախորդ».
- **C2 New client** (`clients.manage`), a side panel: person or company (a segment); the name; phones (one required,
  more by «Ավելացնել հեռախոս»); for a company its ՀՎՀՀ (8 digits); e-mail, a note. Optionally the first car (C4) in the
  same panel — a client may have none (D-AS-30). Refused: no name; no phone; **a phone another client holds** — with
  that client's name and a link (D-AS-30); a ՀՎՀՀ another company holds; a wrong e-mail.
- **C3 The client's page** `/clients/{client}`: the header (name, phones as `tel:` links, e-mail, note) and «Խմբագրել»;
  tabs **Մեքենաներ** (each car with model, year, plate, VIN, mileage and its last visit), **Տեխսպասարկումներ** (every work
  order, newest first, status badge and total), **Գնումներ** (every sale and return, S- / R- numbers, totals). Archive
  (`clients.manage`) only when no work order is open; an archived client is not offered in a new work order or sale.
- **C4 A car** (`clients.manage`): the make → model (the warehouse's), the year, the plate, the VIN (17 characters,
  checked), the mileage, a note. Refused: a VIN another car holds — with its owner and a link; a year in the future.
- **C5 The car changes owner** (`clients.manage`): on the car, «Փոխել տիրոջը» → pick or make the new client; the car
  and its work orders move with it, the history line (who, when, from → to) stays on the car's page.
- **C6 The car's page** `/cars/{car}`: its owner (and the past owners), its work orders by date with the mileage at each
  — the car's service book.

## Տեխսպասարկում `/service` (`service.view`)

- **S1 The list.** Columns: number (`T-0001`), the client, the car (model + plate), the status (a badge per status), the
  works and parts total, the date. Filters: status, the parts' state («Սպասում է պահեստին», «Պակաս կա»); search by
  number, client, phone, plate, VIN. Open ones first, then newest. Empty: «Տեխսպասարկումներ դեռ չկան» + «Նոր».
- **S2 New work order** (`service.manage`): the client (search by name / phone / plate; «+ Նոր հաճախորդ» opens C2 in
  place), then their car (or «+ Նոր մեքենա», C4); the mileage at arrival (≥ the car's last, else refused with the last
  one named); the complaint (free text). → `accepted` (Ընդունված). The car's mileage rises to it.
- **S3 The works** (`service.manage`, while open): add from the services library (search by name; grouped) — its price
  copied, editable; or a typed work with its price. Remove while open. The total updates at once.
- **S4 The parts — a request to the warehouse** (`service.manage`, while open): a part from the library (the same search
  as the orders: name, code, old code, model; the free quantity shown); the quantity (> 0, whole for «հատ» /
  «հավաքածու»); the price prefilled from the part's sale price, editable (D-AS-24 (2)). It stands «Սպասում է պահեստին»
  until the warehouse answers (W2). A request not yet answered can be changed or removed; an answered one only by a
  new request.
- **S5 The steps** (`service.manage`): «Աշխատանքում» → «Պատրաստ» → **«Հանձնել»**, each with who and when on the page.
  «Հանձնել» asks a confirm with the total (works + issued parts) and makes **the sale** (`S-…`, the work order's client):
  the reserved parts leave the stock at the order's prices. A request still waiting for the warehouse at «Հանձնել» is
  named in the confirm and dropped (the line stays in the history as not issued).
- **S6 The missing parts** (D-AS-25 (6)). A line the warehouse filled in part shows its **missing** quantity. «Պատվիրել
  պակասը» first asks **which** lines and **how many** (some left out, quantities changed), then: a **new draft order**
  (Պատվերներ, O2, the lines prefilled) or **attach to an existing order** (a `draft` / `waiting` one of the same parts'
  supplier, the quantity added to its line or a new line). The work order's line keeps its link to that order line
  («Պատվիրված · P-0007»). The same «attach» joins the orders' general «Մնացած» (O10). After «Հանձնել» the missing and
  their links stay.
- **S7 Cancel** (`service.manage`) before «Հանձնված»: the reason required; every reservation is released by itself
  (D-AS-30), the parts free on their shelves.
- **S8 The work order's page** `/service/{order}`: the header (number, client with link, car with link, mileage,
  complaint, status), the steps line with the history, the works, the parts (asked, issued, missing, the order link,
  price, amount), the total; after «Հանձնել» its sale's number with a link. Read-only once handed over or cancelled.
- **S9 The services library** (`services.manage`), a window from the page: groups and services with their default price;
  add, rename, change the price (a work order keeps its copied price), archive (not delete).

## Պահեստ → «Ելք» (`warehouse.exit`) — a new block of the warehouse

- **W1 The block.** Three tabs: **Հարցումներ** (the open requests from work orders, oldest first, with the work order,
  the car, the part, the quantity and the free quantity; a badge on the warehouse's nav with their count), **Վաճառք**
  (direct sales and returns), **Դուրսգրում**.
- **W2 Accept a request.** «Ընդունել» opens the request: the places holding the part with their free quantity, the
  person picks how many from which (prefilled from the fullest); **in full or in part** (D-AS-25 (6)) — the rest becomes
  the line's missing. The picked quantity is **reserved** on its shelf (db.md § 4): it stays there, nobody else can
  take it, it leaves at «Հանձնել». «Չկա» answers with 0 (all missing). Refused: more than a place's free quantity.
- **W3 A direct sale** (D-AS-25 (7), D-AS-30): **the client is required** (pick or make one, no car needed); lines — a
  part, a place (its free quantity), a quantity, the price (sale price, editable); «Վաճառել» with a confirm of the total
  → `S-…`, the stock goes down at once.
- **W4 A return** (D-AS-32): from a sale (its number, or the client → their sales): pick the lines and how many come
  back (at most what was sold less what came back), each **good** (back in stock with no place, «Չդասավորված», placed
  later by a move) or **broken** (written off at once, reason «Վնասված»). → `R-…`, at the sale's prices; on the sale and
  the client's page.
- **W5 A write-off** (D-AS-25 (8)): a part, a place, a quantity (≤ free), the reason — Վնասված, Կորած, Ներքին օգտագործում,
  Այլ (a note required); the stock goes down at once. The orders' damaged items (D-AS-6 (2)) are offered here with
  «Դուրս գրել».
- **W6 The history.** Every sale, return and write-off is listed with who and when, never edited; the part's page shows
  them in its movements.

## Questions for the owner

- **Q1. A request still waiting at «Հանձնել».** (a) Named in the confirm and dropped, the work order handed over —
  *recommended*; (b) «Հանձնել» refused until the warehouse answers every request.
- **Q2. Attaching the missing to an existing order.** (a) Only to a `draft` or `waiting` order (before the supplier's
  number) — *recommended*; (b) to any order not yet received.
- **Q3. A printout for the client** (the work order with works, parts and total). (a) Later — *recommended*; (b) now, a
  print / PDF button on S8.
- **Q4. The warehouse's nav badge** with the open requests' count. (a) Yes — *recommended*; (b) no.

## The answers (D-AS-36, 2026-12-12)

Q2 (a) — «այո»; Q3 — later, **the print button shown on S8 now, disabled, «Շուտով»** (a kit's «coming soon» state);
Q1 and Q4 — not understood, asked again: **Q1 (a)**, **Q4 (a)** (D-AS-37). Every question answered.
