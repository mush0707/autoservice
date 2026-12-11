# AS-005 — Պատվերներ: design examples found on the internet + ChatGPT's advice (D-AS-4, phase 2)

| Field | Value |
|---|---|
| Type / version | analysis · Unassigned |
| Branch | `as-005` from `main` in `/home/mush/projects/.work/as-005/wt`. Never push. Never `git stash`. |
| Model / effort | opus / medium; say in the first answer which model the chat runs on |
| Complexity | 2 — a gallery page, no application code |
| Depth | `light` — no code of the application changes; no reviewer |
| Needs | D-AS-4 (`program/decisions.md`), `program/analysis/orders/README.md` |
| Read only | `program/decisions.md` D-AS-4; `program/analysis/orders/README.md`; `program/pages-process.md` phase 2; how the warehouse's gallery was made: `/home/mush/projects/zipup-board/trennity/tasks/TR-692-autoservice-design-variants/task.md` («Grown (D-PX-962)», «Grown 2 (D-PX-963)», «As built») and its page `/home/mush/projects/zipup-board/trennity/analysis/autoservice-design/` (`build.py`, `src/`) |
| Pre-approved | `program/analysis/orders/gallery/` (the page: `build.py`, `src/`, `index.html`), `program/analysis/orders/README.md` (phase 2's row), the ticket's own folder; one private artifact |
| Not pre-approved | anything in `app/`, `resources/`, `routes/`, `database/`; drawing a design of our own (D-PX-962: found, not drawn) |

## Request
The owner, 2026-12-11 (D-AS-4, verbatim in `program/decisions.md`): the page Պատվերներ — orders to suppliers with
scenarios; scenario 1 «Պատվեր դեպի Չինաստան»: draft / waiting → active (the supplier's order number) → pickup (the
invoice uploaded and read) → at customs → received (the invoice's list with a «damaged» column); a coloured «remaining»
button per order (ordered but not in the invoice, the invoice's quantity in green) and one general «remaining» list
where remaining parts make a new order; search by order and invoice number; locked from the order number on; cancel with a
reason until received. The law of every new page (D-AS-1): **phase 2 — design examples found, not drawn, and ChatGPT's
advice beside them; the owner picks.**

## Task
A gallery page, made the way TR-692 made the warehouse's (its «Grown (D-PX-962)» wins over its first section):

- **Search the internet** (WebSearch / WebFetch) for real screens of this kind: purchase orders to suppliers with a status
  pipeline, the supplier's order number, the invoice / packing list imported and matched to the order, the shipment's
  tracking (in transit, customs), receiving with received / damaged quantities, backorders («remaining» / short-shipped
  lines) and re-ordering them. Products first (e.g. Odoo Purchase and its receipts / backorders, Zoho Inventory purchase
  orders and receives, inFlow, Katana, Cin7, Fishbowl, NetSuite / Dynamics receiving, Linnworks, Sortly, auto-parts and
  repair-shop systems with parts ordering — Tekmetric, Shopmonkey, PartsTech — and import / freight tools that show a
  customs step, e.g. Freightos, Flexport); designers' work where it is real (Contra; Dribbble / Behance gave nothing last
  time). **8–12 examples**, different in kind, each: name, source link, 1–3 pictures (the orders' list, the order with
  its status steps, the receive / backorder screen where it exists), two lines in Armenian — what fits our scenario,
  what does not.
- **ChatGPT's advice** — the driver the warehouse used: copy `/home/mush/projects/zipup-board/trennity/runs/TR-689.work/run.mjs`
  (it has `reopen`) with its `package.json` into `/home/mush/projects/.work/as-005/chatgpt/`; read the note
  `/home/mush/.claude/projects/-home-mush-projects-zipup-board/memory/chatgpt-driver-answer-not-detected.md` first (`next`
  may miss a finished answer — read it with `get`; text only, no screenshots; 2 rounds at most). Give it the scenario
  in plain words (no names of people or the company) and ask: which existing products handle this flow best and why,
  how the «remaining» / backorder lines and the invoice matching are best shown, which mistakes are common. On the page a
  block «ChatGPT-ի խորհուրդը» — its points in short Armenian, the products it named added to the gallery (marked
  «ChatGPT») when they exist and can be shown; where it and the planner's recommended differ, say so.
- **The page** `program/analysis/orders/gallery/index.html` (built by `build.py` from `src/`, no server, our neutral
  look, light / dark by the system, HY): the choice's line, «Խորհուրդ տրվողները» (one or two, with why — for the list,
  the order's steps, the «remaining» list), «ChatGPT-ի խորհուրդը», then the cards with a radio «Ընտրել» and a checkbox
  «Դուր է գալիս»; the choice kept in the URL hash. Pictures hot-linked by their own URLs (none copied into the
  repository); published as a **private artifact** too (there pictures give way to their links, as TR-692 said).

**Acceptance:** the file opens with no server and shows the pictures; the artifact's link; 8–12 examples; ChatGPT's
block. **Out of scope:** the database, the scenarios, any design of our own.

## Sources
- `program/decisions.md` (D-AS-4), `program/analysis/orders/README.md`, trennity's TR-692 task and its page

## Items
1. The search and the examples.
2. ChatGPT's round(s), kept in `/home/mush/projects/.work/as-005/chatgpt/` (`msg1.txt`, `ans1.txt`; not committed).
3. The page, built and checked at 1440 and 390; the private artifact.
4. **Docs** — phase 2's row in `program/analysis/orders/README.md` (the link, the recommended); `program/analysis/README.md`'s line for `orders/`.
5. **Review** — none (depth `light`).
6. **Report** — the link, the names, the recommended, ChatGPT's main points; the landing block; «Ինչ փոխվեց — ինտերֆեյսում ոչինչ».

## Done when
- The gallery and its artifact exist; the report, the ledger on `as-005`.
