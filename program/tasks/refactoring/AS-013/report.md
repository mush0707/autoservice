# AS-013 — report (2026-12-12)

Every window now has the title at the start of its head and the ✕ at the right end, at every width (D-AS-22,
G-UX-24). This covers a modal, a confirm, a side panel and the phone's filter sheet. Before this change, the side
panel's ✕ («Նոր պահեստամաս») sat right after the title, and the modal's ✕ stood 56 px from the edge. A long title now
wraps onto more lines; it is never cut and it never moves the ✕. The law's new rule is **B-MODAL-15**.

The session ran on **Opus 5.5**; the ticket names sonnet / medium. It worked on branch `as-013` in
`/home/mush/projects/.work/as-013/wt`, from `main` at `1e9ce6b` (AS-012 already landed). The screenshots were taken
against the worktree's server on :8613 with the shared `autoservice_dev` database, read only.

| Commit | What |
|---|---|
| `8e9ae4b` | `tb-win-head` in `app.css` on the kit's three window heads; B-MODAL-15 and its § 17 line; the Vitest; the shots |
| `91befc2` | the review's fixes: the title wraps instead of being cut; the stronger test; the long-title shot; one line in review/README § Check |
| this report's commit | the report, the review, the ledger |

## What was done

1. **The heads.** `resources/css/app.css` has one kit class, `.tb-win-head`. It sets `display: flex`,
   `justify-content: space-between`, `align-items: center` and a gap of `--space-2`.
   - The title's column grows and may shrink: `flex: 1 1 auto`, `min-width: 0`, and `overflow-wrap: anywhere`.
   - The ✕ never shrinks (`flex: 0 0 auto`).
   - `.modal-header.tb-win-head` gives back the 3.5rem that Tabler reserves at a modal head's end for its absolute
     `.btn-close`. That reserve is why the modal's ✕ stood 56 px from the edge.
   - The class is used on `TModal`'s head, which also serves `TConfirmDialog`, on `TSidePanel`'s head and on
     `TFilterBar`'s phone sheet. The modal's `ms-auto` on the ✕ is gone.
   - No page draws a head of its own. Searching `resources/js` for `modal-header`, `offcanvas-header` and
     `role="dialog"` finds only the kit.
2. **The law.** I added B-MODAL-15 to § 11. It covers the ✕ at the right end of the head (G-UX-24), a long title that
   wraps and is never cut (B-CONFIRM-2), and no window head drawn by a page. § 17's line for the windows now names
   `tb-win-head`.
3. **The Vitest** is `resources/js/ui/__tests__/window-head.test.ts`. It checks:
   - each kit window's head (TModal, TConfirmDialog, TSidePanel, the phone sheet) carries `tb-win-head`, with the title
     as its first child and the ✕ as its last;
   - `app.css`'s rule has space-between, the wrapping title, the fixed ✕ and the modal's end inset;
   - no `.vue` file draws a window head without the class, and no dialog exists outside the kit.

## Tests

- `npx vitest run resources/js/ui/__tests__/`: 13 files, 116 tests, green. This includes `law.test.ts`, the new
  `window-head.test.ts`, `behaviour-components`, `review-fixes`, `warehouse-kit` and `orders-kit`.
- `npm run build` (vue-tsc + vite): clean.
- No PHP changed, so the PHP tests were not run (depth `standard`).
- Shots in `data/`, light theme:
  - `side-panel-1440-light.png`, `side-panel-390-light.png`, `modal-1440-light.png` and `modal-390-light.png`. Measured on
    each: the ✕'s right edge is 24 px from the head's right edge, and `justify-content` is `space-between`.
  - `modal-long-title-390-light.png`: a three-line title. The ✕ is still 24 px from the edge and nothing is cut.

## Review

The reviewer subagent (opus) returned 4 findings: 3 fixed and 1 kept as is. The details are in [review.md](review.md).

## Deviations

- **The title wraps; it is not truncated.** The ticket asks for «the title truncating before it pushes the ✕». The
  ticket's goal, a ✕ that never moves, is kept. A one-line cut would hide a confirm's object, which B-CONFIRM-2
  forbids, so the title wraps instead.
- **The model.** The session ran on Opus 5.5, not sonnet.

## For the owner

Ինչ փոխվեց
- Կողային պանել «Նոր պահեստամաս» — ✕-ը վերնագրի աջ ծայրում է՝ պանելի եզրից 24 px (առաջ՝ անմիջապես վերնագրից հետո)
- Պատուհան «Մուտքագրել պահեստամաս» և մյուս բոլոր պատուհանները — ✕-ը աջ եզրից 24 px է, ինչպես ձախ կողմում վերնագիրը (առաջ՝ 56 px)
- Ջնջելու հաստատման պատուհաններ — նույնը՝ ✕-ը աջ ծայրում
- Ֆիլտրերի թերթը հեռախոսում — «Ֆիլտրեր»-ը ձախում, ✕-ը աջում (նույն կանոնով)
- Երկար վերնագիր — անցնում է հաջորդ տողին, ոչինչ չի կտրվում, ✕-ը մնում է իր տեղում

Landing. I ran the dry run myself: `git merge --no-ff --no-commit as-013` in a throwaway worktree of `main` at `1e9ce6b`
came out **clean**, and I removed that worktree afterwards. The planner lands it, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-013
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-013/wt
git -C /home/mush/projects/autoservice branch -d as-013
rm -rf /home/mush/projects/.work/as-013
cd /home/mush/projects/autoservice && npm run build   # no migration, no PHP change
```

The click-through list:

```zipup-checks
ticket: AS-013
list: a window's ✕ at the right end of its head
where: http://127.0.0.1:8000 after the landing — 1440, then a phone (390) in the browser's device mode
- Պահեստամասեր › «Նոր պահեստամաս» | the side panel's ✕ at the right edge of its head, not right after the title
- Պահեստամասեր › «Մուտքագրել» | the modal's ✕ at the right end, as far from the edge as the title is from the left
- a phone (390) › Պահեստամասեր › ⋯ › «Նոր պահեստամաս», then «Մուտքագրել» | the same: the ✕ at the right edge
- a phone (390) › Պահեստամասեր › «Ֆիլտրեր» | «Ֆիլտրեր» at the left, ✕ at the right
- any page › a delete with a long name | the title wraps onto a second line, nothing cut, the ✕ stays at the right
```
