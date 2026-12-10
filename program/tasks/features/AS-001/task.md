# AS-001 — the behaviours and motion law of every block, worked out with ChatGPT, carried by the UI kit (D-PX-974)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `main` of `/home/mush/projects/autoservice`, committed in place (the build chat's instruction: other chats work in the same checkout on other files; commit only this ticket's paths). Never push. Never `git stash`. |
| Model / effort | opus / medium (the chat runs on Claude Opus 5.5) |
| Complexity | 5 — a rule that changes how every front ticket is written, and the kit's shared logic |
| Depth | `wide` — the kit's shared ground (`app.ts`, `resources/css/app.css`, every component), `CLAUDE.md`, the review rules |
| Needs | TR-700 (`365756e`) |
| Read only | `trennity/tasks/TR-701-autoservice-behaviours-motion-law/task.md`; `trennity/decisions.md` D-PX-961 … D-PX-974; `trennity/analysis/autoservice-warehouse/scenarios.md`; `trennity/design/rules.md`; `resources/js/ui/`, `resources/css/app.css`, `resources/js/Pages/UiKit.vue` |
| Pre-approved | `program/design/behaviours.md` (new folder `program/design/`, named by the ticket); `CLAUDE.md`; `program/review/README.md`; `program/tasks/README.md`; `program/README.md`; everything under `resources/js/ui/`; `resources/css/app.css`; `resources/js/app.ts`; `resources/js/Pages/UiKit.vue`; `resources/js/kit/`; `resources/js/i18n/{hy,en}.ts`; `resources/js/stores/toasts.ts` |
| Not pre-approved | a new dependency (motion stays in CSS + Vue's `<Transition>`); a page outside `/ui`; a route or a permission |

## Request

TR-701 (trennity), from D-PX-974 (the owner, 2026-12-10): «… ուշադիր եղիր դիզայնին՝ եվ քայլերի/click-երի event-ների
հարմարավետությանը՝ ինչից հետո ինչ բացվի, որը փակվի՝ ֆիլտրը մոբայլում ոնց երեվա՝ վեբ֊ում ոնց երեվա … քննարկիր gpt-ի հետ՝
կառուցիր վարքագծերի ցանկ՝ եվ այն մտցրու ընդհանուր կոնստրուկցիայի մեջ՝ որպես ամեն բլոկի ցուցադրման օրենք … դիր բոլոր
անհրաժեշտ սահմանափակումները» · «ադմին պանելը՝ կյանքով լի պետք է լինի՝ իր հայտնվող/թաքնվող անիմացիաներով, button
click-երի եվ մնացած click-երի էֆեկտներով … ըստ բիզնես բլոկի՝ html tag-ի՝ կամ ոնց քեզ ավելի հարմար է ՝ վարգածերի ցանկը
շատացրու».

## Task

1. **With ChatGPT** (2–3 rounds, text only; the raw answers in `trennity/runs/TR-701.work/`): the behaviours of an admin
   panel block by block, filters on the web vs on a phone, the motion of a lively but calm admin panel; pushed back where
   they contradict `trennity/design/rules.md`.
2. **The law** `program/design/behaviours.md`: motion tokens at its head; one rule per row `B-<BLOCK>-<n>` with the
   numbers, the web / tablet / phone difference, the reason and the limit; grouped by block / component, by HTML element
   and by the warehouse's business blocks; at least 120 rules; English, visible texts in Armenian.
3. **Into the construction:** `CLAUDE.md` (every front change reads and follows the law; a page never re-implements a
   behaviour the kit gives); `program/review/README.md` (a checklist item per block group); `program/tasks/README.md`
   (a front ticket names the rules it touches).
4. **Into the UI kit:** the motion tokens as CSS variables; `v-press`; `<Transition>`s per component (modal, side panel,
   dropdown, toast, tabs' content, the filter sheet, list items, skeleton → content); focus trap and return; `FilterBar`
   (web inline + chips + clear all; phone a sheet with apply and a count; the values in the URL through Inertia); an
   unsaved-changes guard; `prefers-reduced-motion` everywhere; `/ui` shows each behaviour live with its rule ids;
   Vitest for the logic.

Out of scope: the warehouse's pages (TR-703), its backend (TR-702).

## Items
1. ChatGPT rounds.
2. `program/design/behaviours.md`.
3. `CLAUDE.md`, review, protocol.
4. The kit: tokens, `v-press`, transitions, focus, `TFilterBar`, the guard, reduced motion, `/ui`, Vitest.
5. **Docs** — `program/README.md`, `README.md` where the kit is described.
6. **Review** — one reviewer subagent on `program/review/README.md`.
7. **Report** — `report.md`, `ledger.json`.

## Done when
- `behaviours.md` holds ≥ 120 numbered rules with tokens at its head; `CLAUDE.md`, the review and the protocol name it.
- The kit gives the tokens, the press, the transitions, the focus handling, `TFilterBar` and the guard; `/ui` shows them
  with their rule ids; `npm test`, `php artisan test` and `npm run build` green.
