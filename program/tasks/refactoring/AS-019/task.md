# AS-019 — a window with a table grows to show it without a scroll (D-AS-34, G-UX-28)

| Field | Value |
|---|---|
| Type / version | refactoring · Unassigned |
| Branch | `as-019` from `main` **after AS-018 has landed** in `/home/mush/projects/.work/as-019/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / medium; say in the first answer which model the chat runs on |
| Complexity | 2 — the kit's window size and the windows with tables |
| Depth | `standard` — `resources/js/ui/TModal.vue` (a size for a table), the windows below, their Vitest, `law.test.ts`, `npm run build`; shots of «Մնացած · բոլոր պատվերները» and the import at 1440, 1000 and 390, light |
| Needs | AS-018 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `trennity/design/rules.md` G-UX-28, G-UX-26; `program/design/behaviours.md` § 0, § 7 (B-TABLE), § 11 (B-MODAL-1…15), § 18 (B-LAYOUT); `resources/js/ui/TModal.vue` |
| Pre-approved | the kit's `TModal` (a size `xl` / «fit the table»); `resources/js/orders/{RemainingAllModal,RemainingModal,ImportModal,SuppliersModal}.vue`, `resources/js/warehouse/{ImportModal,MakesModal,PriceModal,CodeModal}.vue` — their size and their tables' columns (wrapping a name, a narrower stepper); `resources/css/app.css` within the tokens; `behaviours.md` B-MODAL-2 (and B-TABLE if a column rule is needed), § 17; Vitest |
| Not pre-approved | what the windows do; any page (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-34), on «Մնացած · բոլոր պատվերները» — 800 px wide on a wide screen, its table scrolling
sideways with «Նոր պատվ…» cut: «մոդալը մեծացրու՝ եթե տեղ կա, եվ ցուցադրիր առանց scroll-ի ՝ աղուսյակը».

## Task
1. **The kit.** `TModal` gets a size for a window with a table (`xl`): as wide as its table needs, up to the viewport
   less the page gutters on both sides (B-LAYOUT), never wider than needed; on a phone the viewport − 32 px as now, the
   table scrolling inside only there. B-MODAL-2 amended with its width; motion unchanged (B-MODAL-12).
2. **The windows.** Each window above whose table scrolls sideways at 1440 uses it, and its columns are made to fit:
   long names wrap (two lines), numbers stay on one line, the quantity stepper is compact; at 1440 and at 1000 no
   horizontal scroll, no cut header («Նոր պատվեր» whole). A window whose table already fits keeps its size.
3. **The law (D-AS-17).** B-MODAL-2 (and a B-TABLE line if a column rule is needed); § 17 names the size.
   `law.test.ts` green.
4. **Tests.** Vitest: the size class; a test or a measured shot that the remaining table has no horizontal scroll at
   1440 and 1000.

**Acceptance (the owner clicks):** Պատվերներ → «Մնացած» (the general one): the window wide, every column seen with no
scroll, «Նոր պատվեր» whole; the same at a 1000 px window; on a phone (390) the table scrolls inside as before.

## Items
1. The kit size; the windows; their columns.
2. The law's lines; Vitest.
3. `npm test`, `npm run build` green; the shots.
4. **Review** — the reviewer if more than four code files changed (`standard`).
5. **Report** — with the landing block and the click-through list.

## Done when
- No window with a table scrolls sideways on a screen that has room; the tests and the build green; the report and the
  ledger written on `as-019`.
