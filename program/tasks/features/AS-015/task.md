# AS-015 — an empty part search shows the 10 latest parts (D-AS-27)

| Field | Value |
|---|---|
| Type / version | feature · Unassigned |
| Branch | `as-015` from `main` **after AS-013 has landed** in `/home/mush/projects/.work/as-015/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / medium; say in the first answer which model the chat runs on |
| Complexity | 1 — one lookup and two fields |
| Depth | `standard` — `app/Http/Controllers/Warehouse/LookupController.php` (`parts`), `resources/js/warehouse/EntryModal.vue`, `resources/js/Pages/Orders/Form.vue`, a feature test of the lookup, Vitest if the kit changes, `law.test.ts`, `npm run build`; a shot of the entry's open empty field at 1440 and 390 |
| Needs | AS-013 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `program/design/behaviours.md` § 0, § 1, § 9 (B-AUTO-1…13), § 15 (B-STOCK, B-ORDER); `LookupController.php`; `resources/js/ui/TAutocomplete.vue`, `useAutocomplete` |
| Pre-approved | the parts lookup (an empty `q` returns the latest); the two fields' `min-chars`; `TAutocomplete` only if it cannot open with an empty query; `resources/js/i18n/{hy,en}.ts`; `program/design/behaviours.md` (B-AUTO-2 and the part search's block); the tests |
| Not pre-approved | a migration, any other page (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-27), on the entry's «Պահեստամաս» field open and empty, showing «Ոչինչ չի գտնվել»:
«եթե դատարկ է՝ վերջին 10 ամենաթարմը ցուցադրիր».

## Task
1. **The lookup.** `GET /warehouse/lookup/parts` with an empty `q` returns the 10 latest parts — the parts last touched,
   newest first: the later of the part's creation and its last entry into stock (the stock movements' time); without
   a movement, its creation. Same row shape as a search (the code or «Կոդ չկա» greyed, B-AUTO-12). One query, no N+1.
2. **The fields.** The entry's part field and the order's «Ավելացնել պահեստամաս» open on focus with those 10
   (`min-chars` 0 for an empty field); typing searches as now (B-AUTO-3). A small heading over the list
   («Վերջինները» / «Latest») so the person knows it is not a search result. «Ոչինչ չի գտնվել» only after a typed
   query found nothing. The create row (B-AUTO-11) never shows for an empty field.
3. **The law (D-AS-17).** B-AUTO-2 amended: an empty part search offers the 10 latest parts (D-AS-27), the other
   libraries keep the most used; § 17 if the kit changes. `law.test.ts` green.
4. **Tests.** A feature test: an empty `q` gives 10, ordered by the last touch (a part entered today before one made
   yesterday), the permission's refusal as for the search; Vitest for the heading and the empty-field open if the kit
   changes.

**Acceptance (the owner clicks):** Պահեստ → «Մուտքագրել» → click «Պահեստամաս» without typing: the 10 latest parts
under «Վերջինները»; type a letter — the search as before. Պատվերներ → a new order → «Ավելացնել պահեստամաս» — the same.

## Items
1. The lookup and its feature test.
2. The two fields; the texts.
3. The law's rule.
4. `php artisan test`, `npm test`, `npm run build` green; the shots.
5. **Docs** — none expected.
6. **Review** — the reviewer if more than four code files changed (`standard`).
7. **Report** — with the landing block and the click-through list.

## Done when
- An empty part field shows the 10 latest; the tests and the build green; the report and the ledger written on `as-015`.
