# AS-013 — review

## Review 2026-12-12 (reviewer subagent per `program/review/README.md`, opus)

Base `1e9ce6b`, reviewed at `8e9ae4b`. The reviewer returned 4 findings. I checked each one against the code before
giving it a verdict.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. A title cut to one line (`nowrap` + ellipsis) hides a confirm's object, which breaks B-CONFIRM-2. A `sm` window leaves the title about 290 px at every width, and the `title` tooltip is out of reach on a touch screen | `app.css` `.tb-win-head > :first-child`; B-MODAL-15 | Fix. The finding is real: titles such as «Ջնջե՞լ «{name}»» with a long part name lose their object. The title now wraps in its own column (`overflow-wrap: anywhere`) and still never moves the ✕. I reworded B-MODAL-15 to match and removed the redundant `title` attributes. Measured at 390 with a three-line title: the ✕ is 24 px from the edge and nothing is cut (`data/modal-long-title-390-light.png`) | `91befc2` |
| 2. The «no page draws its own head» check only reads static `class="…"` strings | `window-head.test.ts`, the last `it` | Fix. The test now also fails on `role="dialog"` / `aria-modal` in any `.vue` outside `resources/js/ui/` | `91befc2` |
| 3. The CSS check did not assert `overflow: hidden` / `flex: 1 1 auto` | `window-head.test.ts`, the first `it` | Fix. After finding 1 the check asserts `flex: 1 1 auto` and `overflow-wrap: anywhere`, and fails on `nowrap` or `text-overflow` | `91befc2` |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 4. The phone sheet's head gets `display: flex; align-items: center; gap` from both `.tb-sheet-head, .tb-sheet-foot` and `.tb-win-head` | `app.css` | Kept. The values are the same, so the duplicate is harmless. Splitting the shared rule would cost more lines than it saves | — |

I added one new class of finding to `review/README.md` § Check: «A title cut that hides its object».
