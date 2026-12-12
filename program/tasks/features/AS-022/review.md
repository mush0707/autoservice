# AS-022 — review

## Review 2026-12-12 (reviewer subagent per program/review/README.md, opus)

Base `9f67e32`, head `891de3a`. 17 findings: 14 fixed, 1 deferred, 1 kept as is, 1 to the owner.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. S8's line writes cancel each other (Inertia's sync visits are interruptible): a price on blur lost to a remove, a stepper's PUT to a step | `service/WorksCard.vue`, `service/PartsCard.vue` (`send`, `setQty`, `remove`, the adds), `Pages/Service/Show.vue` (`step`) | Fix: every line write and the step go `async: true` (the non-interruptible stream) | the review's fixes commit |
| 2. S2 offers «+ Նոր հաճախորդ» / «+ Նոր մեքենա» without `clients.manage` (403) | `Pages/Service/New.vue` | Fix: hidden without the key, one line says why | same |
| 3. Links to work orders / the service list shown without `service.view` | `clients/WorkOrdersTable.vue`, `Pages/Clients/Show.vue` (side card), `Pages/Service/New.vue` (crumb, «Չեղարկել») | Fix: plain text / not pressable; S2's «Չեղարկել» goes back | same |
| 4. S2's `client_id` refusal on no drawn field once a client is picked | `Pages/Service/New.vue` | Fix: drawn under the picked client | same |
| 6. The client picker showed an older query's rows; `clear()` let a late answer in | `clients/useClientOptions.ts` | Fix: only the answer to the field's text; `clear()` drops the late one; Vitest `clientOptions.test.ts` | same |
| 7. The filter counts ignored the search and the other filters | `Clients\PageController::counts`, `Service\PageController::counts` | Fix: counted under the search and the other filters; feature tests | same |
| 8. The stepper's last press lost on leaving; an empty / 0 quantity silent | `service/PartsCard.vue` (`setQty`) | Fix: a pending value is sent on unmount; empty / 0 said under the stepper | same |
| 9. Typed numbers lost their non-digits silently («45,5» → 455) | `Pages/Service/New.vue` (mileage), `clients/CarFields.vue` (year, mileage) | Fix: `v-digits` (B-FIELD-8) — a wrong character is refused and said | same |
| 10. S2 dirty on arrival from C3 / C6 | `Pages/Service/New.vue` (`dirty`) | Fix: measured against the first values (B-FORM-8) | same |
| 11. `autofocus` on S2's search on load | `Pages/Service/New.vue` | Fix: removed (B-FORM-3) | same |
| 12. C1 hid «Արխիվ N» when every client was archived | `Pages/Clients/Index.vue` (`firstEmpty`) | Fix: first-empty only with nobody archived | same |
| 13. A new work / group in S9 never lit | `service/LibraryModal.vue` (`done`) | Fix: lit by the answer's id | same |
| 14. A new company came back to C5 as a person | `clients/ClientPanel.vue` (`saved`), `Pages/{Clients,Cars}/Show.vue` | Fix: `saved` carries the kind and the phone | same |
| 16. README.md, program/README.md and two docblocks stale | `README.md`, `program/README.md`, `Service\PageController` | Fix: the pages, `/service/new`, the new props | same |
| 17 (part). `library` and `counts` computed on every partial reload; a duplicated eslint comment | `Service\PageController`, `Clients\PageController`, `test/helpers.ts` | Fix: lazy closures; the comment once | same |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 5. S2's client search, S3's work search, C5's owner list are inline lists, not `TAutocomplete` (no arrow cursor, no Escape, no height cap) | `Pages/Service/New.vue`, `service/WorksCard.vue`, `clients/OwnerModal.vue` | Real; the design draws them as lists in place and moving them onto the kit's autocomplete is a kit change of its own | B-030 — AS-023 (its sale window has the same picker) |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 15. C3's archive confirm is a `TModal`, not `TConfirmDialog` | `Pages/Clients/Show.vue` | Archiving is reversible (B-CONFIRM-1): `TConfirmDialog` draws the danger look and a danger verb, which would misname it; the window is the kit's `TModal` with its safe answer focused and the server's refusal in it | — |

### Owner

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 17 (part). A new route `GET /service/new` — the ticket's Not pre-approved names «the server beyond props shaping» | `routes/web.php`, `Service\PageController::create` | The design draws S2 as a page with an address; the route only shapes props (decisions.md 1). The owner's word before landing | `AS-022-new-route` in report.md |
