# AS-019 — report (2026-12-12)

A window with a table now grows to show the table whole (D-AS-34, G-UX-28). «Մնացած · բոլոր պատվերները» was 720 px
wide at 1440 and its table scrolled sideways, with «Նոր պատվեր…» cut. Now the window is 854 px wide at both 1440 and
1000, every column is seen, and nothing scrolls. On a phone it shows record rows, as before. «Մուտքագրել ինվոյս» (the
preview step) and «Մատակարարներ» also scrolled at 1440, and they grow the same way. The windows whose tables already
fit keep their size.

The session ran on **Opus 5.5**; the ticket names sonnet / medium. It worked on branch `as-019` in
`/home/mush/projects/.work/as-019/wt`, from `main` at `fa1ad09` (AS-018 already landed).

| Commit | What |
|---|---|
| `1bbf4cf` | TModal's `xl` (`modalSize.ts`, `tb-modal-fit` and `tb-cell-text` in `app.css`); the three windows and their columns; B-MODAL-2, B-TABLE-12 (new), B-INVOICE-1, B-REMAIN-3, -4, B-PRICE-1, § 17; the Vitest; the shots |
| `610a9b8` | the review's fixes: the stepper column compact, the reason given a measure, the law's words, the test finding the CSS by its selector, the new measurements; the review's § Check line; BACKLOG B-020…023 |
| this report's commit | the report, the ledger |

## What was done

1. **The kit.** `TModal` has `size="xl"`. It adds Tabler's `modal-lg` and our `tb-modal-fit`, through `modalSize.ts`.
   From 576 px up, a `tb-modal-fit` window that holds a table (`:has(.table-responsive)`) takes the table's width
   (`fit-content`). It is never narrower than lg (720 px) and never wider than the screen less the page gutter on each
   side (B-LAYOUT-1). Only the table sets the width. The head, the foot and the blocks beside the table have
   `contain: inline-size`, so a lead sentence or a hint can't widen the window. While the body shows no table (the
   import's file step, the supplier form), the window stays at lg. Below 576 px nothing changes. The motion is
   unchanged (B-MODAL-12).
2. **The windows.** I measured all eight at 1440 (`data/widths.txt`). Three scrolled sideways, and they are now xl:
   - the general «Մնացած»: table 748 px in a 668 px box before
   - «Մուտքագրել ինվոյս»: 690/668
   - «Մատակարարներ»: 678/668

   Their columns no longer use fixed percentages. A name (or a reason) wraps past 22 rem (`tb-cell-text`). Numbers,
   codes, order numbers and every heading stay on one line. The stepper column takes only the stepper's own width
   (`w-1`). The order's own «Մնացած», «Մակնիշներ և մոդելներ», «Վաճառքի գին» and «Կոդ» already fit, so they keep their
   sizes. In the warehouse import's error table, a long file name now breaks (`tb-break`) instead of widening its
   column.
3. **The law (D-AS-17):**
   - B-MODAL-2 gets xl and its limits. sm / md / lg are now written as Tabler draws them (380 / 540 / 720 px; the row
     said 500 / 800).
   - B-TABLE-12 is new: a window's table sizes its columns by their content.
   - B-INVOICE-1, B-REMAIN-3 and -4 name their widths.
   - B-PRICE-1, B-CODE-1 and B-ORDER-4 now say 540 px.
   - § 17 names `modalSize.ts`, `tb-modal-fit` and `tb-cell-text`.

## Tests

- `npx vitest run resources/js/ui/__tests__/modal-size.test.ts resources/js/ui/__tests__/law.test.ts`: 13 passed. The new
  file covers:
  - the size classes, and TModal putting them on its dialog
  - the CSS: the fit's limits, the 576 px media, and every rule in that block scoped to `tb-modal-fit`
  - the three windows are xl with no percentage columns and a wrapping name
  - the other five keep their sizes
- `npm test`: 207 tests, all green with `--testTimeout=30000`. With the default 5 s timeout, one test failed twice:
  `smoke.test.ts` «the kit page /ui renders every section in HY». It took 5–12 s because the shared machine's load was
  12–24. Run alone it passes (4 s). This is BACKLOG B-023.
