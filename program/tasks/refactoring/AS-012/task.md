# AS-012 — the interface's alignment and spacing, fixed by a layout law (D-AS-19)

| Field | Value |
|---|---|
| Type / version | refactoring · Unassigned |
| Branch | `as-012` from `main` in `/home/mush/projects/.work/as-012/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 5 — the layout, the shell and the kit's shared ground; a new law section; every page touched by the tokens |
| Depth | `wide` — `AppLayout.vue`, `AccountMenu.vue`, `app.css`, the kit: `php artisan test` and `npm test` whole, `npm run build`, the reviewer, shots of every page at 1440 / 768 / 390, light and dark |
| Needs | AS-001…AS-011 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; **`program/design/audits/layout-2026-12-12.md` (the findings L1–L11 — L12 kept by D-AS-21 — and the laws 1–11: the source of truth)**; the before-shots `data/before-*.png` (with `before-breadcrumb-1000.png`); `program/design/behaviours.md` § 0, § 1, § 6 (B-PAGE, B-HEADER, B-NAV), § 11 (B-LAYER, B-MODAL), § 16, § 17; `trennity/design/rules.md` G-UX-01…23, PX-18, PX-22…25 |
| Pre-approved | `resources/css/app.css` (spacing and gutter tokens, the fixes); `resources/js/Layouts/{AppLayout,AccountMenu,PageHeader}.vue`; `resources/js/ui/**` (the kit's components moved onto the tokens: insets, heights, popovers); every page's `.vue` only to replace an inline `px` spacing by a token or class; `resources/js/ui/__tests__/law.test.ts` (the scale check); `program/design/behaviours.md` (a new section «Layout», B-LAYOUT-1…n, § 0's tokens, § 17); **a rule in `trennity/design/rules.md`** (G-UX-24, the one-edge-line law, committed there with `git add` + `git commit --only`); the skills `design:design-critique` and `design:accessibility-review` on the after-shots; Vitest; `README.md` |
| Not pre-approved | a new dependency; a change of a page's structure or content (only its edges and spacing); a colour, a duration or an easing token (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-19), on a screenshot of the phone menu: «առանձին թասկ բացիր որտեղ նմանատիպ ինտերֆեյսային ոչ
համապատասխանությունները՝ ստանդարտ օրենքներով կֆիքսվեն … ֊ header - body - footer` կոնտենտի դիրքը նույն վերտիկալ գծով ֊
բլոկի մեջ եղած բլոկի պադդինգ-ների ճշգրտում (account dropdown cta button in header) ... եվ այս ոճի մեջ ինչ օրենքներ որ կարող
ես նախատեսել · օգտագործիր սրա համար նախետսված skill-երը».

## Task
- **The law first:** a new section «Layout» in `behaviours.md` with the audit's laws 1–10 as B-LAYOUT rules (each with its
  value, its widths, its reason, its «never»), the spacing and gutter tokens in § 0, and the rule G-UX-24 in
  `trennity/design/rules.md`. `law.test.ts` checks the tokens and fails on a spacing value off the scale in `app.css` /
  the kit.
- **The fixes, L1–L12:** L11 the breadcrumb on one line (law 11) and the header's actions wrapping under the title; L12 is kept (D-AS-21: PX-24's main filled beside a bordered one — not a defect); the account menu (L1 «Ելք» always visible — a sticky foot, the menu's max height; L2 one inset;
  L3 aligned to its trigger); the phone / tablet menu and the top bar (L4 one edge line, L5 icons at every width, L7 one
  control height, law 10 symmetric bar); the desktop sidebar (L6); the filter panel's nested inset (L8) and every other
  block-in-a-block the session finds; the page gutter (L9); the spacing values (L10) onto the scale.
- **The skills:** after the fixes, run `design:design-critique` on the after-shots (the phone menu, the account menu, the
  warehouse, an order's page) and `design:accessibility-review` on the shell. List their findings in the report: fixed
  here when they are layout, BACKLOG rows otherwise.

**Acceptance (the owner clicks):** on a phone (390) and a tablet (768) the menu's ✕, logo, items and the page below start
on one line; the account menu shows «Ելք» without scrolling, all its rows on one inset, its edge under its button; the
filter panel's search is not double-indented; the same at 1440 in the sidebar; nothing else of a page moved but its edges.

## Project
The audit `program/design/audits/layout-2026-12-12.md`. Behaviour rules it touches: B-PAGE-*, B-HEADER-*, B-NAV-*,
B-LAYER-*, B-MODAL-*, B-NEVER-*, B-ARCH-*, and the new B-LAYOUT-*. Design rules: G-UX-03, -19, PX-18, PX-22, and the new
G-UX-24. No tables.

## Engineering
### Done — what exists
- `resources/js/Layouts/AppLayout.vue:46-91` — the sidebar, the toggler, the brand, the compact account, the menu (`nav-link-icon d-md-none d-lg-inline-block` — L5)
- `resources/js/Layouts/AccountMenu.vue:51-88` — the menu: `px-3` blocks (16 px), the `dropdown-item` «Ելք» (12 px) — L1, L2
- `resources/css/app.css` — 928 lines, no spacing tokens; the values listed in the audit's L10
- `resources/js/ui/__tests__/law.test.ts` — the law's ids and tokens check

### Planned
- Tokens `--space-1…8`, `--page-gutter`; the fixes; the law and its test; shots `data/after-<page>-<width>-<theme>.png` (Home, Պահեստ, an order's page, the menu open, the account menu open).

## Items
1. The law: section «Layout», B-LAYOUT-1…n (laws 1–11), tokens, G-UX-24; `law.test.ts` with the scale check.
2. The shell: the top bar, the menu, the sidebar, the account menu (L1–L7).
3. The kit and the pages: nested insets, the gutter, the spacing scale (L8–L10).
4. The skills: `design:design-critique` and `design:accessibility-review` on the after-shots; their findings triaged.
5. The three test commands green; the shots.
6. **Docs** — `README.md` if it names the layout; `behaviours.md` § 17.
7. **Review** — the reviewer (depth `wide`).
8. **Report** — the before / after of L1–L10, the skills' findings, the landing block and the click-through list.

## Done when
- L1–L11 fixed and shown before / after; the layout law in `behaviours.md` and G-UX-24 in the rules; no spacing value off
  the scale; the three commands green; the report, the review and the ledger written on `as-012`.
