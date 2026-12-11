# Պատվերներ — the scenarios (phase 5) — approved (D-AS-13)

On D-AS-4, -6, -9…12 and the approved [db.md](db.md). Who: a person with the permission named; the admin has all.
Every refusal stands on its field in words the person can act on (G-UX-05), HY and EN. **Status: approved 2026-12-11 (D-AS-13)**
— Q1 (b), Q2–Q4 (a).

## The page `/orders` — the list (`orders.view`)

- **O1 The list.** Columns: our number (`P-0001`), the scenario («Պատվեր դեպի Չինաստան»), the supplier, the status (a
  badge per status), the supplier's order no, the invoice no, the lines (count), the date, and the **«Մնացած» button** of
  the row (O9). Filters: status, supplier, scenario; **search by our number, the supplier's order no and the invoice no**
  (D-AS-4). Newest first, paginated. Empty: «Պատվերներ դեռ չկան» + «Նոր պատվեր».
- **The page's global buttons:** «Նոր պատվեր» (`orders.manage`), **«Մուտքագրել ինվոյս»** (`orders.invoices.upload`, D-AS-12),
  **«Մնացած»** — the general one (O10), «Մատակարարներ» (`suppliers.manage`).

## An order

- **O2 New order** (`orders.manage`). The supplier (active ones; may stay empty in a draft); lines — a part from the
  library (search by name, code, old code, model; a part without a code is greyed «Կոդ չկա», D-AS-11), the quantity
  (> 0, the unit's precision); a part once per order. Save as **draft**, or **«Ուղարկել սպասման»** → `waiting` (needs the
  supplier and at least one line). Refusals: no line, a quantity ≤ 0, a part twice, no supplier for `waiting`.
- **O3 Edit** (`orders.manage`), in `draft` and `waiting` only: the supplier, add / remove lines, quantities. A draft goes
  to `waiting` as in O2.
- **O4 Active.** In `waiting`: «Ակտիվացնել» asks **the supplier's order number** (the PO contract's `Contract No`) and,
  optionally, the contract's file; → `active`. Refused: empty; the same number on another order of this supplier. From
  here the order is read-only — only its steps, its files and its cancel (D-AS-4).
- **O5 The order's page** `/orders/{order}`: the header (number, scenario, supplier, status, supplier's no, invoice no
  with a link), the steps line with **the history** (who, when, each step), the lines (part, code, ordered, confirmed,
  remaining, the invoice's price and currency when there is one), the files (the PO contract — upload / download while
  not `received`), its «Մնացած» (O9), and the actions its status allows.
- **O6 Cancel** (`orders.manage`), in `draft`, `waiting` or `active` only — **never once the order is in an invoice**
  (D-AS-13 Q1): the reason is required; → `cancelled`, the reason shown on the page.

## The invoice — the shipment (D-AS-10…12)

- **O7 Upload** (`orders.invoices.upload`) from the page's global button. One file (xls / xlsx, the DPL's shape:
  `SUPPLIED PARTS NO`, `DESCRIPTION`, `QTY`, `… UNIT PRICE (USD)`, `… AMOUNT (USD)`, `ORDER NO`, case / package no,
  `REMARK`). The system reads it and shows **a preview grouped by the orders it found** by `ORDER NO` (= an order's
  supplier number, the order `active`): per row the code, the part, the quantity, the unit price and amount with the
  currency; per order its lines ordered vs in the file (in green). **A row whose order is not ours / not active, or whose
  code is not a line of that order, is shown disabled with its reason and ignored** (D-AS-12). The invoice number is
  prefilled from the file's name, editable. «Հաստատել» → the invoice is saved with its file, its orders → `pickup`, each
  line's confirmed quantity and `is_filled` set. Refused (nothing saved): a file that is not a table of that shape (the
  missing column named); no row of an active order of ours; orders of two suppliers in one file; the invoice number
  already used for that supplier.
