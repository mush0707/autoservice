# Պատվերներ (orders to suppliers) — the page's analysis (D-AS-4)

The phases of [../../pages-process.md](../../pages-process.md), each approved by the owner before the next.

| # | Phase | State | Where |
|---|---|---|---|
| 1 | The request | written 2026-12-11 | D-AS-4 in [../../decisions.md](../../decisions.md) |
| 2 | Design examples found + ChatGPT's advice | **for the owner's pick** — AS-005, 2026-12-11: 12 examples; recommended Cin7 Core (the order, the invoice, «Remaining» and re-ordering) and Zoho Inventory (the list, receiving); ChatGPT asked on D-AS-6 | the private artifact https://claude.ai/artifact/GYzuaFb6VNiL2VMWCy9CXj; open [gallery/index.html](gallery/index.html) from the file to see the pictures (built by `gallery/build.py` from `gallery/src/`) |
| 3 | The data | **the standard received** (D-AS-9, 2026-12-11): the PO contract (the invoice) and the DPL (kept with it); the questions below wait for the owner | [data/](data/), § The invoice's standard |
| 4 | The database | after 3's answers | `db.md` |
| 5 | The scenarios | after 4 | `scenarios.md` |
| 6 | The design | after 5 | `program/design/prompts/orders.md` |
| 7–10 | Behaviours, tickets, land, record | — | — |

## The planner's readings (the owner corrects)

- An order is a purchase from a supplier (scenario 1: to China); its lines are parts of the warehouse's library with the
  quantity ordered.
- Statuses of scenario 1: `draft` → `waiting` → `active` → `pickup` → `at_customs` → `received`; `cancelled` from any
  status before `received`, with a required reason. A draft is edited freely; `waiting` is still editable; from `active`
  (the supplier's order number entered) nothing of the order changes but its status steps.
- The scenarios are a fixed list (seeded), shown as a column / filter of the orders' list; no page to manage them.
- «Remaining» of an order = per part, ordered − in the invoice (> 0). Its button on each order's row, coloured, with the
  count; it opens the list: the part, the remaining quantity, and the invoice's quantity in green. The page's general
  «Remaining» button: the same component over every order; there (only there) remaining lines are picked into a new order.
- Search by the order number (ours and the supplier's) and by the invoice number.

## Open questions (asked 2026-12-11) — answered the same day (D-AS-6)

1. **Received → the stock.** Does «Ստացված» put the good quantity (received − damaged) into the warehouse? Where — a place
   per line in that window, or later through the entry window (D-AS-3)?
2. **The damaged.** After «3 of 5 damaged»: only recorded, or also counted as «remaining» (to order again)?
3. **The invoice.** One invoice per order, or several (the supplier ships in parts)? A part in the invoice that was not
   ordered, or with another code — shown how? Its file: PDF or Excel (the standard he will send)?
4. **Money.** Are the invoice's prices and currency kept (the purchase cost), or only quantities for now?
5. **«Remaining» once re-ordered.** When remaining lines go into a new order, they leave the general «Remaining» list
   (recommended), and the old order keeps showing what it lacked.

**The answers (D-AS-6, verbatim in [../../decisions.md](../../decisions.md)):**
1. Received → the warehouse **with no place**; placed later; the warehouse gets the filter «Չդասավորված».
2. The damaged — **recorded apart**, not mixed into the order's line; their fate later.
3. **One order — one invoice.** (Its file and the lines it holds that were not ordered: with the standard he will send.)
4. **No purchase price on the order** — it comes from the invoice.
5. Each line keeps **the confirmed quantity and `is_filled`**; while false, ordered − confirmed is the «remaining».

## The invoice's standard (phase 3, D-AS-9)

The owner sent two files on 2026-12-11; copies in [data/](data/).

**[data/po-contract-sample.xlsx](data/po-contract-sample.xlsx) — «the invoice»** (the supplier's «Purchase Order
Contract», draft of 2026-12-10). Two sheets:
- `PO` — the header: the buyer (Ciar Auto LLC), the seller (MOBITECH CO., LTD, Chongqing), **Contract No**
  `261210MS09688ED`, **PO NO** `ASARM01000PJ26121000001`, **Issue Date** 2026-12-10; the totals (parts 1419.92 USD,
  freight 0 «estimated, the actual in the Commercial Invoice», packaging 0, FOB, 2 pcs); the terms (payment T/T 20 % /
  80 %, the seller's bank, port of discharge Yerevan) — text, not read by the system.
- `PART_LIST` — one row a part: `Item`, `CHANGAN Part NO` (e.g. `C673F280104-3803`), `DESCRIPTION` (EN), `QTY`, `CHN`
  (the Chinese name), `Unit Price (USD)`, `Amount (USD)`, `MOQ2`, `Remarks`. The sample has 2 rows.

**[data/dpl-sample.xls](data/dpl-sample.xls) — the DPL** (detailed packing list, of another order: its `ORDER NO`
`261120MS09167ED` has the contract number's shape). Sheet `DPL`: case and package numbers, `SUPPLIED PARTS NO`, the
Chinese and EN names, `QTY`, FOB unit price and amount (USD), weights, the box's size and volume, `ORDER NO`, `REMARK`
(the car model: Deepal, Nevo, S07); sheet `PL` — the same per case. Kept with the order as a file, not read (D-AS-9).

**What the system would read (the planner's reading):** from `PART_LIST` each row's part no → the library's part (its OEM
code or another code, matched ignoring case, spaces and dashes — as the warehouse's codes), the quantity, the unit price
and the amount in USD; from `PO` the contract no, the PO no, the date, the total. The file itself is kept as uploaded.

### Questions for the owner (asked 2026-12-11)

1. **The numbers.** The contract has two: `Contract No` (261210MS09688ED — the DPL calls the same shape `ORDER NO`) and
   `PO NO` (ASARM01000PJ…). Which one is the supplier's order number typed at step 2 («active»), and which one the
   invoice's number we search by? *Recommended:* step 2 = `Contract No`; the upload checks the file's `Contract No`
   equals it (else refused, «Ֆայլը այլ պատվերի է»), and both numbers are searchable.
2. **This file is a draft contract, not the shipment's Commercial Invoice** (it says the actual freight comes in the
   Commercial Invoice). Is this file what is uploaded at step 3 («pickup»), or does a Commercial Invoice of the same
   shape come later? *Recommended:* this file is the one read; another document, if one comes, is kept as a file like the DPL.
3. **A row whose part no is not in the library** (or not ordered). *Recommended:* the upload shows it apart, «Չգտնված
   կոդ», and offers «+ Նոր պահեստամաս» with that code and the EN description (as AS-006's entry); a part no that is in
   the library but not in our order is taken as an extra line of the invoice (confirmed, not ordered).
4. **The price.** The invoice's unit price (USD) is kept per line (D-AS-6). Is it only stored, or shown in the order and
   the part's page as the last purchase price? *Recommended:* stored and shown in the order only; the purchase price on
   the part later.
5. **The DPL.** One DPL file per order, uploaded beside the invoice (any status from «pickup»), downloadable, not read.
   *Recommended* as said.
