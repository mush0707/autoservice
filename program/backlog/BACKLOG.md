# Backlog

Ideas and bugs found along the way, not approved: one row each, with its reason and, when it has one, its trigger (when
it happens, do the fix). A ticket with no version yet is a folder `backlog/AS-<nnn>/` beside this file. A row closed by
a ticket moves to `backlog/closed/<YYYY-MM>.md` with the ticket's id.

| Id | What | Why | Found by | Trigger |
|---|---|---|---|---|
| B-01 | Vitest for `useUnsavedGuard`'s kept drafts (`draftKey` / `takeDraft`) and TTree's keyboard path; one component test with real (unstubbed) transitions | AS-001's review (#19): the main paths are tested, these are not | AS-001 | the first page that passes `draftKey`, or TR-703's place tree |
