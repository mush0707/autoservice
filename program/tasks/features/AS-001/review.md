# AS-001 — review

## Review 2026-12-11 (general-purpose reviewer subagent on `program/review/README.md`, opus)

Base `365756e`, the diff `365756e..34644b9`; the fixes in `ab52fe8`. 20 findings: 16 fixed, 2 fixed by an amendment of
the law (the law now says what the kit does), 2 deferred.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Commit |
|---|---|---|---|
| 1 The press was not held through the 150 ms before a navigation | `press.ts`, `navigate.ts` `pressNavigate`, `TDataTable` `open` | Fix: `holdChosen` keeps `is-chosen` until the visit; test at 149 ms | ab52fe8 |
| 2 Tab left a window while a popover was the top layer; a stale popover ate Escape | `layers.ts` `onKey`, `useOutside.ts` | Fix: Tab trapped in the uppermost window; popovers close on `focusout`; test | ab52fe8 |
| 3 A filter pressed during a search visit dropped the search (and the reverse) | `useListQuery.ts` `commit` | Fix: a pending state the next change builds on; test | ab52fe8 |
| 4 Chip ✕ focus landed on the leaving chip | `TFilterBar.vue` `remove` | Fix: the target chosen before the commit, by key; test | ab52fe8 |
| 5 Server-driven row changes faded; a refresh replaced the table by a skeleton | `TDataTable.vue` | Fix: rows fade only by the page's `motionKeys` (Web Animations); a refresh / failed refresh keeps the rows with a local note; tests | ab52fe8 |
| 6 § 17 credited the kit with rules it did not carry | `behaviours.md` § 17, `AppLayout.vue` | Fix: the map narrowed, the page's job listed; B-NAV-4 now carried (the phone menu is a popover) | ab52fe8 |
| 7 The page's other query parameters (a tab) were dropped | `useListQuery.ts`, `logic/query.ts` `ownedKeys` | Fix; test | ab52fe8 |
| 8 `release()` did not stop the guard after a save | `useUnsavedGuard.ts` | Fix: released until dirty again; test | ab52fe8 |
| 9 A prefetch opened the guard; the replay spread the old visit | `logic/dirty.ts` `leavesPage`, `useUnsavedGuard.ts` | Fix: prefetch ignored; only options replayed; test | ab52fe8 |
| 10 Escape natively cleared `type=search` | `TFilterBar.vue`, `TDataTable.vue` | Fix: `@keydown.esc.prevent` on the field | ab52fe8 |
| 11 One backdrop press closed a popover and its window | `TModal.vue`, `TSidePanel.vue` | Fix: the window closes only when it was the top layer at pointer-down | ab52fe8 |
| 12 A popover with no opener sent the focus to `main` | `layers.ts` `popLayer`, `useOutside.ts` | Fix: fallback to the trigger, then the window under it | ab52fe8 |
| 13 The page entrance replayed on Back; `both` fill kept a transform | `AppLayout.vue`, `motion.css` | Fix: no entrance after a history move; `backwards` fill; B-PAGE-7 says the header moves with the content as one group | ab52fe8 |
| 14 Script waits were literals (300, 250, 1000, 1500, autocomplete 250 ≠ the law's 200) | `TFilterBar`, `TDataTable`, `stores/toasts`, `TAutocomplete`, `TCodeText` | Fix: constants in `motion.ts`, a § 0 row, `law.test.ts` checks them and fails on a literal `setTimeout` wait | ab52fe8 |
| 15 The sheet showed a stale count while counting / after a reopen | `TFilterBar.vue` count watch | Fix | ab52fe8 |
| 16 The law contradicted itself or the kit (z-order, 44 px while pressed, B-MODAL-13, long press) | `behaviours.md`, `app.css` | Fix: touch targets drawn 46 px (`.tb-hit` 46 px) so the 0.97 press keeps ≥ 44; B-LAYER-1, B-MODAL-13, B-ROWACT-9 amended | ab52fe8 |
| 17 TTabs remounted its slot on every switch | `TTabs.vue` | Fix: `arrive()` animates without a remount | ab52fe8 |
| 18 `focusables` kept hidden controls | `layers.ts` | Fix: hidden controls dropped when a layout exists | ab52fe8 |
| 20 Dead `sameValues`; a wrong comment; «Այլ ֆիլտրեր» without arrows | `logic/query.ts`, `layers.ts`, `TFilterBar.vue` | Fix: removed; comment fixed; ↑ ↓ and the chosen item focused | ab52fe8 |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger |
|---|---|---|---|
| 19 (part) No Vitest for `useUnsavedGuard`'s drafts (`takeDraft`) and TTree's keyboard | `__tests__/` | Deferred: the composables' main paths now have tests (#3, #8, #9); drafts have no user yet | B-01 in BACKLOG: the first page that passes `draftKey`, or TR-703's place tree |
| 19 (part) Transitions are stubbed in the component tests | `test/helpers.ts` | Deferred: the one case that hid a bug (#4) now chooses by data, tested | the same row |
