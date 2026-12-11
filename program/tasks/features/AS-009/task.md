# AS-009 — Պատվերներ' screens, one to one with the approved design (D-AS-14)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-009` from `main` **after AS-008 has landed** in `/home/mush/projects/.work/as-009/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 4 — a designed section built one to one with every scenario's state; the law amended |
| Depth | `wide` — the shell's section and the kit grow: `php artisan test` and `npm test` whole, `npm run build`, the reviewer, shots |
| Needs | AS-008 (the server and its props), AS-003 (the warehouse's screens), AS-006, AS-007 |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; **the design «Car service: Orders to suppliers»** (https://claude.ai/artifact/VoU38NbgxTbjqpgL2F3oRi, version `1797021102-7da9` — read its `project/*.dc.html` with the artifacts tools: `Orders.dc.html` is the prototype, `s-*-<width>-<theme>.dc.html` the frames, `Warehouse.dc.html` the warehouse's change); `program/analysis/orders/scenarios.md`; AS-008's report (the props); `program/design/behaviours.md` (all of § 0, § 1, and the blocks below); `trennity/design/rules.md` G-UX-01…22, PX-09, -18, -20, -22…25 |
| Pre-approved | `resources/js/Pages/Orders/*.vue` (replacing AS-008's interim pages), `resources/js/orders/` (the section's components and logic), kit growth in `resources/js/ui/` where the design draws a component the kit lacks (the steps line with its history, a file drop, a grouped preview table …) shown on `/ui`; `resources/js/Pages/Warehouse/Parts.vue` and its move window for O12; i18n HY / EN; `program/design/behaviours.md` (the amendments below); Vitest; `README.md`, `program/README.md` |
| Not pre-approved | a change to the server's behaviour or props beyond what a screen needs to read (→ a note in the report, or STOP); a new dependency or design token; a look that differs from the design (→ STOP, naming it) |

## Request
The owner, 2026-12-12 (D-AS-14): «դիզայնը ընդունում եմ» — on the scenarios D-AS-13 and the database D-AS-12.

## Task
Every screen and window of the design, with every state the design draws (empty, loading, error, refused), at 1440 / 768 /
390, light / dark, HY / EN: O1 the list with its filters, search and global buttons (Մատակարարներ · Մնացած · Մուտքագրել
ինվոյս · Նոր պատվեր); O2 / O3 the order's form page (new / edit, the part search with «Կոդ չկա» greyed and «հին կոդ»);
O4 activate; O5 the order's page (the steps line with who / when, the lines with confirmed / remaining / price, the files,
only the actions its status allows); O6 cancel (the reason; not offered once in an invoice, its tooltip says why); O7 the
invoice's import (the file, reading, the preview grouped by order, ignored rows disabled with their reason, the refusals);
O8 the invoice's page (customs, received with the damaged per row and its summary); O9 / O10 remaining (read-only per order;
the general one by supplier with picking and «Ստեղծել նոր պատվեր»); O11 suppliers; O12 the warehouse's «Չդասավորված» and the
move from «Առանց տեղի». The prototype's main path works in the real app.

**Acceptance (the owner clicks):** the design's main path — Նոր պատվեր → lines → Ուղարկել սպասման → Ակտիվացնել → Մուտքագրել
ինվոյս (the sample file `program/analysis/orders/data/dpl-sample.xls` against a demo order whose supplier number is
`261120MS09167ED`) → Հաստատել → Մաքսային → Ստացված (some damaged) → the order's «Մնացած» → the general «Մնացած» → a new
draft; the parts in «Չդասավորված» → placed; every refusal on its field; HY / EN, light / dark, 1440 / 390.

## Project
The design D-AS-14 (above). **The behaviours (phase 7, amended in this ticket, B-ARCH-6):** name the blocks the section uses
from the law (B-TOOLBAR, B-SEARCH, B-FILTER, B-TABLE, B-ROW, B-ROWACT, B-PAG, B-BULK, B-BADGE, B-FORM, B-FIELD, B-AUTO,
B-MODAL, B-CONFIRM, B-TOAST, B-STATE, B-STOCK, B-PICKER, B-IMPORT …) and write a § 15 block for what the law lacks — at
least **B-ORDER-n** (the status badge, the steps line and its history, read-only from «active», the cancel's rules),
**B-INVOICE-n** (the file, the preview by order, the ignored row's look, the receive and its summary, the confirm),
**B-REMAIN-n** (the coloured count button, green in-invoice numbers, picking within one supplier); the no-place stock in
B-STOCK. `law.test.ts` green; § 17's kit map gains what the kit grew.

## Engineering
### Done — what exists
- AS-008: the routes, props and refusals of O1–O12; the interim pages `Orders/{Index,Show,Invoice}`
- The kit `resources/js/ui/` (TDataTable, TFilterBar + useListQuery, TModal, TSidePanel, TConfirmDialog, TAutocomplete, useUnsavedGuard, toasts); the warehouse's windows (`resources/js/warehouse/`: QtyStepper, MoveModal, PlacePicker, EntryModal's part search)

### Planned
- The pages and components above; Vitest for every piece of logic (the status → actions map, the preview's grouping and totals, the damaged's limits and summary, the remaining picking); shots `data/<width>-<theme>.png` of every scenario's main frame.

## Sources
- the design artifact (above), `program/analysis/orders/scenarios.md`, AS-008's report, `program/design/behaviours.md`

## Items
1. Read the design and AS-008's props; list the kit's gaps.
2. The law: the blocks named, B-ORDER / B-INVOICE / B-REMAIN written, B-STOCK amended — `law.test.ts` green.
3. The kit's growth, on `/ui`.
4. O1–O6 (list, form, activate, order's page, cancel), O11 suppliers — Vitest.
5. O7–O10 (import, invoice's page, receive, remaining) — Vitest.
6. O12 in the warehouse.
7. The three test commands green; shots.
8. **Docs** — `README.md`, `program/README.md` (the orders' row built).
9. **Review** — the reviewer (depth `wide`).
10. **Report** — with the landing block and the click-through list (the main path above).

## Done when
- Every frame of the design is built with its states; the main path works in the app; the law amended; the three commands
  green; the report, the review and the ledger written on `as-009`.
