# AS-014 — the unit segment opens into the minimum's input; an (i) for «հավաքածու» (D-AS-26, G-UX-25)

| Field | Value |
|---|---|
| Type / version | feature · Unassigned |
| Branch | `as-014` from `main` **after AS-013 has landed** in `/home/mush/projects/.work/as-014/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / medium; say in the first answer which model the chat runs on |
| Complexity | 2 — one kit control and the part form |
| Depth | `standard` — `resources/js/ui/TSegmented.vue` (or a new kit control beside it), `resources/js/warehouse/PartForm.vue`, their Vitest, `law.test.ts`, `npm run build`; shots of the part form's «Վաճառք / Պաշար» at 1440 and 390, light |
| Needs | AS-013 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `trennity/design/rules.md` G-UX-05, G-UX-25; `program/design/behaviours.md` § 0, § 1, § 9 (B-FORM, B-FIELD), § 15 (B-PARTFORM-4, -7, -8), § 17 and AS-012's «Layout» section; `resources/js/warehouse/PartForm.vue:60-140, 190-215`, `resources/js/ui/TSegmented.vue` |
| Pre-approved | the kit (a segment that opens into an input, an (i) info button with its popover if the kit has none); `PartForm.vue`; `resources/js/i18n/{hy,en}.ts`; `resources/css/app.css` within the tokens; `program/design/behaviours.md` (B-PARTFORM, a kit rule in § 9 or § 10, § 17); Vitest |
| Not pre-approved | the server, the database, any other page (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-26), on the part form's unit segment and the separate «Նվազագույն քանակ» field below it:
«մի քիչ ինտերակտիվ արա՝ թող input-ը բացվի radiobox-ի մեջ՝ ակտիվ ժամանակ՝ տեքստը թող վերածվի input-ի ՝
placeholder-ում էլ համապատասխան label-ը։ հավաքածույի համար i-ինֆո button` դրա նկարագրությամբ»

## Task
1. **The segment opens into the input (G-UX-25).** In the unit control the chosen option is not a label but the
   minimum's input, inside the option, its placeholder the minimum's label with the unit («Նվազագույն քանակ, հատ»);
   the other options stay labels. Choosing another option moves the input there, keeping the typed value (and the
   existing whole-number check, B-PARTFORM-4: digits only for «հատ» / «հավաքածու», `vDigits`). The separate minimum
   field below goes away. Its error is said under the control in the person's words (G-UX-05); the label of every
   option is shown whole at every width (no cut text — wrap the control or shorten nothing). A locked unit
   (B-PARTFORM-7, `placed`) still shows the input in its option, the other options disabled.
   Keyboard: arrows move between options (radio group), Tab goes into the input; the input has an accessible name.
   Motion only from the tokens (B-MOTION-2).
2. **The (i) for «հավաքածու».** Beside «հավաքածու» an (i) info button opens a short description (HY / EN in
   `hy.ts` / `en.ts`), e.g. «Մի քանի մասից բաղկացած հավաքածու, որը վաճառվում է ամբողջությամբ (օր.՝ արգելակի
   բարձիկների կոմպլեկտ); քանակը՝ ամբողջ թիվ»; by click and by keyboard; closes on Esc and outside click. From the kit
   (add a `TInfo` if there is none), not drawn on the page (B-ARCH-1).
3. **The law (D-AS-17).** A kit rule for a segment that opens into an input and for the (i) (§ 9 or § 10, citing
   G-UX-25), B-PARTFORM-1 amended (the minimum lives in the unit control), § 17 names the control. `law.test.ts` green.

**Acceptance (the owner clicks):** Պահեստամասեր → «Նոր պահեստամաս» → «Վաճառք»: the chosen unit is an input with
«Նվազագույն քանակ, հատ» inside it; choose «լիտր» — the input moves there, the value kept; type «1,5» for «հատ» — refused
under the control; the (i) beside «հավաքածու» explains it; on a phone (390) no label is cut.

## Items
1. The kit control (+ `TInfo` if needed) and its Vitest (the input follows the choice, the value kept, the placeholder,
   the locked state, the (i) opens and closes).
2. `PartForm.vue` uses it; the old minimum field removed; the texts.
3. The law's rules.
4. The tests of the touched files and `npm run build` green; the shots.
5. **Docs** — none expected.
6. **Review** — the reviewer if more than four code files changed (`standard`).
7. **Report** — with the landing block and the click-through list.

## Done when
- The minimum is typed inside the chosen unit; «հավաքածու» has its (i); nothing cut at 390; the tests and the build
  green; the report and the ledger written on `as-014`.
