# AS-007 — a part's code required, and its change with a history like the price (D-AS-10, D-AS-11)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-007` from `main` (`c2f294f` or later) in `/home/mush/projects/.work/as-007/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 4 — a rule over the whole library, a migration, a new window, the search, server and front together |
| Depth | `wide` — the library's shared search and form change: `php artisan test` and `npm test` whole, `npm run build`, the reviewer, shots |
| Needs | AS-002, AS-003, AS-006 — on `main` (`64b2329`) |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `program/analysis/warehouse/codes.md` (the approved change — **the source of truth**); `program/tasks/features/AS-006/{task,report,decisions}.md` (the price window — the pattern to follow); `program/design/behaviours.md` § 0, § 1, § 9, § 11, § 15 (B-PARTS, B-PARTFORM, B-PRICE, B-STOCK), § 16, § 17; `trennity/analysis/autoservice-warehouse/scenarios.md` § C; the files under Engineering |
| Pre-approved | the migration of `part_code_changes` and its model; the route `PUT warehouse/parts/{part}/code` behind `warehouse.parts.manage`; a code service under `app/Warehouse/` (beside `Price/`); `PartRequest`, `PartService`, `PartSearch`, `LookupController`, `PageController`, `StockStoreRequest` / `StockController` (the entry's new part gets a code), `PartsImporter` (a new row without a code refused); `PartForm.vue`, `EntryModal.vue` / `entry.ts`, a new `CodeModal.vue`, `Parts.vue`, `Part.vue`; the Parts list's filter «Կոդ չկա»; i18n HY / EN, `lang/{hy,en}/app.php`; `program/design/behaviours.md` (the amendments below); tests; `README.md`, `program/README.md` |
| Not pre-approved | `not null` on `parts.oem_code` while parts without a code exist; archiving or deleting the 272 parts; history for the other codes (Q3 (a)); a new permission, dependency or design token (→ STOP) |

## Request
The owner, 2026-12-11 (D-AS-10): «ապրանքը չի կարող կոդ չունենալ, դա բացառի համակարգում։ ապրանքը կարող է պատկանել մի
քանի մոդելի՝ օրինակ կան պահեստամասեր որ նույն չանգանի տարբեր մոդելների վրա ընկնում են, նաեվ ժամանակի ընթացքում
ապրանքները իրենց կոդը update են անում՝ դա մեզ մոտ պետք է աշխատի նույն մեխանիզմով՝ որով վերջում համալրեցինք վաճառքի
գնի մոդուլը».

Approved (D-AS-11): «6, 7 և Q1–Q4՝ առաջարկվածներով».

## Questions and answers
- Q1: the 272 parts without a code — A: (a) they stay, marked «Կոդ չկա» with a filter, and cannot be entered (or, later,
  ordered) until they get a code.
- Q2: which code is required — A: (a) the main code, the manufacturer's (`parts.oem_code`; for Changan its part no).
- Q3: history for which codes — A: (a) only the main code; other codes stay freely edited in the form.
- Q4: the design — A: (a) built from the kit like AS-006's price window; the owner clicks through.

## Task
**K1 — The code's window (Կոդ).** From a part's row («⋯» → «Կոդ») and its page («Փոխել» beside the code; «Ավելացնել
կոդ» when it has none), for `warehouse.parts.manage`; a person with `warehouse.view` only sees the history read-only from
the part's page. Top: the current code, the new code, «Պահպանել» (off while it equals the current one, ignoring case,
spaces and dashes). Below: the history, newest first — date and time (Asia/Yerevan), who, old → new («—» for the first
code). Refusals on the field: empty; a code another part of the same brand holds (its name and a link, as C4 / B-PARTFORM-6).
Saved: the window stays open, the new row lights at the top, one toast — exactly the price window's behaviour
(B-PRICE-*). In one transaction: `parts.oem_code`, the `part_codes` row of type `oem` for it, the history row.

**An old code still finds its part.** The part search (the list's search, `lookup/parts`, the entry's autocomplete) matches
the current code, the other codes **and the old main codes** (`part_code_changes.old_code`, normalised as `code_norm`);
a hit by an old code shows «հին կոդ <old> → <current>». The code-per-brand rule (C4) holds against current codes only.

**C3 / C4 (changed).** A new part in the library's form requires its main code (refused on the field: «Կոդը պարտադիր է»).
On an existing part the main code is read-only in the form with a «Փոխել» that opens K1; the other codes stay as they are.

**E1 (changed, AS-006).** The entry's «+ Նոր պահեստամաս» asks the name, the kind **and the code** (prefilled when the typed
text looks like a code — the planner's reading; the session decides the test and names it). A part without a code cannot
be entered: it shows in the autocomplete greyed with «Կոդ չկա» and a link to give it one (K1, for `warehouse.parts.manage`);
the server refuses it on the part's field.

**The 272.** The Parts list gets a filter «Կոդ չկա» (with its count) in the filter bar; such a row shows a «Կոդ չկա» badge.
Nothing is archived or deleted.

**The import (C7).** A new row without a code is refused as a row error («Կոդը պարտադիր է»); rows already in the library
are not touched.

