# AS-004 — review

## Review 2026-12-11 (reviewer subagent, opus)

Base `bb0d0fb`, the diff to `11bbc50` + the shots `ceb3f4b`; instructions [program/review/README.md](../../../review/README.md).
4 findings: 0 high, 0 medium, 2 low, 2 nit. Nothing blocked the ticket.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. The section page's empty state now has no action; B-STATE-1, -2 («its one action», G-UX-14) are not cited as not applying (the ticket names B-STATE-4, -5, which are the skeleton's rules) | `resources/js/Pages/Section.vue`, the docblock | **Fix**: the comment says it is not a list's first-run state, so B-STATE-1, -2 do not reach it, and names D-AS-2; the wrong ids in the frozen `task.md` are noted in the report | `d906d97` |
| 2a. `Section.vue`'s prop still allows `'warehouse'`; only orders, service, clients are served by it | `resources/js/Pages/Section.vue`, `defineProps` | **Fix**: `'warehouse'` dropped | `d906d97` |
| 3. `visits.visit` is no longer read by any test | `resources/js/__tests__/smoke.test.ts` | **Fix**: the section and Home tests assert that rendering visits nothing | `d906d97` |
| 4. Home is checked in HY only | `resources/js/__tests__/smoke.test.ts` | **Fix**: Home is checked in HY and EN | `d906d97` |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 2b. `PageController`'s docblocks still name «warehouse» among the sections without screens | `app/Http/Controllers/PageController.php`, the class and `section()` | **Deferred**: real, a comment only; the file is outside the ticket's Pre-approved list | BACKLOG B-006 — the next change of `PageController` |

Two lines added to the review's § Check (`program/review/README.md`): a fact corrected in one description is corrected in
its other copies; an empty state with no action names why.
