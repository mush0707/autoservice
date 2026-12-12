# AS-024 — decisions of the ticket session

1. **The site's car page is `/car/{id}`, not `/cars/{id}`** (2026-12-12). The management's client car page (AS-022)
   holds `GET /cars/{car}`; moving the management's addresses under `/admin` is not pre-approved (task.md → STOP). The
   list stays `/cars`. The owner's question is in the report (`AS-024-car-address`).
2. **The site is its own Inertia app** (`site.ts`, `site.blade.php`, root view per route name) — no Tabler on the site, nothing
   of the management shared (B-SITE-3).
3. **A 404 of any address no route answers is the site's** — rendered in `bootstrap/app.php`'s exception handler for a GET
   with no route; a management record's own 404 stays (B-SITE-24). A `Route::fallback` was tried first and dropped: it
   turned a wrong method on a known address (`GET /logout`) into 404 instead of 405.
4. **The star's mark is the logo's «M»** — its first slanted stroke red, the rest navy, no other letter (D-AS-52 as corrected
   by the planner's message), a vector (`MMark.vue`); the trail's paths are the design's own (`emblemTrails.ts`).
5. **The design's newest frames still show the «ABC MOTORS» wordmark and the slider's arrows at the sides**: the mark follows
   D-AS-52; the arrows moved beside the dots, where they do not meet the emblem (the breakage measurement).
6. **The chat's texts live in the i18n** (`site.bot.*`), the mock answering in the visitor's language as the server will.
