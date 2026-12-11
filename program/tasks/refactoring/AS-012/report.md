# AS-012 — report (2026-12-12)

The interface's edges and spacing now follow a written **layout law**: `program/design/behaviours.md` § 18, B-LAYOUT-1…12
(the audit's laws 1–11, plus one for a text under an avatar). § 0 gained the spacing scale `--space-1…8` (4 · 8 · 12 · 16
· 20 · 24 · 32 · 40 px) and `--page-gutter` (16 px on a phone and a tablet, 24 px on a desktop). The design rule is
**G-UX-26** in `trennity/design/rules.md`; see the deviations for why it is not G-UX-25. The audit's findings L1–L11 are
fixed. L12 is kept by D-AS-21.

The session ran on **Opus 5.5**, which is what the ticket asks for (opus / high). It worked on branch `as-012` in
`/home/mush/projects/.work/as-012/wt`, from `main` at `86a8412`. The worktree's server ran on :8012 against its own
database `autoservice_as012`, which holds the seed and the orders' demo.

| Commit | What |
|---|---|
| `d536650` | the law (§ 18, § 0, B-PAGE-6 amended, § 17), the tokens, the shell's fixes L1–L11, the kit classes, `fit.ts` with its Vitest, `law.test.ts`'s scale checks |
| `f5a7dca` | the after-shots; README and § 17 |
| `4ef2189` | the skills' layout findings fixed; the shots taken again, plus 1000 px |
| `7976804` | the review's five fixes |
| trennity `8c52d010`, `cad0c556` | the design rule, then its move to G-UX-26 |
| this report's commit | the report, the review, the ledger, the backlog rows, three lines in review/README § Check |

## What was done

1. **The law.** § 18 «Layout — B-LAYOUT» has one row per law, each with its value, its widths, its reason and its
   «never». The rows: one edge line (1), the content on the line with its tint outside (2), one inset per surface (3), one
   inset per popover (4), a popover lined up with its trigger (5) that never clips (6), one control height per bar (7),
   the same block at every width (8), the spacing scale (9), symmetric bars (10), a breadcrumb that never wraps (11), and
   a text under an avatar (12).
   - The tokens are in § 0 and at the head of `app.css`.
   - `law.test.ts` keeps the two in step. It fails on a padding, margin, gap or inset off the scale in `app.css` (px,
     rem and em), on a px literal written instead of its token, on an inline px spacing in any `.vue`, and on Tabler's
     spacing utilities from `-6` up.
2. **The shell.**
   - The gutter is applied to the page's containers, the desktop bar and the sidebar.
   - Below 992 px the top bar is a three-column grid: ☰ on the start gutter, the brand centred on the screen, the
     account on the end gutter. Its three controls share one height: 46 px on touch (B-BASE-2), 40 px with a mouse.
   - The menu's items keep their icons at every width. Their icon sits on the gutter and their tint reaches outward.
   - The desktop sidebar's brand and items share one line.
   - The sidebar's side border is drawn only while it is a sidebar.
3. **The account menu.**
   - All its rows are on one 16 px inset.
   - Its end lines up with its button's end.
   - Its height is the room below its top (`popoverRoom`). Its body scrolls and «Ելք» is a sticky foot, 44 px on touch.
   - The avatar no longer touches the button's border.
4. **The page header.**
   - The breadcrumb is one line. When even the whole row is too short for it, only the parent shows, as a back link
     «‹ Պատվերներ» (`backCrumb`, `crumbsFit`, measured by a hidden, clipped copy).
   - The title's column takes its content's width first, so the actions wrap under the title instead of squeezing it.
   - The Part page's own breadcrumb got the one-line class too.
5. **The kit and the pages.**
   - `tb-bar-panel`: the list's bar panel (Պահեստ, Պատվերներ) is flat on a phone, so the search starts on the edge
     line.
   - Every spacing value in `app.css` is now a token. Where a value fell between two steps, I took the nearest step, the
     larger one on a tie (6 → 8, 10 → 12, 14 → 16, 22 → 24, 44 → 40, 5 → 4).
   - The inline px spacing in six `.vue` files became classes or Tabler utilities. Parts' 52 px indent became
     `tb-under-avatar`, which is 40 + 16, the real alignment. Part's 40 px became `tb-under-avatar-sm`.
   - A list's avatar no longer shrinks, so every row's text starts on one line. Before, it moved between x 87 and 93.
   - I found no other card nested in a card.

### Before / after (measured with Chromium, the Պահեստ page)

