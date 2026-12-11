# Backlog

Ideas and bugs found along the way, not approved: one row each, with its reason and, when it has one, its trigger (when
it happens, do the fix). A ticket with no version yet is a folder `backlog/AS-<nnn>/` beside this file. A row closed by
a ticket moves to `backlog/closed/<YYYY-MM>.md` with the ticket's id.

| Id | What | Why | Found by | Trigger |
|---|---|---|---|---|
| B-01 | Vitest for `useUnsavedGuard`'s kept drafts (`draftKey` / `takeDraft`) and TTree's keyboard path; one component test with real (unstubbed) transitions | AS-001's review (#19): the main paths are tested, these are not | AS-001 | the first page that passes `draftKey`, or TR-703's place tree |
| B-001 | Lock the cell / rack / row (and the description) in `StockService::put` and in the switch-off and delete checks | A put racing a switch-off can leave stock in a switched-off place; one admin today, so it cannot happen yet | AS-002 review | a second warehouse person or role |
| B-002 | The code-per-brand rule held by the database (or a lock), not only by `PartService::syncCodes` | Two people saving the same new code at once could both pass the check | AS-002 review | the same as B-001 |
| B-003 | Paginate the low-stock list (`Warehouse/LowStock`) | It is every part below its minimum, unpaginated; small while minimums are set by hand | AS-002 review | more than ~200 parts below their minimum |
| B-004 | The parts' first-run empty state when every part is archived: send a count of all parts (with archived) so the «Ակտիվ / Արխիվ» switch stays | Today the page reads «Պահեստամասեր դեռ չկան» with no bar, and the archive is reachable only by `?archived=1` | AS-003 review | the first time all parts are archived, or a stock count page |
| B-005 | Vitest for `useVisitState` / `send` (a dead network rejects, a window's POST keeps Inertia's own error) and for SectionNav's save sequence (rename, new kind, reorder, retry) | The pure parts are tested (`kindsOrder`), the router wiring is not | AS-003 review | the next change of either file |
| B-006 | `PageController`'s class and `section()` docblocks: say «orders, service, clients» (the warehouse has its own pages since AS-003) | The comments name four sections; `routes/web.php` serves three, and `Section.vue`'s prop now says three (AS-004) | AS-004 review | the next change of `PageController` |
| B-007 | When two suppliers' active orders share a normalised number, pick the order whose lines hold the row's code instead of refusing the file as «two suppliers» | `InvoiceMatcher::match` refuses a valid file; the numbers are long contract numbers, so a clash is unlikely | AS-008 review | the first real file refused for this reason |
| B-009 | `WarehouseRequest::messages()`: key the size rules by type (`'gt' => ['numeric' => …]`), as `OrdersRequest` does | Laravel never reads flat `gt.numeric` / `max.string` / `min.numeric`, so those warehouse refusals show English defaults (G-UX-05) | AS-008 (the session) | the next change of `WarehouseRequest` |
| B-010 | The orders' own part search (`GET /orders/lookup/parts`, `orders.manage`) for the order's form, instead of the warehouse's `lookup/parts` (`warehouse.view`) | A person with `orders.manage` but not `warehouse.view` cannot add a line; today only the admin role exists and holds both | AS-009 (the session) | the first role that orders but does not see the warehouse |
