# AS-013 — a window's ✕ always at the right end of its header (D-AS-22, G-UX-24)

| Field | Value |
|---|---|
| Type / version | refactoring · Unassigned |
| Branch | `as-013` from `main` **after AS-012 has landed** in `/home/mush/projects/.work/as-013/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / medium; say in the first answer which model the chat runs on |
| Complexity | 2 — the kit's window headers and their test |
| Depth | `standard` — `resources/js/ui/{TModal,TSidePanel,TConfirmDialog}.vue` and any window that draws its own header: their tests, `law.test.ts`, `npm run build`; shots of a modal and a side panel at 1440 and 390, light |
| Needs | AS-012 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `trennity/design/rules.md` G-UX-24; `program/design/behaviours.md` § 11 (B-LAYER, B-MODAL, B-DRAWER, B-CONFIRM) and AS-012's «Layout» section; `resources/js/ui/TSidePanel.vue:54-58`, `resources/js/ui/TModal.vue:77-90` |
| Pre-approved | the kit's window components; a page's own window header only to use the kit's; `resources/css/app.css` within AS-012's tokens; `program/design/behaviours.md` (one rule in § 11); Vitest |
| Not pre-approved | anything else (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-22), on the side panel «Նոր պահեստամաս» whose ✕ sits right after the title: «մոդալների
close button-ը աջ կողմում justify-between-ով միշտ».

## Task
Every window header — `TModal`, `TSidePanel`, `TConfirmDialog`, a sheet on a phone, and any window a page draws itself
(search `resources/js` for `modal-header`, `offcanvas-header`) — lays out the title at the start and the ✕ at the end
(`justify-content: space-between`), at every width, with the title truncating before it pushes the ✕. A Vitest asserts
the header's layout class on each kit window. The law: a B-MODAL / B-DRAWER rule citing G-UX-24 (D-AS-17); § 17 if it
names the header. `law.test.ts` green.

**Acceptance (the owner clicks):** Պահեստամասեր → «Նոր պահեստամաս» (a side panel) → the ✕ at the right edge; «Մուտքագրել»
(a modal) → the same; on a phone (390) the same.

## Items
1. The kit's headers and every page-drawn one.
2. The law's rule; the Vitest.
3. The tests of the touched files and `npm run build` green; the shots.
4. **Docs** — none expected.
5. **Review** — the reviewer if more than four code files changed (`standard`).
6. **Report** — with the landing block and the click-through list.

## Done when
- No window shows its ✕ anywhere but the right end of its header; the tests and the build green; the report and the
  ledger written on `as-013`.
