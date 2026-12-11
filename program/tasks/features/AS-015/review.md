# AS-015 — review

## Review 2026-12-12 (reviewer subagent, opus)

Base `1e0f5ee`, the diff up to `0797de8`. Six findings, plus one note on a comment's rule id.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. Enter typed while a query loads picks the first of the latest (a scanner's «ABC123⏎» within the debounce) | `resources/js/ui/logic/autocomplete.ts`, `search()` / `current()` | Fix: real. Before this change an empty field had no rows, so the cursor was -1. Now the cursor resets on every new query; Vitest «Enter typed before the answer». | `87fb2d7` |
| 2. `useOutside` on `shown` lost the chosen label's return on an outside press, Tab or Escape when the list was open but not drawn (the cell field, `minChars` 1, text cleared) | `resources/js/ui/TAutocomplete.vue`, `useOutside`, `onKey` | Fix: real regression outside the two fields. The close is back on `open`; an empty field with nothing to offer now closes itself (`run`), so no layer is left to take Escape. Vitest «under `minChars` … the chosen label comes back». | `87fb2d7` |
| 3. The order form regrouped the latest (the pickable first), so they were not newest first | `resources/js/Pages/Orders/Form.vue`, `partSource` | Fix: the latest keep their order; a search still regroups. | `87fb2d7` |
| 5. An empty field showed «Բեռնվում է» for a moment before its first answer, or before nothing | `resources/js/ui/logic/autocomplete.ts`, `shown` | Fix: the first answer of an empty field is awaited unseen. Vitest «no «Բեռնվում է» flash». | `87fb2d7` |
| 6. `greatest(...) desc` puts a NULL first; the `coalesce` is redundant | `app/Warehouse/Library/PartSearch.php`, `latest()` | Fix: `desc nulls last`, no `coalesce`. | `87fb2d7` |
| Note: the comment cited B-AUTO-2 for Escape | `resources/js/ui/TAutocomplete.vue` | Fix: the comment went with finding 2; the logic's comment cites B-AUTO-2, -7. | `87fb2d7` |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 4. «Last touch» is `stock.updated_at`: a recount or a move also lifts a part; the ticket says «last entry» | `app/Warehouse/Library/PartSearch.php`, `latest()` | Real, written in `decisions.md`. Entries only would need a column, which is a migration and not pre-approved. The owner's words («վերջին 10 ամենաթարմը») hold either way. | BACKLOG B-019: the owner says a recount or a move must not lift a part |

Two new kinds of finding went into `review/README.md` § Check: a stale row picked before the answer, and a popover's
close tied to whether it is drawn.