| # | Before | After |
|---|---|---|
| L1 | the account menu was 320 px high, so «Ելք» was cut off at y 365–401 (390 × 844) | the menu takes its content's height; «Ելք» is at y 350–386. On a 844 × 390 landscape phone the body scrolls and «Ելք» stays at y 326–370 |
| L2 | the header, theme and language rows were inset 16 px, «Ելք» 12 px | every row's text starts at the menu's x + 16 |
| L3 | the menu's end was off its trigger | the menu's end equals the button's end: 374 / 752 / 884 / 1416 at 390 / 768 / 900 / 1440 |
| L4 | ✕ was at 8, the title at 8, the icons at 28, the text at 60, the tint at 16 | ✕, the title, the body and the icons are all at 16; the tint runs from 4 to 386 |
| L5 | the tablet menu had no icons | icons at every width |
| L6 | the sidebar's brand was at 16, its icons at 32 | both at 24, the tint from 12 to 243 |
| L7 | the bar's controls were 40 / 36 / 48 px | 46 / 46 / 46 px on touch, 40 / 40 px on a desktop |
| L8 | the filter panel's search was at 30 on a phone | at 16; the panel is flat |
| L9 | the gutter was 8 px on a phone and a tablet, 16 px on a desktop | 16 / 16 / 24 px |
| L10 | 13 spacing values in `app.css` and 26 inline px styles | the scale only, and the test holds it |
| L11 | «Գլխավոր › Պահեստ» broke into two lines at 760–900 px | one line at every width from 320 to 1440, on Պահեստ, Պատվերներ, an order, a part and Տեղեր. At 320 the invoice page shows «‹ Պատվերներ» |
| law 10 | the brand sat between unequal neighbours | the brand's centre is the screen's centre (195 at 390); at 320 the name is shortened, never run under the account |

## The skills

I ran both skills by subagent, so the images stayed out of this chat. `design:design-critique` ran on the after-shots
(the phone menu, the account menu, Պահեստ, an order). `design:accessibility-review` ran on the live shell at 320–1440,
light and dark. I checked each finding by measuring before giving it a verdict.

**Fixed here (layout):**
- the account menu's segmented controls were shifted and their labels left-aligned on a phone. My sidebar row rule (−12 px)
  also reached the account menu inside the same bar. It is now scoped to `#sidebar-menu`.
- the account button's avatar touched the button's border (Tabler's −4 px avatar margin).
- a list's avatar shrank, so the row titles did not start on one line.
- at 320 the brand ran under the account button.
- the breadcrumb's measuring copy widened the page at 320.
- the back link and «Ելք» were under 44 px on touch.
- the ☰ toggler had no focus ring (B-FOCUS-1).

**Rejected or kept:**
- the wrapped header actions «start at 20». They are right-aligned and their end is on the line.
- the sidebar's icon glyph at 26. The 24 px icon box is on the line, and the glyph is centred in it.
- the segmented control ends before the edge. It is the control's own width.
- the menu pushes the page with no overlay. That is Tabler's collapse, approved in AS-003.
- the order's side column first on a phone. That is the approved order (B-PAGE-6, AS-009).
- 768 wraps the actions while 390 folds them into «⋯». That is B-HEADER-2.

**Backlog (not layout):**
- B-012: the dark active nav contrast, 2.75 : 1.
- B-013: the account menu's ARIA roles.
- B-014: the landmarks and the breadcrumb's `<nav>`.
- B-015: the breadcrumb links and the tablet segmented controls under 44 px.
- B-016: the warehouse table's wrapping and its header alignment at 1440.
- B-017: «Pickup» untranslated, and a bare «—».
- B-018: one vertical rhythm on the phone.

## Tests

| Command | Result |
|---|---|
| `flock … php artisan test` | **233 passed** (no PHP change; run as the depth asks) |
| `flock … npm test` | **189 passed**, 18 files. New: `ui/__tests__/fit.test.ts` (7). `law.test.ts` gained 3: § 0 ↔ app.css spacing, no off-scale value in the CSS, no inline px or `-6`+ utility in a `.vue`. I checked that the scale tests fail on `gap: 10px`, `1.75rem`, `calc(13px + var(--space-1)) 7px` and an inline `padding-top: 6px` |
| `flock … npm run build` | clean (vue-tsc + vite) |

**Shots.** They are in `data/`, as `after-<page>-<width>-<theme>.png`. Each of Home, Պահեստ, Տեղեր, a part, Պատվերներ
and an order was taken at 1440 / 768 / 390 in light and dark. The menu is open at 768 and 390, and the account menu at
all three widths. There are also `after-account-844x390-light.png` and `after-breadcrumb-1000-{light,dark}.png`. The
script found no page error and no sideways scroll at any of these.

## Review

The reviewer subagent (opus) returned **5 findings, and all 5 are fixed** ([review.md](review.md)):
- G-UX-25 was used twice; AS-012's rule moved to G-UX-26.
- the breadcrumb's fit was measured against the wrong box.
- the scale check read only px; `.tb-label-offset` was at 28 px.
- the phone panel still kept the `py-3` padding.
- the fit was not re-checked when the path's own width changed.

Three new classes of finding are in `program/review/README.md` § Check.

## Deviations

- **G-UX-26, not G-UX-24 / -25.** The ticket names G-UX-24, but D-AS-22 gave that number to AS-013. I wrote G-UX-25 first
  (trennity `8c52d010`); the planner then wrote AS-014's rule as G-UX-25 too (`4fedb5a5`, D-AS-26). I may not edit `main`,
  so I moved only my own row, to G-UX-26. The planner can swap the two when it lands this.
- **The bar's height is 46 px on touch, not the audit's 44.** B-BASE-2 and B-MOTION-18 draw touch controls at 46 so that
  a press keeps 44. It is 40 px with a mouse.
- **§ 18, not a renumbered section.** The new section was added after § 17 so that no section number already cited
  elsewhere moves.
- **A Part page change.** I added the one-line class to its own breadcrumb, which it draws without `PageHeader`.
- **The skills' small fixes** (the toggler's ring, the 44 px back link and «Ելք») go slightly beyond spacing. They are
  layout targets the skills asked for, and their rule ids are cited.

