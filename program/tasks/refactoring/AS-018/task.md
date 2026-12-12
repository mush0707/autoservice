# AS-018 — the sidebar's current item filled blue (D-AS-33, G-UX-27)

| Field | Value |
|---|---|
| Type / version | refactoring · Unassigned |
| Branch | `as-018` from `main` **after AS-016 has landed** in `/home/mush/projects/.work/as-018/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / medium; say in the first answer which model the chat runs on |
| Complexity | 1 — one style and the law |
| Depth | `light` — `resources/css/app.css`, `law.test.ts`, `npm run build`; shots of the sidebar (1440) and the phone menu (390), light and dark |
| Needs | AS-016 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `trennity/design/rules.md` G-UX-27, G-UX-26; `program/design/behaviours.md` § 0, § 6 (B-NAV-3), § 18; `resources/css/app.css:597-602` |
| Pre-approved | `resources/css/app.css` (the sidebar's and the phone menu's active item, with Tabler's variables only); `program/design/behaviours.md` B-NAV-3 |
| Not pre-approved | anything else (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-33), on the sidebar's «Պատվերներ» active on a faint tint: «շատ հին ու նամշած է այս ակտիվի
սթայլինգը»; chose «Լցված կապույտ» — the primary's background, white text and icon, rounded corners.

## Task
The active item (`.tb-sidebar .nav-item.active > .nav-link`, and the same item in the phone / tablet menu) stands on
`var(--tblr-primary)`, its text and icon `var(--tblr-primary-fg)` (white), weight 600, the kit's radius; hover on it
keeps it (no lighter tint); the other items' hover stays the light tint. Readable in light and dark (contrast ≥ 4.5:1).
The icon column and the text keep their edge line (B-LAYOUT). B-NAV-3 amended («drawn filled, G-UX-27»).

**Acceptance (the owner clicks):** any page → the sidebar: its item filled blue, white text and icon; hover another —
a light tint; a phone (390) → ☰ — the same; the dark theme — the same.

## Items
1. The style; the law's line.
2. `npm test` (law) and `npm run build` green; the shots.
3. **Report** — with the landing block and the click-through list.

## Done when
- The current item is filled blue everywhere the menu shows; the build green; the report and the ledger on `as-018`.
