# autoservice — the program hub

The management documents of the car service program **Ավտոսերվիս** (trennity's `autoservice`, `programs.json`): its
tasks, backlog, review rules and versions. It lives in the same repository as the code (D-PX-973: «մի ռեպոն հերիք է,
ֆրոնտը թող լինի laravel֊ում եվ inertia-ով բացվի»), so a ticket's code and its task files travel on one branch.

## What the program is

A system for a car service: its warehouse of parts (rows → racks → cells, the parts library, the stock), then its orders,
its service work and its clients. The owner's first scope is **the warehouse only** (D-PX-966); the database is approved
in `trennity/analysis/autoservice-warehouse/db.md` (D-PX-967, -968: no stock documents or movements for now), the
warehouse page's scenarios in `trennity/analysis/autoservice-warehouse/scenarios.md`, its design is drawn in Claude
Design's project «autoservice» on Tabler (D-PX-970…972). Paths starting with `trennity/` are in
`/home/mush/projects/zipup-board/trennity/`.

## The pages (today)

| Page | Route | Permission | State |
|---|---|---|---|
| Login | `/login` | — (guests only) | built (TR-700): e-mail + password, errors per field, HY / EN, light / dark |
| Home | `/` | `home.view` | the shell's first page |
| Warehouse | `/warehouse`, `/warehouse/places`, `/warehouse/low-stock`, `/warehouse/parts/{part}` | `warehouse.view` (actions: `warehouse.structure.manage`, `.parts.manage`, `.parts.import`, `.stock.receive`, `.stock.adjust`, `.stock.move`, `.prices.manage`) | the server (AS-002) and the screens (AS-003, the approved design «Car service: Login and Warehouse»): three tabs Պահեստամասեր · Տեղեր · Քիչ մնացորդ, the part's page, every scenario's window (part form, makes and models, import, change / move, cells, rows and racks, descriptions); the entry «Մուտքագրել» in four fields and the sale price's window with its history (AS-006, D-AS-3); a part's code required, its window with a history, the filter «Կոդ չկա», the search by an old code (AS-007, D-AS-10); «Չդասավորված» and «Տեղադրել» from no place (AS-009, O12) |
| Orders | `/orders`, `/orders/remaining`, `/orders/new`, `/orders/{order}`, `/orders/{order}/edit`, `/orders/invoices/{invoice}` | `orders.view` (the form: `orders.manage`; actions: `orders.manage`, `orders.invoices.upload`, `orders.receive`, `suppliers.manage`) | **built (AS-008 the server, AS-009 the screens to the approved design D-AS-14)**: the list with its filters, the order's form page, the order's page with its steps, activate and cancel, the invoice's import with the preview by order, the invoice's page with customs and «Ստացված» (the damaged per row), the order's and the general «Մնացած» → a new draft, the suppliers' window; the warehouse's «Չդասավորված» → «Տեղադրել» |
| Clients | `/clients`, `/clients/{client}`, `/cars/{car}` | `clients.view` (actions: `clients.manage`) | **the server (AS-020)**: the list with its search and filters, a client with phones (unique, normalised) and cars, a car's owner change and service book; **the screens (AS-022, D-AS-41)**: the list, the new client's panel, the client's page with its tabs, the car's window and owner change, the car's service book |
| Service | `/service`, `/service/new`, `/service/{workOrder}` | `service.view` (actions: `service.manage`; the services library `services.manage`; «Պատվիրել պակասը» `orders.manage`) | **the server (AS-020, AS-021)**: work orders `T-0001` with works and parts requests, the steps to «Պատրաստ», «Հանձնել» (the sale `S-0001` of what the warehouse reserved), the missing ordered as a new draft or attached to a draft / waiting order, the cancel (the reservations released); the services library; **the screens (AS-022, D-AS-41)**: the list, the new work order's page `/service/new`, the work order's page (steps, works, parts, totals), the cancel and the library windows — «Հանձնել» and «Պատվիրել պակասը» drawn, their windows AS-023's |
| Warehouse «Ելք» | `/warehouse/exit` | `warehouse.exit` | **the server (AS-021)**: the requests answered from the places' free quantity (reserved, in full or in part, «Չկա»), a direct sale with a client, a return `R-0001` (good → no place, broken → written off), a write-off with its reason (the orders' damaged items by reference); the nav count of open requests (`exitRequests`); an interim page until AS-023 |
| UI kit | `/ui` | `ui.view` | every kit component in its states, and each behaviour of the law live with its rule ids (AS-001) — the owner's place to look at the kit; no link on the pages, reached by typing its address (D-AS-2, AS-004) |

## The stack

Laravel 13 (PHP 8.3) + PostgreSQL 17; the pages through Inertia 3 + Vue 3 + TypeScript + Vite; Tabler's CSS and icons;
HY + EN. How to run and test: [../README.md](../README.md); the rules of a code chat: [../CLAUDE.md](../CLAUDE.md).

| Folder | What is in it |
|---|---|
| [tasks/](tasks/) | every ticket with a version, one folder each: `tasks/<type>/AS-<nnn>/` (`task.md`, `report.md`, `review.md`, `ledger.json`, sometimes `decisions.md`, `data/`); `<type>` is `features`, `refactoring`, `bugs` or `analysis`. [tasks/README.md](tasks/README.md) is the protocol |
| [analysis/](analysis/README.md) | the pages' analyses (database, scenarios, a change) for the owner's approval, one folder a page |
| [backlog/](backlog/) | tickets with no version yet (`backlog/AS-<nnn>/`) and [BACKLOG.md](backlog/BACKLOG.md) — ideas and bugs found along the way |
| [review/](review/) | [the review rules](review/README.md): what the reviewer of a ticket reads and checks, for this stack |
| [design/](design/) | [the behaviours and motion law](design/behaviours.md) every front change follows (CLAUDE.md rule 9); `prompts/<page>.md` — a page's design prompt (phase 6); `audits/` — the design audits (layout, 2026-12-12) |
| [versions/](versions/) | [the versions](versions/README.md): none yet; created on the owner's word |

**Origin.** Created on 2026-12-10 by trennity's TR-700, after Poxi's hub (`/home/mush/projects/poxi`, its
`tasks/README.md`) cut to one repository. Where this hub and Poxi's differ, this hub wins for the car service.

# Index

One line per document of this folder level, with what to read it for. A new document is indexed in the `README.md` of
its own folder, in the same commit. Task folders are not indexed: a ticket is found by its id
(`ls -d program/tasks/*/AS-<nnn> program/backlog/AS-<nnn>`).

- [analysis/README.md](analysis/README.md): the pages' analyses, one folder a page. **Read** before planning a change of a page.
- [pages-process.md](pages-process.md): the phases every new page passes, each approved by the owner (D-AS-1). **Read** before planning a page.
- [decisions.md](decisions.md): the owner's decisions `D-AS-<n>`, verbatim (the earlier ones are trennity's D-PX-961…976).
- [tasks/README.md](tasks/README.md): the protocol — the cycle, the task file, the ticket's header, its working folder, the tests, the review, the ledger, landing. **Read** at the start of every chat.
- [backlog/BACKLOG.md](backlog/BACKLOG.md): the open backlog rows (`B-`), not approved.
- [design/behaviours.md](design/behaviours.md): the behaviours and motion law of every block (AS-001, D-PX-974) — the tokens, the «never» list, B-<BLOCK>-<n> rules by block, HTML element and warehouse block, the kit map. **Read** before every front change; the review checks it.
- [review/README.md](review/README.md): the review rules. **Give** it to the reviewer at a ticket's Review item.
- [versions/README.md](versions/README.md): how versions are written (none yet).