## For the owner

Ինչ փոխվեց
- Հեռախոսի / պլանշետի ընտրացանկ — ✕-ը, վերնագիրը, կետերի իկոնները և էջը սկսվում են մեկ ուղղահայաց գծից, 16 px եզրից (առաջ՝ 8, 28, 60 px տարբեր գծեր)
- Պլանշետի ընտրացանկ — կետերն իկոններով են, ինչպես հեռախոսում (առաջ՝ առանց իկոնների)
- Վերևի գոտի (հեռախոս / պլանշետ) — ☰-ը, լոգոն և հաշիվը նույն բարձրության են, լոգոն էկրանի ճիշտ մեջտեղում (առաջ՝ 3 տարբեր բարձրություն, լոգոն շեղված)
- Հաշվի ընտրացանկ — «Ելք»-ը միշտ երևում է ներքևում՝ առանց scroll-ի, բոլոր տողերը մեկ ներսի հեռավորությամբ, ընտրացանկի եզրը կոճակի եզրի տակ (առաջ՝ «Ելք»-ը կտրված էր)
- Էջի եզրերը — հեռախոսում և պլանշետում 16 px, համակարգչում 24 px (առաջ՝ 8 և 16 px, տեքստը կպած էր էկրանի եզրին)
- Համակարգչի կողային մենյու — լոգոն և կետերի իկոնները մեկ գծի վրա (առաջ՝ 16 և 32 px)
- Պահեստ / Պատվերներ, հեռախոս — որոնման դաշտը սկսվում է էջի եզրից, առանց կրկնակի ներսի հեռավորության (առաջ՝ 30 px ներս)
- Breadcrumb («Գլխավոր › Պահեստ») — միշտ մեկ տող, կոճակները անցնում են վերնագրի տակ, իսկ շատ նեղ էկրանին մնում է միայն «‹ Պատվերներ» հետ հղումը (առաջ՝ բաժանվում էր երկու տողի)
- Պահեստի ցուցակ — բոլոր տողերի անունները սկսվում են նույն գծից (առաջ՝ 87–93 px տատանվում էր)

Landing. I ran the dry run: `git merge --no-ff --no-commit as-012` in a throwaway worktree of `main` came out **clean**,
and I removed that worktree afterwards (see the ledger's note for the `main` it was run on). The planner lands, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-012
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-012/wt
git -C /home/mush/projects/autoservice branch -d as-012
docker exec tb-pg-test psql -h 127.0.0.1 -U tb -d tb_test -c "drop database autoservice_as012"
rm -rf /home/mush/projects/.work/as-012
cd /home/mush/projects/autoservice && npm run build   # no migration, no PHP change
```

The trennity commits (`8c52d010`, `cad0c556`) are already on zipup-board's `master`; nothing to land there.

```zipup-checks
ticket: AS-012
list: one edge line, the account menu, the breadcrumb
where: http://127.0.0.1:8000 after the landing — a phone (390) and a tablet (768) in the browser's device mode, then 1440
- a phone › ☰ | ✕, the brand in the centre, the account at the right; the items' icons, the page's title and the list start on one line with ✕
- a tablet (768) › ☰ | the same line; the items have their icons
- a phone › the account button | «Ելք» is visible at the bottom without scrolling; every row starts on one line; the menu's right edge is under the button's
- a phone › Պահեստ | the search starts on the page's edge, not 30 px in
- 1440 › the sidebar | the logo and the items' icons on one line; the page's header and body 24 px from the sidebar
- 1000 and 768 › Պահեստ, Պատվերներ | «Գլխավոր › …» on one line; the buttons go under the title when there is no room
- any width › every page | nothing else moved but its edges
```
