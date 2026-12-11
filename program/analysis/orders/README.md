# Պատվերներ (orders to suppliers) — the page's analysis (D-AS-4)

The phases of [../../pages-process.md](../../pages-process.md), each approved by the owner before the next.

| # | Phase | State | Where |
|---|---|---|---|
| 1 | The request | written 2026-12-11 | D-AS-4 in [../../decisions.md](../../decisions.md) |
| 2 | Design examples found + ChatGPT's advice | **for the owner's pick** — AS-005, 2026-12-11: 12 examples; recommended Cin7 Core (the order, the invoice, «Remaining» and re-ordering) and Zoho Inventory (the list, receiving); ChatGPT asked on D-AS-6 | the private artifact https://claude.ai/artifact/GYzuaFb6VNiL2VMWCy9CXj; open [gallery/index.html](gallery/index.html) from the file to see the pictures (built by `gallery/build.py` from `gallery/src/`) |
| 3 | The data | the owner's invoice standard (he will send it) — a sample invoice, read by the system | `data/` |
| 4 | The database | after 2 | `db.md` |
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