**Acceptance (the owner clicks):** Պահեստամասեր → filter «Կոդ չկա» → 272 rows → one row «⋯» → «Կոդ» → a code → saved, the
badge goes, the count is 271; a part's page → «Փոխել» beside the code → a new code → the history shows you, now, old → new;
the search by the old code finds the part with «հին կոդ … → …»; a code another part of the same brand has → refused with
its name and link; «Նոր պահեստամաս» with no code → refused; «Մուտքագրել» → a part without a code → greyed, cannot be
picked; «+ Նոր պահեստամաս» there asks the code; HY / EN, light / dark, 1440 / 390.

**Out of scope:** the orders; history of the other codes; a supplier's code on a part.

## Project
Built from the kit, the same as AS-006's price window (Q4 (a)); no Claude Design round. Scenarios: K1, C3, C4, E1 of
`program/analysis/warehouse/codes.md`; C7 of trennity's `scenarios.md`. Design rules: G-UX-05, G-UX-19. Behaviour rules it
touches: B-PRICE-* (the pattern), B-PARTS-*, B-PARTFORM-1, -2, -6, B-AUTO-*, B-FILTER-*, B-BADGE-*, B-FORM-*, B-FIELD-*,
B-MODAL-*, B-TOAST-*, B-FEEDBACK-1, -3, -10. **The law is amended (B-ARCH-6):** a block **B-CODE-n** in § 15 (or B-PRICE
generalised into one «value with a history» block, if the session finds the rules identical — say which and why);
B-PARTFORM-1, -2 (the main code required, read-only on an existing part); the autocomplete's disabled item with its reason
if § 9 lacks it; § 17's kit map. `law.test.ts` green.

Tables: `parts.oem_code` (the current main code), `part_codes` (the `oem` row in step), and the new `part_code_changes`:

| column | type | notes |
|---|---|---|
| id | bigint pk | |
| part_id | fk → parts, cascade on delete | |
| old_code | string(64), null | null for the first code |
| old_code_norm | string(64), null, indexed | for the search by an old code |
| new_code | string(64) | |
| user_id | fk → users, restrict | who |
| created_at | timestamptz | when; never edited |

Index `(part_id, created_at desc)`, `old_code_norm`.

## Engineering
### Done — what exists
- `app/Warehouse/Library/PartService.php:25-48,76-96,117-145` — create / update, `holder()` (the code-per-brand check), `syncCodes()` (the main code also written as a `part_codes` row of type `oem`)
- `app/Warehouse/Library/PartSearch.php` — the search by name and code; `app/Http/Controllers/Warehouse/LookupController.php:37-44` — `lookup/parts`
- `app/Http/Controllers/Warehouse/PageController.php:107-139` — the part's props (the form's `codes` exclude the main one)
- `app/Warehouse/Price/PriceService.php`, `Warehouse\PriceController`, `routes/web.php:74`, `resources/js/warehouse/PriceModal.vue` — AS-006's price window: **the pattern**
- `app/Http/Requests/Warehouse/StockStoreRequest.php:37-40,75` — the entry's `new_part.{name_hy, kind_id}`
- `resources/js/warehouse/{PartForm,EntryModal}.vue`, `entry.ts`; `resources/js/Pages/Warehouse/{Parts,Part}.vue`
- `app/Warehouse/Import/PartsImporter.php` — the import's rows
- Data: 631 parts, 272 with no code at all (no `oem_code`, no `part_codes` row), 304 with no `oem_code`

### Planned
- The migration, the model, the code service (`change(Part, string $code, User)`), `PUT warehouse/parts/{part}/code` + its Form Request; the history prop as AS-006 does it.
- The required main code in `PartRequest` (create), read-only on update; `new_part.oem_code` in the entry; the entry refusing a part without a code; the importer's row error.
- The search by old codes; the filter «Կոդ չկա» with its count.
- **A part with other codes but no main code (32 parts):** the session reports how it treats them (the planner's reading: «Կոդ չկա» too, K1 offering one of its `oem` codes as the main one) — a choice of look → STOP if it differs.
- Tests: the route and every refusal (403, guest, each field, the brand rule), same code → no row, history order, the old code found by the search and `lookup/parts`, the form's create without a code refused, update cannot change the code, the entry's refusal, the importer's row error, the filter's count; Vitest for the window's off-save and the autocomplete's disabled item.

## Sources
- `program/analysis/warehouse/codes.md`, `program/decisions.md` (D-AS-10, D-AS-11), AS-006's ticket and report
- the files under «Done»; a count of the parts without a code on `autoservice_dev` (2026-12-11)

## Items
1. The database, the code service, the route — tests.
2. The required code: the form, the entry, the import; the search by old codes; the filter — tests.
3. The law: B-CODE-n (or the generalised block), B-PARTFORM-1, -2, B-AUTO if needed, § 17 — `law.test.ts` green.
4. The front: `CodeModal.vue` and its openers, the form's read-only code, the entry's code and disabled parts, the filter and the badge — Vitest.
5. The three test commands green; shots in `data/` — the filter, the code window with its history, the form, the entry's new part, at 1440 / 768 / 390, light and dark.
6. **Docs** — `README.md`, `program/README.md` (the warehouse's row), `codes.md`'s status «built».
7. **Review** — the reviewer (depth `wide`).
8. **Report** — with the landing block and the click-through list.

## Done when
- No new part can be saved without its main code (form, entry, import); the main code changes only in its window, with
  the history; an old code finds its part; the 272 are filtered and cannot be entered until they get a code.
- The three test commands green; the report, the review and the ledger written on `as-007`.
