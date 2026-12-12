# AS-024 — review

## Review 2026-12-12 (reviewer subagent, claude-opus-5-5)

Base `1c6e2c1`, the diff of `a2febe8`; the instructions [review/README.md](../../../review/README.md). 12 findings.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Commit |
|---|---|---|---|
| 1. P9's window closed on an outside press and while sending; `busy` never emitted | `site/components/SiteModal.vue`, `PartOrder.vue`, `RequestForm.vue`, `Pages/Site/Part.vue` | Fix — no outside close for a form (B-MODAL-7); `RequestForm` → `PartOrder` → `Part.vue` emit `busy`, the window keeps open while a request is sent (B-BASE-12) | this report's commit |
| 2. The chat took a request's number on the visitor's word (`requested` action) | `site/api/mock/adapter.ts` (`/chat`, `/requests`) | Fix — the mock keeps which conversation each number was made in (`conversation_id`); a `requested` with a number not made in this conversation is refused (422). Test: «a request's number not made in this conversation is refused» | this report's commit |
| 3. P9's «Հետ» threw away the name and phone typed | `PartOrder.vue` | Fix — the summary's form is made once and kept (`v-show`) | this report's commit |
| 4. Refusals on fields the form does not draw in a mode were shown nowhere | `RequestForm.vue` (`DRAWN`, `loose`) | Fix — said in the form's alert (G-UX-05) | this report's commit |
| 5. A hover zoom on the car card; hovers sticking on touch | `resources/css/site.css` | Fix — the zoom removed; every `:hover` under `(hover: hover) and (pointer: fine)` (B-HOVER-1…3) | this report's commit |
| 6. Raw colours in `MMark.vue` | `MMark.vue`, `site.css` (`.mmark`) | Fix — the M's colours are classes in site.css (B-SITE-7) | this report's commit |
| 7. Pressables without `v-press` (reload, slider dots, the emblem, the guide's line) | `LoadView.vue`, `Pages/Site/Home.vue`, `SiteLayout.vue` | Fix | this report's commit |
| 8. The guide `aria-hidden` while typing but its buttons focusable | `SiteLayout.vue` (`.guide`) | Fix — `tabindex` follows `typing` too | this report's commit |
| 11. A «Հարցնել չաթում» press while an answer was awaited was dropped | `site/chat/store.ts` (`turn`, `startThen`) | Fix — the press waits for the turn in flight | this report's commit |
| 12. Dead code (`whatsappLink`, Part.vue's `sent`, `void locale`) | `api/mock/chat.ts`, `Pages/Site/Part.vue`, `RequestForm.vue` | Fix — removed | this report's commit |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger |
|---|---|---|---|
| 9. An Inertia visit from the management to an address no route answers would draw the site's 404 inside AppLayout; one asset version for both bundles | `bootstrap/app.php` (`withExceptions`), `resources/js/app.ts` | Real, unreachable today (no link crosses) — B-039 | the first link between the site and the management, or the server ticket |
| 10. The offline card's phone comes through the same failing read | `LoadView.vue`, `useSettings` | Real; the server will give the settings with the page (a site prop) — B-040 | the site's server ticket (M3, the settings) |
| 1 (part). A form's typed data lost by Escape / ✕ without the guard's question | `SiteModal.vue` | The kit's guard is drawn in Tabler; the site needs its own look of it — B-041 | the site's server ticket, or a visitor's complaint |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | — |
|---|---|---|---|
| 6 (part). The progress bar's colour `#dd0b14` in `site.ts` | `resources/js/site.ts` | Inertia's progress takes a JS colour, not a CSS variable; it is the site's one red | — |
