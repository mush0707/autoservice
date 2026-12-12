# AS-024 — the public site (landing) on mocks: the pages and the assistant's chat, data through axios (D-AS-48)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-024` from `main` in `/home/mush/projects/.work/as-024/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 5 — a new public front with its own look, two languages, the entrance animation, the chat |
| Depth | `wide` |
| Needs | — |
| Read only | `program/analysis/landing/` (README, db.md, **scenarios.md** — the spec), the design artifact https://claude.ai/artifact/KM9GrxNszuLdTK8go5Xo96 (made from a type: `list_files` then `read_file` with the artifact tools; its pages 16 and 18 hold the entrance and the emblem), the prompts `trennity/design/prompts/design-prompt-autoservice-landing*.md` (the first and fix1…fix10, the last word wins), the assets `trennity/analysis/landing-character/assets/` (`light/L0-start-cold.png`, `light/L3-end-red-core.png`, `abcmotors-logo.png`, `owner/star-centre-cm-part.png`), the decisions D-AS-38, -40, -44…-48 and trennity's D-PX-983…998. `trennity/` = `/home/mush/projects/zipup-board/trennity/` |
| Pre-approved | `routes/web.php`: `/` (and `/ru/...`) the public site's pages, no login; the management's home moves from `/` to `/admin` and the login lands there (every other management address unchanged); `resources/js/Pages/Site/**`, `resources/js/site/**` (its components, its api layer, its fixtures), a site layout separate from `AppLayout`; `resources/css/site.css` — the design's own look (abcmotors' colours, Montserrat + Noto Sans Armenian, the pills): **the site's raw colours live there**, as `app.css` holds the app's (CLAUDE.md rule 3's exception for the site); `axios` as a dependency; `ru` in vue-i18n for the site's texts (`resources/js/i18n/ru.ts`, the site's keys in `hy.ts` too); the site's assets copied under `public/site/` (the star frames, the «M» mark as an SVG drawn from the logo (D-AS-52)); behaviours.md amended with the site's blocks (B-SITE-…, the entrance's 2 200 ms timeline as its own tokens, B-ARCH-6) |
| Not pre-approved | any migration, model or table; any management screen (M1–M4); a real model call; the management's other addresses moving under `/admin` (→ STOP) |

## Task
Build the public site to the design, scenario by scenario of `scenarios.md`, **every piece of data from
`resources/js/site/api/`**: one axios instance whose functions (`cars.list(filters)`, `cars.get(id)`, `parts.list`,
`parts.get`, `services.list`, `settings.get`, `requests.create`, `chat.send(conversation, message)` …) are the
contract the server will answer later; now a mock adapter answers them from fixtures (6–8 Changan / Deepal / Nevo cars
with specs, 20 parts in and out of stock with prices, the services from the library's seed, the settings' placeholders
«XYZ Motors», `+374 XX XXX XXX`), with a short delay and a switch to make any call fail (to draw the error states). The
shapes follow db.md and the six (a) answers (Russian falls back to Armenian, car specs as columns + a table, day +
morning / afternoon, the installation without a price, pick-up only, one «7–14 օր» setting).

- **P1** Home with the entrance (correction 9's timeline, the «M» mark — its red slanted first stroke and the navy rest, no C, no other letter (D-AS-52; not «CM»), once per visit, reduced motion → the
  end state), the car search bubble (selects only), the blocks, the assistant's scroll glide and its one line per
  block; **P1m** the phone opening as a chat with «Դիտել կայքը» (D-AS-38); **P2–P11** as scenarios.md.
- **The chat A1–A8** scripted: the purpose question, a car path, a part path (the fields card → found / pre-order →
  P9's steps → H-0001), a booking, the three misses → the WhatsApp card with the composed `wa.me` text, the cap's card,
  the limits; the voice button disabled «Շուտով».
- HY + RU (`/ru/...`), light / dark, 1440 / 768 / 390.

**Nothing broken (D-AS-39, G-UX-30):** every screen measured at 1440, 768, 390, light and dark, HY and RU, for touching,
overlapping, cut or self-wrapping controls before the report.

**Acceptance (the owner clicks):** `/` — the entrance plays once, the search finds cars; a car → test drive request →
H-…; Պահեստամասեր → a part → «Պատվիրել» with the installation → H-…; the chat: «Պահեստամաս» → the fields → found →
the request; three misses → WhatsApp; РУС; a phone width opens as the chat; `/login` → `/admin`.

## Items
1. The api layer, its mocks and fixtures, with Vitest for the adapter and the chat's script.
2. The site's layout, look and pages; the entrance; the chat.
3. The law's B-SITE rules and tokens; `law.test.ts` green.
4. `npm test`, `php artisan test` (the routes' test for `/` public and `/admin`), `npm run build` green; the breakage measurement.
5. **Review** — the reviewer (`wide`).
6. **Report** — with the landing block and the click-through list.
