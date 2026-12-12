# AS-014 — review

## Review 2026-12-12 (reviewer subagent per `program/review/README.md`, opus)

Base `8aec6fb`, reviewed at `ac16a99`. The reviewer returned 10 findings. I checked each one against the code, and
where it said «estimated» I measured it in the browser, before giving it a verdict.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. Once a value is typed, the placeholder (its only name) is gone; B-SEGFIELD-1 contradicts B-FIELD-1 | `PartForm.vue` the control's label; `behaviours.md` B-FIELD-1, B-SEGFIELD-1 | Fix. The label above the control is now «Միավոր և նվազագույն քանակ» (`wh.form.unitMin`), and B-FIELD-1 names the segmented field as its one exception, as the owner asked | `1aa0a25` |
| 2. At 390 with «հավաքածու» chosen, «Նվազագույն քանակ, հավաքածու» is cut | `TSegmentedField.vue`, `logic/segmented.ts` `placeholderFor` | Fix. Measured: the input has 195 px for about 265 px of text. The placeholder is now the name with the option where it fits (measured with the input's own font), else the name alone; the option stays beside it as the suffix. Measured afterwards at 1440, 768 and 390: nothing cut (`data/part-form-set-*.png`) | `1aa0a25` |
| 3. B-SEGFIELD-3 promised «on a phone a row of its own», but the CSS does not do that | `behaviours.md` B-SEGFIELD-3 | Fix. The rule is reworded to what the CSS does and the shots show: the chosen option takes the rest of its row and wraps to its own row under 16 rem | `1aa0a25` |
| 4. One message line hid another: the lock's reason went away under an error, and a `unit` error hid a `min_stock` one | `PartForm.vue` `:error`, `:hint` | Fix. «Միավորը չի փոխվում…» is again its own line under the control; the two errors are both said | `1aa0a25` |
| 6. The (i)'s text was not announced when it opened | `TInfo.vue` | Fix. The toggletip pattern: a live region that is always present takes the text when the popover opens; the drawn popover is `aria-hidden` | `1aa0a25` |
| 7. The (i)'s 46 px touch area reached over the «հավաքածու» radio | `app.css` `.tb-segf .tb-info` | Fix. 8 px before the (i) (`--space-2`), so its area stays apart from the option's press (G-UX-08) | `1aa0a25` |
| 8. The popover's fit was measured against the screen, not the panel body it scrolls in | `TInfo.vue` `scrollBox` | Fix. The fit is measured against the nearest scrolling ancestor's content box, else the screen | `1aa0a25` |
| 9a–c. The tests were weaker than the claims (focus return, focus leaving, `digits` off then on) | `segmented-field.test.ts` | Fix. Escape now starts with the focus inside the popover and asserts it comes back to the (i); a `focusout` to an outside button closes it; a comma lands without `digits` and is refused once it is on; `placeholderFor` is tested | `1aa0a25` |
| 10. `is-off` had no CSS | `TSegmentedField.vue` | Fix. Removed | `1aa0a25` |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 5. The server still names `min_stock` «Նվազագույն մնացորդ» | `lang/{hy,en}/app.php` | Deferred. The finding is real, but the server is not pre-approved in this ticket | BACKLOG B-026 |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 9d. No mount test of `PartForm`'s wiring | `PartForm.vue` | Kept. The form needs Inertia's `useForm` and page props, and no warehouse form has such a test yet. The wiring was checked in the browser instead: «2,5» on «լ», then «հատ», shows the error under the control (`data/part-form-whole-error-*.png`) | — |
| Noted (not a finding): Tab goes from the radio, the suffix, back into the input drawn before it | `TSegmentedField.vue` | Kept. The ticket asks for this order (Tab from the radio goes into the input). B-SEGFIELD-2 now says it | — |
