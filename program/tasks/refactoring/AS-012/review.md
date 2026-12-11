# AS-012 — review

## Review 2026-12-12 (reviewer subagent per `program/review/README.md`, opus)

Base `86a8412`, reviewed at `4ef2189`. 5 findings, each checked against the code and the trennity repository.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. G-UX-25 held by two rules: AS-012's (trennity `8c52d010`) and AS-014's (`4fedb5a5`, D-AS-26), written later on `main` by the planner | `trennity/design/rules.md`; `behaviours.md` § 18; `README.md` | Fix — real (checked: lines 31–32 both `G-UX-25`). The session may not edit `main`'s D-AS-26 or AS-014's ticket, so AS-012's own row moved to **G-UX-26** and its two citations with it; the planner may swap the numbers back when it lands | trennity `cad0c556`; `7976804` |
| 2. The breadcrumb's fit compared with the `.row`'s width (8 px wider than the title column), plus 1 px slack — a path within that band drawn `nowrap` would overflow the edge line | `PageHeader.vue` `check()`; `fit.ts` `crumbsFit` | Fix — the room is the row's width less the column's padding; `crumbsFit` is exact; its test covers the boundary | `7976804` |
| 3. The scale check read `px` only (`.tb-label-offset { margin-top: 1.75rem }` = 28 px passed) and exempted a whole declaration beside a token `calc()` | `law.test.ts` B-LAYOUT-9; `app.css` `.tb-label-offset` | Fix — `rem` / `em` read as ×16, only the balanced `calc()` group that names a token is exempt, a literal px on the scale must be its token; `.tb-label-offset` is `calc(1.25rem + var(--space-2))` (the label's line and gap, the same 28 px). Checked to fail on `1.75rem` and on `calc(13px + var(--space-1)) 7px` | `7976804` |
| 4. The phone bar panel kept 16 px top and bottom: the `py-3` utility (`!important`) beat the flat rule | `app.css` `.card.tb-bar-panel > .card-body` | Fix — `padding: 0 !important` over the body's own utility | `7976804` |
| 5. The fit not re-checked when the path's own width changes (a late font, a text size) | `PageHeader.vue` `onMounted` | Fix — the ResizeObserver also watches the max-content copy | `7976804` |

Three new classes of finding went into `program/review/README.md` § Check (a fit measured against the wrong box, a shell
selector that reaches into a popover, a check that reads one unit only).
