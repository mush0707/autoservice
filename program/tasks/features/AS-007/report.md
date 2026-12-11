# AS-007 — report (2026-12-11)

A part's main code is now required, and it changes only in its own window, which keeps a history like the price's
(D-AS-10, D-AS-11). The session ran on **Opus 5.5** (opus / high, as the ticket asks), on branch `as-007` in
`/home/mush/projects/.work/as-007/wt`. Commits: `54197ed` (the server), `48e0018` (the windows, the pages, the law),
`68800bc` (docs, shots, one button's words), `ca1acfc` (the review's fixes), and this report's commit.

## What was done

1. **The database and the service.** `part_code_changes` has the columns the ticket lists: id; part_id → parts,
   cascade; old_code and old_code_norm, both null for the first code, old_code_norm indexed; new_code; user_id → users,
   restrict; created_at as timestamptz. It is indexed on part_id, created_at desc. Code that uses it: the model
   `PartCodeChange` and `App\Warehouse\Code\CodeService`. `change()` locks the part's row. In one transaction it writes
   `parts.oem_code`, the `oem` row in `part_codes`, the removal of the old main code's row and the history row. The same
   code (case, spaces and dashes ignored) writes nothing. It refuses an empty code, a code with no letter or digit, a code
   over 64 characters, and a code another part of the same brand holds now (with that part's name). `history()` reads in
   Asia/Yerevan.
2. **The route.** `PUT warehouse/parts/{part}/code` sits behind `warehouse.parts.manage`, with `CodeRequest` and
   `CodeController`. The optional prop `codeHistory` holds the current code, the other codes and the rows. On the
   part's page it is the part's own history; on the list, the `X-Code-Part` header names the part.
3. **The rule «a part has its code».**
   - `PartRequest` requires `oem_code` on create and excludes it on update, and `PartService::update()` keeps the
     part's code.
   - The entry requires `new_part.oem_code`, and a code refusal lands on `new_part.*`. It refuses on `part_id` a part
     whose `oem_code` is null.
   - The import makes a new row without `oem_code` a row error. It never sets the main code of a part already in the
     library, and it recognises a part by an old code (no duplicate).
4. **The search and the filter.** `PartSearch` also matches `old_code_norm`. `oldHits()` names the old code for a part
   found only that way («հին կոդ … → …»), in the list and in `lookup/parts` (`old_code`). `?code=none` lists the parts
   with no main code, and `noCodeCount` gives the count under the other filters.
5. **The law** (`program/design/behaviours.md`, B-ARCH-6):
   - New: B-CODE-1…10, a block of its own (why: [decisions.md](decisions.md)), B-AUTO-12 (an item that cannot be
     picked) and B-STOCK-23.
   - Amended: B-PARTFORM-1 and -2, and B-STOCK-20.
   - § 15's head and § 17's kit map now include these.
   - `law.test.ts` is green.
6. **The front.**
   - `CodeModal.vue` (K1) opens from four places: a row's «⋯» → «Կոդ», the part's page (beside the code: «Փոխել»,
     «Ավելացնել կոդ», or «Պատմություն» for someone who only reads), the form, and `?code=1`.
   - `PartForm.vue` requires the code for a new part. On an edit it shows the code read-only, with «Փոխել» / «Տալ կոդ».
   - `EntryModal.vue`:
     - The new part takes its name, its kind and its code; the code is prefilled when the typed text looks like one.
     - A part without a code appears greyed with «Կոդ չկա» and «Տալ կոդ →».
     - A fixed part without a code says why and is not sent.
   - `Parts.vue` adds the bar's filter «Կոդ» → «Կոդ չկա» with its count, the badge, the row's «Կոդ», and the old-code
     line.
   - Kit: `TAutocomplete` gains `disabled` / `action` (B-AUTO-12).
   - `codes.ts` holds the page logic.

## Tests

| Command | Result |
|---|---|
| `flock … php artisan test` | 166 tests, 1635 assertions passed |
| `flock … npm test` | 14 files, 137 tests passed |
| `flock … npm run build` | clean (vue-tsc + vite) |

**New tests:**
- `tests/Unit/Warehouse/CodeServiceTest.php` covers:
  - the change and its moved `oem` row
  - the same code writing nothing
  - the first code, and another code becoming the main one
  - each refusal on its field
  - the brand rule, with another brand free
  - an old code free for another part yet still finding its own
  - the order and the Yerevan clock
  - the delete cascade
- `tests/Feature/Warehouse/CodeRoutesTest.php` covers:
  - the save and its flash id
  - the same code
  - every refusal
  - 403 and the guest
  - the history only on a partial reload (the page, and the list's header)
  - the form: create without a code refused, and an edit never changing the code
  - an edit of a part without a code
  - the list and `lookup/parts` by an old code
  - the filter and its count
- `EntryRoutesTest`: a new part's code, the code refusals and the brand rule; a part without a code refused.
- `PartsImporterTest`: the new row without a code; a codeless row matching a part already in the library; the main code
  never changed by the import; a re-import after K1 with no duplicate.
- Vitest: `codes.test.ts` (the window's off-save, «looks like a code», the holder); the autocomplete's disabled item
  and its cursor.

**Changed tests:**
- The test builder gives a part a code by default.
- The import fixtures gave three rows a code, and one row is now kept codeless on purpose.
- The route counts are now 42 / 37, and `SchemaTest` covers the new table.

**Browser run** (the worktree's server on :8007, Playwright with the machine's chromium 1248), at 1440, through the
owner's path:
- Պահեստամասեր `?code=none` → the first row's «⋯» → «Կոդ» → `AS007-K1-1` → the history shows «— → AS007-K1-1», and
  the filter drops it (304 → 303).
- The part's page «Փոխել» → `AS007-K1-2` → the history shows both rows (you, now), and the page shows the new code.
- A search by `AS007-K1-1` finds the part with «հին կոդ AS007-K1-1 → AS007-K1-2».
- `C857F260202-0800` (another Deepal part's code) → refused, with «Բացել «Առջևի կայունացուցիչի ձգաձող» →».
- «Նոր պահեստամաս» without a code → «Կոդը պարտադիր է».
- «Մուտքագրել» → «ցեխապաշտպան» → 5 greyed rows «Կոդ չկա · Տալ կոդ →». Pressing one opens the part's page with its code
  window open.
- «+ Նոր պահեստամաս «SA9Z-0000777»» → the code field holds it and the name is empty.
- The form's «Տալ կոդ» → the panel closes and the code window opens.
- A part with only a supplier's code → its code is offered.
- A fixed part without a code (`?put=1`) → the reason under it.
- No page error.

**Shots** (`data/`, files only; nobody looked at them in the chat):
- The filter (`<w>-<theme>-filter.png`), the code window with its history (`-code.png`), the form (`-form.png`) and the
  entry's new part (`-entry-new.png`), at 1440 / 768 / 390, light and dark.
- Plus `1440-light-code-en.png` and the path's six (`-code-k1`, `-oldcode`, `-code-taken`, `-form-new`,
  `-entry-nocode`; its `-entry-new` was overwritten by the series shot of the same name).
- 30 files in all. Each shot was checked for sideways scroll and page errors: there were none.

## Review

The reviewer subagent (opus) wrote [review.md](review.md): 5 findings (2 major, 3 minor), all fixed in `ca1acfc`. The
majors:
- the entry with a fixed part without a code failed silently
- a re-import after a code change made a duplicate part

There are 0 deferred, rejected, kept-as-is or owner findings. Three lines were added to the review's § Check.

## Deviations

- **The count is 304, not 272.** The acceptance says 272 → 271. On the dev data it is 304 → 303, because the 32 parts
  with only a supplier's code have no main code either; the ticket's own reading counts them as «Կոդ չկա». None of
  them has an `oem` code, so K1 offers their supplier codes, marked as such ([decisions.md](decisions.md)).
- **The form's main-code button reads «Տալ կոդ», not «Ավելացնել կոդ»**, because that word is the other codes' button in
  the same form. The part's page says «Ավելացնել կոդ».
- **The import no longer fills a null main code** on a part already in the library (B-CODE-9: only K1 changes it).
- **Outside the Pre-approved list:**
  - `resources/js/ui/TAutocomplete.vue` and `logic/autocomplete.ts` (B-AUTO-12, needed by the entry's greyed parts)
  - `resources/js/warehouse/codes.ts`, `types.ts`
  - `resources/css/app.css` (two rules, no token)
  - `tests/Fixtures/import/*.csv`
  - `program/review/README.md` (three § Check lines)
  - `program/analysis/README.md` (the index line)
  - `decisions.md`
- **The dev database `autoservice_dev` was migrated** (`part_code_changes`). The browser run left real rows there: the
  part «15.6 դյույմանոց էկրանի կոփված ապակուց պաշտպանիչ» (Deepal) now has the code `AS007-K1-2` and two history rows.
  The owner sees this while clicking through, and the filter shows 303.

## For the owner

Ինչ փոխվեց
- Պահեստամասերի ցանկ — ֆիլտր «Կոդ» → «Կոդ չկա»՝ թվով. առանց կոդի տողերն ունեն նարնջագույն «Կոդ չկա» նշան (առաջ՝ դրանց փոխարեն երևում էր այլ կոդ կամ «—»)
- Պահեստամասերի ցանկ — տողի «⋯» → «Կոդ»՝ ներկա կոդ, նոր կոդ, պատմություն՝ ամսաթիվ-ժամ, ով, հին → նոր (առաջ՝ չկար)
- Պահեստամասի էջ — կոդի կողքին «Փոխել» («Ավելացնել կոդ», եթե չունի, կամ «Պատմություն»՝ դիտողի համար) բացում է կոդի պատուհանը (առաջ՝ կոդը միայն ցույց էր տրվում)
- Կոդի պատուհան — նույն ապրանքանիշի այլ պահեստամասի կոդը մերժվում է՝ նրա անունով և հղումով. առանց կոդի պահեստամասին առաջարկվում են նրա մյուս կոդերը (առաջ՝ չկար)
- Որոնում — հին կոդով էլ է գտնում պահեստամասը՝ «հին կոդ … → …» տողով (առաջ՝ կոդը փոխելուց հետո հինը կորչում էր)
- Նոր պահեստամաս (գրադարան) — կոդը պարտադիր է. խմբագրելիս կոդը միայն կարդացվում է, կողքին «Փոխել» / «Տալ կոդ» (առաջ՝ կոդն ազատ փոխվում էր, պատմություն չկար)
- Մուտքագրման պատուհան — «+ Նոր պահեստամաս»-ը հարցնում է նաև կոդը, իսկ կոդի նման գրվածը միանգամից դնում է կոդի դաշտում (առաջ՝ միայն անուն և տեսակ)
- Մուտքագրման պատուհան — առանց կոդի պահեստամասը մոխրագույն է՝ «Կոդ չկա · Տալ կոդ →», չի ընտրվում. «Տալ կոդ»-ը բացում է նրա էջը կոդի պատուհանով (առաջ՝ ընտրվում էր)
- Ներմուծում — առանց կոդի նոր տողը սխալ է՝ «Կոդը պարտադիր է», չի ներմուծվում (առաջ՝ ներմուծվում էր առանց կոդի)

Landing. The session ran the dry run: `git merge --no-ff --no-commit as-007` in a throwaway worktree of `main` came out
**clean**, and that worktree was removed afterwards. The planner lands, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-007
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-007/wt
git -C /home/mush/projects/autoservice branch -d as-007
rm -rf /home/mush/projects/.work/as-007
cd /home/mush/projects/autoservice && php artisan migrate && npm run build
```

Before the landing, the worktree's server is up on http://127.0.0.1:8007 (sos.harutyunyan@hotmail.com / `password`).
After it, `php artisan serve` runs on http://127.0.0.1:8000.

```zipup-checks
ticket: AS-007
list: a part's code required, its window and history
where: http://127.0.0.1:8007 (before the landing) · http://127.0.0.1:8000 (after)
- Պահեստամասեր → filter «Կոդ» → «Կոդ չկա» | 303 rows (304 less the one the test run gave a code), each with «Կոդ չկա»
- one row «⋯» → «Կոդ» → a code → «Պահպանել» | the history shows you, now, «— → code»; closed, the badge is gone and the count is one less
- a part's page → «Փոխել» beside the code → a new code | the history shows old → new; the page shows the new code
- the search by the old code | the part, with «հին կոդ … → …»
- the code window → a code another part of the same brand has | refused, with its name and «Բացել «…» →»
- «Նոր պահեստամաս» with no code | «Կոդը պարտադիր է» under the code
- «Խմբագրել» on a part | the code read-only with «Փոխել» (or «Տալ կոդ»), which opens the code window
- «Մուտքագրել» → a part without a code (e.g. «ցեխապաշտպան») | greyed, «Կոդ չկա · Տալ կոդ →», cannot be picked; «Տալ կոդ» opens its page with the window
- «Մուտքագրել» → «+ Նոր պահեստամաս» | asks the name, the kind and the code
- HY / EN, light / dark, 1440 / 390 | the windows fit, nothing scrolls sideways
```
