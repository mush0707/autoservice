# AS-004 — the UI kit taken out of the pages (D-AS-2)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-004` from `main` (`8436e04` or later) in `/home/mush/projects/.work/as-004/wt`. Never push. Never `git stash`. |
| Model / effort | opus / medium; say in the first answer which model the chat runs on |
| Complexity | 2 — links and texts in the shell and two pages, with their tests |
| Depth | `wide` — `resources/js/Layouts/AppLayout.vue` (the layout) changes: `php artisan test` and `npm test` whole, `npm run build`, the reviewer, shots of the touched pages |
| Needs | AS-001 (the kit and `/ui`), AS-003 (the shell) — both on `main` (`889cb18`) |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `program/design/behaviours.md` § 0, § 1 and § 17 (the kit map, its line on `/ui`); the files below |
| Pre-approved | `resources/js/Layouts/AppLayout.vue`, `resources/js/Layouts/nav.ts`, `resources/js/Pages/Home.vue`, `resources/js/Pages/Section.vue`, `resources/js/i18n/{hy,en}.ts`, `resources/js/__tests__/smoke.test.ts`, `tests/Feature/*` where they assert the links, `README.md` and `program/README.md` lines on `/ui`, `program/design/behaviours.md` § 17's line on `/ui` |
| Not pre-approved | deleting the route `/ui`, its permission `ui.view`, `Pages/UiKit.vue` or `resources/js/kit/` (D-AS-2 keeps the address); a new dependency, route, permission, design token (→ STOP) |

## Request
The owner, 2026-12-11 (D-AS-2): «ui-kit-ը հանիր էջերից».

The planner's reading (his correction wins): no link to the kit on any page — the sidebar's bottom item «UI kit», Home's
button «Բացել UI kit-ը», a section's empty page's button «Բացել UI kit-ը» — and no text that points to it («Հիմա պատրաստ
է միայն UI kit-ը»). The address `/ui` stays as it is, behind `ui.view`, reached only by typing it (the build and the
review look at the kit there; the law's § 17 names it).

## Task
- **The sidebar** (`AppLayout.vue`): the bottom item «UI kit» (`KIT` in `nav.ts`) goes; the five sections stay as they are.
  On `/ui` itself no sidebar item is lit (none matches) — fine.
- **Home** (`Home.vue`): the button «Բացել UI kit-ը» goes; the card keeps its text.
- **A section's empty page** (`Section.vue`, Պատվերներ · Տեխսպասարկում · Հաճախորդներ): the button goes; the empty state
  reads «Այս բաժինը դեռ պատրաստ չէ» and «Այստեղ կլինեն «{name}» բաժնի էջերը։» (EN: «The pages of «{name}» will be here.»),
  without «For now only the UI kit is ready».
- **Texts**: `page.openKit` and `nav.kit` removed from `hy.ts` / `en.ts` if nothing else uses them; `page.soonText`
  rewritten as above. `kit.*` (the `/ui` page's own texts) stay.
- **Tests**: the smoke test's sidebar list is the five sections (no «UI kit»); the section page's test asserts no button
  leads to `/ui`; Home has no such button; `/ui` still answers `UiKit` for `ui.view` (`PagesTest`) — unchanged.
- **Docs**: `README.md` (its run line «→ /ui (the kit)» says the kit is at `/ui` by address only), `program/README.md`'s
  pages table row «UI kit» (route kept, «no link on the pages, D-AS-2»), `behaviours.md` § 17's line if it says the page
  is reached from the menu.

**Acceptance (the owner clicks):** the sidebar at 1440 and on a phone (390) — five items, no «UI kit»; Home — no kit
button; Պատվերներ — the empty page with no button; http://127.0.0.1:8000/ui typed by hand still opens the kit.

**Out of scope:** removing `/ui` or the kit; anything in the warehouse.

## Project
Behaviour rules it touches: B-NAV-1…6 (the sidebar) and B-STATE-4, -5 (an empty state, here with no action) as
`program/design/behaviours.md` names them — read their blocks; nothing new in the law unless a rule there names the kit
link (then amend it, B-ARCH-6). Design rules: G-UX-01 (`trennity/design/rules.md`). No tables.

## Engineering
### Done — what exists
- `resources/js/Layouts/nav.ts:13` — `KIT = { to: '/ui', key: 'nav.kit', permission: 'ui.view' }`
- `resources/js/Layouts/AppLayout.vue:79-86` — the kit's `<ul>` at the sidebar's bottom (`IconComponents` import with it)
- `resources/js/Pages/Home.vue:17`, `resources/js/Pages/Section.vue:22` — the buttons `router.visit('/ui')`
- `resources/js/i18n/hy.ts:10,22,23`, `en.ts:12,24,25` — `nav.kit`, `page.soonText`, `page.openKit`
- `resources/js/__tests__/smoke.test.ts:76-81,111-118` — the asserts on the kit link and the section's button
- `routes/web.php:24`, `config/permissions.php:18`, `tests/Feature/{PagesTest,LoginTest,AccessSyncTest}.php` — `/ui` and `ui.view` (stay)

### Planned
No route, permission, migration or new component. The edits above, their tests, the docs.

## Sources
- `resources/js/Layouts/{nav.ts,AppLayout.vue}`, `resources/js/Pages/{Home,Section}.vue`, `resources/js/i18n/{hy,en}.ts`,
  `resources/js/__tests__/smoke.test.ts`, `routes/web.php`, `README.md`, `program/README.md`

## Items
1. The sidebar: the kit item out (`AppLayout.vue`, `nav.ts`).
2. Home and the section's empty page: the buttons out, the texts rewritten (HY / EN).
3. The tests (smoke test, any feature test asserting the link); `php artisan test`, `npm test`, `npm run build` green;
   shots `data/<width>-<theme>.png` of Home and Պատվերներ at 1440 / 768 / 390, light and dark.
4. **Docs** — `README.md`, `program/README.md`, `behaviours.md` § 17 if needed.
5. **Review** — the reviewer (depth `wide`).
6. **Report** — with the landing block and the click-through list.

## Done when
- No page shows a link or a text that leads to the kit; `/ui` typed by hand still opens it.
- The three test commands green; the report, the review and the ledger written on `as-004`.
