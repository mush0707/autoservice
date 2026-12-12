# AS-014 — report (2026-12-12)

The unit control on the part form now holds the minimum's input inside the chosen unit, and «հավաքածու» has an (i)
that explains it (D-AS-26, G-UX-25). The session ran on Opus 5.5 (the ticket names sonnet / medium). The worktree was
`/home/mush/projects/.work/as-014/wt`, branched from `main` at `8aec6fb` (AS-013 had landed as `8a39657`). The shots were
taken against the worktree's server on :8614 with the shared `autoservice_dev` database. Nothing was written to the
database.

## Commits

| Commit | What |
|---|---|
| `ac16a99` | The kit: `TSegmentedField` (the chosen option is its value's input), `TInfo` (the (i)), `logic/info.ts`. `PartForm` uses them and the separate minimum field is gone. The texts, the CSS (`.tb-segf*`, `.tb-info*`), the law (B-SEGFIELD-1…6, B-ICON-6, B-ICON-4 and B-PARTFORM-1 amended, § 17), the Vitest and the shots |
| `1aa0a25` | The review's fixes: the placeholder is never cut (`placeholderFor`), the label names the minimum (B-FIELD-1's exception), the lock's reason is kept apart from an error, both errors are said, the (i) is heard as it opens and fits its scroll box, and its touch area is kept apart from the option; stronger tests; the «հավաքածու» shots |
| (this commit) | review.md, report, ledger, the BACKLOG row, one line in review/README § Check |

## What was done

1. **The kit's `TSegmentedField`** (`resources/js/ui/TSegmentedField.vue`) is Tabler's segmented track. The chosen
   option is the value's input, and the option's name stays beside it as the suffix (the radio). The input's name is
   «Նվազագույն քանակ, հատ», and so is its placeholder where that fits; where it does not (for example «հավաքածու» at
   390) the placeholder is the name alone. The other options stay labels. Choosing another option moves the input and
   keeps the value. The track wraps, so no label is cut. The keyboard is one radio group: arrows, Home and End move the
   choice and skip a disabled option, and Tab goes from the chosen radio into its input. A press on an option puts the
   caret in its input. The error stands under the whole control. With `digits`, the input takes digits only
   (`v-digits`). Options are 44 px on touch.
2. **The kit's `TInfo`** is a bordered (i). A press, Enter or Space opens a short description; a second press,
   Escape, an outside press or the focus leaving closes it, and the focus comes back to the (i). It is built on
   `useOutside` and the layers, so inside the side panel Escape closes only the popover. It stays inside its scroll box
   less the gutter (`infoShift`), and a screen reader hears the text through a live region.
3. **`PartForm.vue`**: the label reads «Միավոր և նվազագույն քանակ»; the minimum is typed inside the chosen unit; the
   whole-number check (B-PARTFORM-4, D-AS-16) follows the unit; a placed part keeps its other units disabled
   (B-PARTFORM-7), with «Միավորը չի փոխվում…» on its own line; «հավաքածու» carries its (i). Texts are in HY and EN:
   `wh.form.unitMin`, `kitInfo`, `kitInfoLabel`, and `min` now reads «Նվազագույն քանակ».
4. **The law** (D-AS-17): B-SEGFIELD-1…6 (§ 9) and B-ICON-6 (§ 10) were added. B-FIELD-1, B-ICON-4 and B-PARTFORM-1 were
   amended, and § 17 names the two kit pieces.

## Tests

- `npx vitest run resources/js/ui/__tests__/segmented-field.test.ts` covers the input following the choice, the kept
  value, the placeholder and its fit, the radio keyboard, the locked state, the error, `digits` on and off, and the (i)
  (opening, Escape with the focus coming back, the outside press, the focus leaving, the live region). Result: 11 tests
  green.
- `law.test.ts` is green.
- `npm test`: the whole suite is green, 23 files and 230 tests. The first run had one timeout in `smoke.test.ts`
  («/ui renders every section») under a load of 9 on the shared machine. It passed alone and in the next full run; this
  is BACKLOG B-023.
- `npm run build` is clean.
- No PHP test was run because the server was not touched.

## Shots (`data/`)

The part form's unit control, light theme, at 1440 and 390:
- `part-form-*`: as the form opens
- `part-form-litre-*`: «2,5» on «լ»
- `part-form-whole-error-*`: back to «հատ», with the error under the control
- `part-form-info-*`: the (i) open
- `part-form-set-*`: «հավաքածու» chosen