- `npm run build` (vue-tsc + vite): clean.
- No PHP changed, so the PHP tests were not run (depth `standard`).
- **The measured proof** (Playwright, Chromium, the worktree's build, `autoservice_dev` read only; the preview is a
  read-only POST with a generated DPL file kept in the scratchpad). `data/widths.txt`, table scrollWidth/clientWidth:

  | Window | 1440 | 1000 | 768 | 390 |
  |---|---|---|---|---|
  | general «Մնացած» | 802/802, window 854 | 802/802, window 854 | 776/684, window 736 | record rows |
  | invoice preview | 898/898, window 950 | 898/898, window 950 | | |
  | «Մատակարարներ» | 800/800, window 852 | | | |

  At 768 the screen itself is narrower than the general «Մնացած»'s columns, so the table scrolls inside, which
  B-MODAL-2 allows.
- Shots in `data/`, light theme:
  - `remAll-{1440,1000,768,390}-light.png`
  - `import-{1440,1000}-light.png`
  - `impStep1-1440-light.png`, `suppliers-1440-light.png`, `supForm-1440-light.png`, `remOrder-1440-light.png`,
    `makes-1440-light.png`

## Review

The reviewer subagent (opus) returned 6 findings, all minor. All 6 were fixed in `610a9b8`. The details are in
[review.md](review.md). One new line in `program/review/README.md` § Check: «A width any text can drive».

## Deviations

- **The model.** The session ran on Opus 5.5, not sonnet.
- **Shots of the import at 390.** There are none: on a phone the page offers no «Մուտքագրել ինվոյս» (as before).
- **B-MODAL-2's sm / md / lg numbers** were corrected to what Tabler draws (540 / 720, not 500 / 800). The phone line
  still says the viewport − 32 px, but every window is drawn at − 16 px. I did not change that, because it would
  change every window's phone width outside this ticket. It is BACKLOG B-020.
- **BACKLOG rows opened:**
  - B-020: the phone width
  - B-021: the focus ring around a full-height dialog box (seen in the `remAll` shots, which open from a link without
    a press)
  - B-022: xl live on the `/ui` page (a page was not pre-approved)
  - B-023: the smoke test's timeout under load

## For the owner

Ինչ փոխվեց
- Պատվերներ → «Մնացած» (ընդհանուրը) — պատուհանը լայնանում է աղյուսակի չափով․ բոլոր սյունակները և «Նոր պատվերում»-ը երևում են ամբողջությամբ, առանց կողային ոլորման՝ նաև 1000 px էկրանին (առաջ՝ 720 px պատուհան, աղյուսակը ոլորվում էր, «Նոր պատվեր…» կտրված)
- Պատվերներ → «Մուտքագրել ինվոյս» → նախադիտում — պատուհանը լայնանում է, աղյուսակն ամբողջական է (առաջ՝ կողային ոլորում)․ ֆայլի քայլում պատուհանը նույնն է
- Պատվերներ → «Մատակարարներ» — ցանկը լայն պատուհանում՝ առանց ոլորման (առաջ՝ կողային ոլորում)․ խմբագրման ձևը նույն չափի է
- Այս աղյուսակներում երկար անունը փաթաթվում է երկրորդ տող, թվերն ու վերնագրերը մնում են մեկ տողում
- Հեռախոսում (390) — ոչինչ չի փոխվել․ տողերը նախկինի պես են

Landing. I ran the dry run myself: `git merge --no-ff --no-commit as-019` in a throwaway worktree of `main` at
`37e8437` came out **clean** (24 files), and I removed that worktree afterwards. The planner lands it, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-019
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-019/wt
git -C /home/mush/projects/autoservice branch -d as-019
rm -rf /home/mush/projects/.work/as-019
cd /home/mush/projects/autoservice && npm run build   # no migration, no PHP change
```

The click-through list:

```zipup-checks
ticket: AS-019
list: windows with a table show it whole
where: http://127.0.0.1:8000 after the landing — a 1440 window, then 1000, then a phone (390) in the browser's device mode
- Պատվերներ › «Մնացած» (the header's) | the window wide, every column seen, no sideways scroll, «Նոր պատվերում» whole
- the same at a 1000 px window | still no sideways scroll; a long part name on two lines
- a phone (390) › «Մնացած» | record rows as before
- Պատվերներ › «Մուտքագրել ինվոյս» › choose a DPL file | the file step as before; the preview grows to show its table whole
- Պատվերներ › «Մատակարարներ» | the list whole without a scroll; «Նոր մատակարար» opens the form at its usual width
```