- **O8 The invoice's page** `/orders/invoices/{invoice}`: number, supplier, currency, status, its orders (links), every
  row (ignored ones disabled), the file to download; the steps:
  - **«Հասել է մաքսային»** (`orders.manage`): the invoice and all its orders → `at_customs` (D-AS-12 Q1).
  - **«Ստացված»** (`orders.receive`): opens the invoice's whole list (not the ignored rows) with a **«Վթարված»** quantity
    per row (0 … the row's quantity; empty = 0). Before the save it says what goes in: «Պահեստ կմտնի 2 · Վթարված 3».
    Confirmed once (a confirm naming the count) → in one transaction: the good quantity (row − damaged) of each part
    **into the warehouse with no place** (D-AS-6 (1)), the damaged into their own list (D-AS-6 (2)), the invoice and its
    orders → `received`. Refused: a damaged quantity above the row's, negative, or beyond the unit's precision.

## «Մնացած» — what the invoice did not bring

- **O9 The order's «Մնացած»** (on its row and its page): a coloured button with the count of lines not filled (hidden when
  0); opens the list — part, code, ordered, **in the invoice (green)**, remaining (ordered − confirmed). Read-only.
- **O10 The general «Մնացած»** (the page's button): the same component over every order, filtered by supplier; here only
  (D-AS-4) lines are picked (checkboxes, the remaining quantity proposed) and **«Ստեղծել նոր պատվեր»** makes a draft of
  that supplier with them (Q2); the picked lines become filled (`is_filled`, `carried_to_line_id`) and leave the list; the
  old order still shows what it lacked.

## Suppliers and the warehouse

- **O11 Suppliers** (`suppliers.manage`), a window from the page's button: the list, add, edit (name, country, phone,
  e-mail, note), archive / restore. Refused: an empty or repeated name, a malformed e-mail.
- **O12 The warehouse's «Չդասավորված».** A filter of Պահեստամասեր: the parts with quantity in no place, with the count;
  «Տեղադրել» on such a row is the move window (D3) from «no place» to a cell or a description, the whole quantity
  offered (B-STOCK-8).

## The routes (all behind `auth` + `active`)

| Route | Permission |
|---|---|
| `GET /orders`, `GET /orders/{order}`, `GET /orders/invoices/{invoice}`, `GET /orders/remaining` (the general list's data — an Inertia prop) | `orders.view` |
| `POST /orders`, `PUT /orders/{order}`, `PUT /orders/{order}/waiting`, `PUT /orders/{order}/active`, `PUT /orders/{order}/cancel`, `POST /orders/remaining/new` | `orders.manage` |
| `POST /orders/{order}/files`, `DELETE /orders/{order}/files/{file}` | `orders.manage` |
| `POST /orders/invoices/preview`, `POST /orders/invoices` | `orders.invoices.upload` |
| `PUT /orders/invoices/{invoice}/customs` | `orders.manage` |
| `PUT /orders/invoices/{invoice}/received` | `orders.receive` |
| `GET /orders/invoices/{invoice}/file`, `GET /orders/{order}/files/{file}` | `orders.view` |
| `POST /suppliers`, `PUT /suppliers/{supplier}`, `PUT /suppliers/{supplier}/active` | `suppliers.manage` |
| the warehouse: the filter on `GET /warehouse`, the move from no place on `POST /warehouse/stock/{stock}/move` | as today |

## Questions for the owner

- **Q1. Cancel after the invoice.** D-AS-4 allows a cancel until «Ստացված». An order already in an invoice (pickup / at
  customs) is cancelled: (a) its rows of the invoice turn ignored, nothing of it goes to the warehouse — *recommended*;
  (b) no cancel after the invoice.
- **Q2. A new order from the general «Մնացած».** (a) One supplier a new order: the list is filtered by supplier and lines
  are picked within it — *recommended*; (b) lines of several suppliers, the new order's supplier chosen.
- **Q3. Seeing the price.** The invoice's prices (USD) are shown to everyone with `orders.view` — (a) yes —
  *recommended*; (b) only with a separate permission.
- **Q4. Who receives.** «Ստացված» writes the warehouse's stock: (a) a separate permission `orders.receive` (the
  warehouse's person) — *recommended*; (b) the same as managing orders.

## The answers (D-AS-13, 2026-12-11)

Q1 (b) — no cancel after the invoice (O6 rewritten); Q2 (a) one supplier; Q3 (a) every viewer sees the prices; Q4 (a)
`orders.receive`.
