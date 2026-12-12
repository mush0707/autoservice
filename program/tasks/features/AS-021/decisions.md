# AS-021 — decisions

The technical choices this ticket took inside db.md § 4 and the scenarios (no owner question was needed — every scenario
was answered in D-AS-24, -25, -30, -32, -36, -37). Dated 2026-12-12.

| # | Choice | Why |
|---|---|---|
| 1 | A reservation is **open while its row exists**: the handover (S5) turns it into a sale line and deletes it; a cancel (S7) deletes it. No status column. | db.md § 4 lists no status column; the free quantity = stock − Σ open reservations is then one `sum` (B-EXIT-3). |
| 2 | `sale_lines.stock_id` and `write_offs.stock_id` are **nullable, set null on delete**. | A place brought to 0 is removed (B-STOCK-10, as every stock change does); the history row stays. A damaged item's or a broken return's write-off never lay in stock — no place. |
| 3 | A broken return is written off **without entering the stock** (`stock_id` null, note = the return's number). | db.md: «a broken one is written off at once»; putting it in and out again would make a no-place row only to remove it. |
| 4 | A request not answered at «Հանձնել» stays `requested` with 0 issued — as history. It leaves the requests' list, the nav count and S1's «Սպասում է պահեստին» (the list and the filter now look at open orders only). | D-AS-37 Q1: «named in the confirm and dropped (the line stays in the history as not issued)». |
| 5 | «Հանձնել» only from `ready` (B-EXIT-8). | S5's steps: Աշխատանքում → Պատրաստ → Հանձնել. |
| 6 | S6 («Պատվիրել պակասը») is `orders.manage`'s, not `service.manage`'s. | It makes or changes an order; a route names one key and the key must cover what it writes (review/README § Access). |
| 7 | S6 only while the work order is open; the quantity ordered may differ from the missing (more or less); a line already linked to an order not cancelled is refused. | D-AS-25 (6): «the missing stays on the line until it closes, and from it an order can be made»; «quantities changed». |
| 8 | An order cancelled clears its work-order lines' `order_line_id` (B-EXIT-14); a line removed from a draft clears it by the foreign key. | As B-REMAIN-8 for the carried lines: nothing ordered is lost. |
| 9 | O10's «Կցել պատվերին» attaches only to an order **of the same supplier** in `draft` / `waiting`; S6's to any `draft` / `waiting` order (a work order's line has no supplier). | D-AS-25's reading «of the same supplier»; D-AS-36 Q2 (a). |
| 10 | One sale per work order (a partial unique index); none when nothing was issued. | A work order is handed over once. |
| 11 | The direct sale's and the return's lines are all checked **before** the number is taken. | B-WORK-1's rule for numbers: a refused record takes none. |
| 12 | W6's movements on the part's page are left for AS-023 (BACKLOG B-028). | Not in this ticket's Task list (W1–W5, S5, S6); the rows and their history are kept and listed in «Ելք». |