Dark, for the review's check: `part-form-info-390-dark.png`, `part-form-set-768-dark.png`, `part-form-set-390-dark.png`.

Measured in the browser at 1440, 768 and 390: no radio label is cut; the options are 36 px with a mouse and 44 px on
touch; the popover stays inside the gutter (1416 of 1440, 752 of 768, 374 of 390).

## Review

There were 10 findings: 9 fixed, 1 deferred (B-026, a server text), and 1 part of a finding kept (a mount test of
PartForm). Details are in `review.md`. One new line was added to `program/review/README.md` § Check.

## Deviations

- The ticket gives the placeholder as «Նվազագույն քանակ, հատ». That text is kept wherever it fits. With «հավաքածու»
  (at every width the panel has) the placeholder is «Նվազագույն քանակ», with «հավաքածու» beside it as the suffix. G-UX-25
  allows «the option's name as the placeholder or suffix», and the ticket also says «shorten nothing / cut nothing».
- The control's label changed from «Միավոր» to «Միավոր և նվազագույն քանակ», so a typed number keeps a visible name
  (B-FIELD-1).
- The `/ui` kit page does not show the two new pieces yet. That page was not pre-approved; this is the same case as
  B-022.

## For the owner

Ինչ փոխվեց
- Պահեստամասի ձև → «Միավոր և նվազագույն քանակ» — ընտրված միավորն ինքն է դաշտը. նվազագույն քանակը գրվում է հենց նրա մեջ («Նվազագույն քանակ, հատ»), կողքին՝ միավորը (նախկինում՝ առանձին «Նվազագույն մնացորդ» դաշտ ներքևում)
- Այլ միավոր ընտրելիս դաշտը տեղափոխվում է այնտեղ, գրված թիվը մնում է
- «հատ» / «հավաքածու»-ի համար կոտորակ չի ընդունվում. պատճառը գրվում է հենց կառավարման տակ
- «հավաքածու»-ի կողքին (i) կոճակ՝ կարճ բացատրությամբ. փակվում է Esc-ով կամ դրսում սեղմելով
- Հեռախոսում ոչ մի միավորի անուն չի կտրվում. ընտրվածը, եթե տեղ չունի, անցնում է նոր տող

Ստուգման ցանկը՝ բրաուզերում.

```zipup-checks
ticket: AS-014
list: the part form's unit and minimum
where: php artisan serve → http://127.0.0.1:8000
- Պահեստ → «Նոր պահեստամաս» → «Միավոր և նվազագույն քանակ» | «հատ»-ը դաշտ է՝ ներսում «Նվազագույն քանակ, հատ»
- նույն տեղում՝ գրել «2», ընտրել «լ» | դաշտը տեղափոխվեց «լ», «2»-ը մնաց
- «լ»-ում գրել «2,5», ընտրել «հատ» | կառավարման տակ՝ «Քանակը պետք է ամբողջ թիվ լինի (հատ)»
- «հատ»-ում փորձել գրել «1,5» | ստորակետը չի ընդունվում, պատճառը տակը
- «հավաքածու»-ի կողքի (i) | բացատրությունը բացվում է, Esc-ով և դրսում սեղմելով փակվում
- հեռախոս (390), նույն ձևը | ոչ մի անուն կտրված չէ, (i)-ի բացատրությունը էկրանից դուրս չի գալիս
- տեղադրված պահեստամաս → «Խմբագրել» | մյուս միավորներն անջատված են, նվազագույնը՝ խմբագրվող, տակը՝ «Միավորը չի փոխվում…»
```

### Landing

The dry run was done in a throwaway worktree of `main`: `git merge --no-ff --no-commit as-014`, then
`git merge --abort`, then the worktree was removed. Result: **clean**.

The planner lands:

```zipup-owner
id: AS-014-land
kind: git
cwd: /home/mush/projects/autoservice
run: git merge --no-ff as-014 && npm run build && git worktree remove /home/mush/projects/.work/as-014/wt && git branch -d as-014 && rm -rf /home/mush/projects/.work/as-014
does: lands AS-014 on main, builds the front, removes the ticket's worktree, branch and folder
expect: a merge commit, «✓ built», no errors
reversible: yes, before the clean-up (git revert -m 1 of the merge)
```
