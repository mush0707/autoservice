# AS-003 — review

## Review 2026-12-11 (independent reviewer subagent, Claude Opus 5.5)

26 findings on `3d7c0d9..40ad99b`; each checked against the code. Fixes in the commit after `40ad99b` (named in the ledger).

### Applied

| Finding | Where (file, symbol) | Verdict / why | Commit |
|---|---|---|---|
| 1 New kind + reorder: the order missed the new kind; a retry re-posted it | `warehouse/SectionNav.vue` `save`, `logic.ts` `kindsOrder` | Fix: the new kind keeps its id from `flash.id`; the order holds every kind; tested | review fixes |
| 2 Global error handlers silenced every window's failure; `send` could hang | `warehouse/useVisitState.ts` | Fix: only the list's own GET in flight is handled; `send` rejects on finish | review fixes |
| 3 «Տեղադրել պահեստամաս» in a cell of a switched-off rack / row; `cell_id` error drawn nowhere | `Places.vue` `cellUsable`, `PutModal.vue` | Fix | review fixes |
| 4 Server refusals only as toasts, confirms closed (B-TOAST-3) | `Part.vue` `destroy`, `Places.vue` `setActive`, `deleteDesc` | Fix: the refused window shows the server's reason | review fixes |
| 5 Small text buttons under 44 px on touch (B-NEVER-1) | `resources/css/app.css` | Fix: `.btn-sm:not(.btn-icon)` 44 px on coarse pointers | review fixes |
| 6 Price / years through `Number()` → a typo saved as 0 / dropped | `PartForm.vue`, `MakesModal.vue` | Fix: sent as typed (gaps removed), the rule answers on the field | review fixes |
| 7 «Նոր» on a row that existed | `Part.vue` `saved` | Fix: only an id not there before the window opened | review fixes |
| 8 Move: no result line, only the target lit (B-STOCK-12, -15) | `MoveModal.vue` `result`, `Part.vue` `saved` | Fix: «A: 4 → 2 · B: 0 → 2», both rows lit | review fixes |
| 9 Fields without a label for a screen reader | `TInput` / `TSelect` `ariaLabel`; `PartForm`, `MakesModal`, `Places` | Fix | review fixes |
| 10 Page opens without the 150 ms press; modified clicks taken over (B-PRESS-4, -10) | `Places.vue`, `Part.vue`, `LowStock.vue`, `PartForm.vue`, `Parts.vue` | Fix: `pressNavigate`, `keepModified` | review fixes |
| 12 A found cell's rack not revealed (tree unmounted) | `Places.vue` `openHit` | Fix (the reveal's memory in `storageKey`: kept as is — the law's B-PLACES-5 remembers open branches) | review fixes |
| 13 The import's refusal hidden after the dry run | `ImportModal.vue` | Fix: shown in every step | review fixes |
| 14 Back from a part always to the parts list | `useVisitState.ts` `rememberList`; Parts, Places, LowStock | Fix: each list remembers itself | review fixes |
| 15 `?put=1` reopened the window on reload / Back | `Part.vue` `onMounted` | Fix: replaced once used | review fixes |
| 16 Windows opened with the last window's numbers | `PutModal`, `MoveModal`, `CellsModal`, `QtyModal` | Fix: explicit defaults on open; a move starts at min(1, the place) | review fixes |
| 17 «−» on 0.5 made 1 | `logic.ts` `step` | Fix; tested | review fixes |
| 18 «Նոր նկարագիր» said for a library description | `PlacePicker` `descNew`, `PutModal` `note` | Fix | review fixes |
| 19 A kind's refusal drawn on the section's names | `SectionNav.vue` | Fix: under the kinds (a new kind's English name = the typed one: kept, in the report's deviations) | review fixes |
| 20 Signed-out text kept twice | `Login.vue` | Fix: the server's message (the pair hint after a language switch: kept as is — the alert is the server's language until the next try) | review fixes |
| 21 Rack / row header buttons could overflow at 390 | `Places.vue` | Fix: they wrap | review fixes |
| 22 Archive / unarchive sendable twice (B-NEVER-8) | `Part.vue`, `Parts.vue` | Fix: busy guard | review fixes |
| 23 Refusal counted positions as parts | `i18n` `wh.refuse.text` | Fix: «դիրք / positions» | review fixes |
| 24 Unquoted `url()` of the picture | `Part.vue` | Fix: quoted | review fixes |
| 25 Dead `?rack=`, broken comment | `Places.vue`, `AppLayout.vue` | Fix (LowStock's empty action header: kept as is — the design draws none) | review fixes |

### Deferred

| Finding | Where | Verdict / why | Trigger |
|---|---|---|---|
| 11 All parts archived → first-run state without the archive switch | `Parts.vue` `libraryEmpty` | Real, rare; needs a server count | B-004 |
| 26 Tests for `send` / `useVisitState` and the save sequence | `useVisitState.ts`, `SectionNav.vue` | The pure part (`kindsOrder`) is tested | B-005 |

Scope items the reviewer named (the CSS, `logic/email.ts`, the login's server words, `app.blade.php`'s `combined`) are in
the report's deviations.
