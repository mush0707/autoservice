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
