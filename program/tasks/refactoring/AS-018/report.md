# AS-018 — report (2026-12-12)

The menu's current item is now filled: it stands on the theme's blue, its text and icon white, weight 600, rounded as
the kit's controls (D-AS-33, G-UX-27). It is the same in the desktop sidebar and in the phone / tablet menu, and in
the light and the dark theme. Hover and press on it keep the fill; the other items' hover stays the light tint. The
law's **B-NAV-3** is amended to say so.

The session ran on **Opus 5.5**; the ticket names sonnet / medium. It worked on branch `as-018` in
`/home/mush/projects/.work/as-018/wt`, from `main` at `0017108` (AS-016 already landed, `8f3c80e`).

| Commit | What |
|---|---|
| `1ada32c` | the active item's style in `app.css`; B-NAV-3 amended; the shots |
| this report's commit | the report and the ledger |

## What was done

1. **The style** (`resources/css/app.css`, the shell block). The old rule (the faint `--tblr-primary-lt` tint, blue
   text) is replaced by one rule on `.tb-sidebar.navbar #sidebar-menu .navbar-nav .nav-item.active > .nav-link`:
   - `background-color: var(--tblr-primary)`, `color: var(--tblr-primary-fg)`, the icon by
     `--tblr-nav-link-icon-color: currentColor`, `font-weight: 600`, `border-radius: var(--tblr-border-radius)`.
     Tabler's variables only; no raw colour, no new token.
   - The same rule covers `:hover`, `:focus`, `.is-pressed` and `.is-chosen`, so neither the row hover tint nor the
     press tint of `v-press.tint` (which is `!important` in `motion.css`) washes the fill out. The background carries
     `!important` for that reason only.
   - The selector goes through `#sidebar-menu`, like the B-LAYOUT-2 rule below it. Without it Tabler's own active rule
     (`.navbar-vertical[class*=navbar-expand] …`) won on weight: the old rule asked for 600 and the page showed 500.
   - Padding and the negative margin are untouched, so the icon and the text stay on the edge line (B-LAYOUT-2).
2. **The law.** `program/design/behaviours.md` B-NAV-3: «drawn filled (G-UX-27) and marked `aria-current` …; hover and
   press keep the fill, the other items' hover stays the light row tint; the same in the sidebar and the phone /
   tablet menu». *(amended AS-018)*.

## Tests

- `npx vitest run resources/js/ui/__tests__/law.test.ts`: 8 passed (before and after the specificity fix).
- `npm run build` (vue-tsc + vite): clean.
- No PHP changed (depth `light`), so the PHP tests were not run.
- Shots in `data/`, taken with Playwright on the system Chrome against the worktree's server on :8618 and the shared
  `autoservice_dev` database, read only. Each is the orders page with another item under the mouse:
  `1440-light.png`, `1440-dark.png` (the sidebar), `390-light.png`, `390-dark.png` (the ☰ menu open).
  Measured on each of the four, by `getComputedStyle`:
  - the current item «Պատվերներ»: background `oklch(0.546 0.1724 254.2)` (rgb 6 111 209), text and icon
    `oklch(0.9851 0 0)` (rgb 250 250 250), weight 600, radius 6 px;
  - the hovered other item: the 5 % primary row tint;
  - contrast of the text on the fill: **4.79 : 1** (≥ 4.5), the same in the dark theme (Tabler keeps one primary).

## Review

None: the depth is `light` (one style and the law's line), which names no reviewer.

## Deviations

- **The model.** The session ran on Opus 5.5, not sonnet.
- **`!important` on the background.** The press tint it must beat is itself `!important` (`motion.css`, outside the
  ticket's files); scoped to the active nav item only.

## For the owner

Ինչ փոխվեց
- Ձախ ընտրացանկ — ընթացիկ բաժինը (օր․՝ «Պատվերներ») լցված կապույտ է, տեքստն ու պատկերակը՝ սպիտակ, թավ (առաջ՝ գունատ բաց կապույտ ֆոն)
- Ձախ ընտրացանկ — մկնիկը մյուս կետերի վրա՝ բաց երանգ, ընթացիկ կետը մկնիկի տակ մնում է լցված կապույտ
- Հեռախոսի ☰ ընտրացանկ — նույնը՝ ընթացիկ կետը լցված կապույտ
- Մուգ թեմա — նույն կապույտ ու սպիտակ, կարդացվում է նույնքան լավ

Landing. I ran the dry run myself: `git merge --no-ff --no-commit as-018` in a throwaway worktree of `main` at
`0017108` came out **clean**, and I removed that worktree afterwards. The planner lands it, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-018
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-018/wt
git -C /home/mush/projects/autoservice branch -d as-018
rm -rf /home/mush/projects/.work/as-018
cd /home/mush/projects/autoservice && npm run build   # no migration, no PHP change
```

The click-through list:

```zipup-checks
ticket: AS-018
list: the menu's current item filled blue
where: http://127.0.0.1:8000 after the landing — 1440, then a phone (390) in the browser's device mode
- any page › the sidebar | its item filled blue, white text and icon, rounded
- the sidebar › hover another item | a light tint, clearly not the blue of the current one
- the sidebar › hover the current item | it stays filled blue
- a phone (390) › ☰ | the current item filled blue, the same as on the desktop
- the account menu › the dark theme › the sidebar and ☰ | the same blue and white, readable
```
