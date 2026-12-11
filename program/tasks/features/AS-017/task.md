# AS-017 — the CSV import takes the person's files and gives a sample (D-AS-31)

| Field | Value |
|---|---|
| Type / version | feature · Unassigned |
| Branch | `as-017` from `main` **after AS-016 has landed** (its fixtures lose BYD) in `/home/mush/projects/.work/as-017/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / medium; say in the first answer which model the chat runs on |
| Complexity | 2 — the import's first step, an upload and three samples |
| Depth | `standard` — `app/Http/Controllers/Warehouse/ImportController.php`, the importer's entry, `resources/js/warehouse/ImportModal.vue`, feature tests of the upload, the samples and their refusals, Vitest of the step, `law.test.ts`, `npm run build`; shots of the first step at 1440 and 390, light |
| Needs | AS-016 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `program/design/behaviours.md` § 0, § 1, § 15 (B-IMPORT-1…8), B-FILE-*; `app/Console/Commands/ImportParts.php` and the importer it calls; `resources/js/orders/ImportModal.vue` (the invoice's upload — the kit's `TFileDrop` already used there) |
| Pre-approved | the import's controller and routes (a sample download route names `warehouse.parts.import`); `ImportModal.vue`; the kit only if `TFileDrop` lacks something; `resources/js/i18n/{hy,en}.ts`, `lang/{hy,en}/app.php`; `behaviours.md` B-IMPORT-2 (and a rule for the samples); the tests |
| Not pre-approved | the importer's rules of what a row means (D-PX-961…); `as:import-parts` stays as it is; a migration (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-31), on the import window's three file names: «ներմուծել csv-ն կարծես օրինակներ ունի, բայց
դրանք չեմ կարողանում ներբեռնել կամ տեսնել»; then chose «Վերբեռնել + նմուշ»: the person uploads their own file and each
kind has «Ներբեռնել նմուշ».

## Task
1. **The upload.** Step 1 «Ֆայլեր» shows the three kinds (Պահեստամասեր, Նյութեր, Աքսեսուարներ), each a drop zone /
   button (`TFileDrop`, drag-and-drop on a desktop / tablet, a button on a phone) taking one `.csv` (UTF-8, the
   importer's columns); at least one file to go on. A wrong type, an empty file, a file over 5 MB or with the wrong
   header row is refused on its kind in words the person can act on (G-UX-05: which columns are missing). The uploaded
   files go to the dry run (B-IMPORT-3) and the apply (B-IMPORT-5) exactly as the folder's did — kept in the private
   disk for the run, deleted after the apply or on leaving. The server's folder is no longer offered in the window
   (the artisan command keeps it).
2. **The samples.** Beside each kind «Ներբեռնել նմուշ» downloads `<kind>-sample.csv`: the header row and two real-looking
   rows (Changan / Deepal / Nevo — never BYD, D-AS-28), generated from the importer's columns so it never drifts.
3. **The law (D-AS-17).** B-IMPORT-2 amended (the person's files, a sample per kind); B-IMPORT-5 holds (a new upload
   asks for a new dry run). `law.test.ts` green.
4. **Tests.** Feature: the upload's refusals, the sample's header equals the importer's, the permission's refusal for
   both routes; the dry run on an uploaded file; Vitest of the step (go on only with a file, the refusal on its kind).

**Acceptance (the owner clicks):** Պահեստամասեր → «Ներմուծել CSV»: three kinds, each with «Ներբեռնել նմուշ» — the file
opens in Excel with its columns; upload the sample back → «Ստուգել ֆայլերը» → the dry run shows its two rows as new;
upload a .txt — refused under its kind.

## Items
1. The upload and the samples (server), their feature tests.
2. The window's first step; the texts; Vitest.
3. The law's rules.
4. `php artisan test`, `npm test`, `npm run build` green; the shots.
5. **Review** — the reviewer (files from the person).
6. **Report** — with the landing block and the click-through list.

## Done when
- The import works from the person's files, a sample per kind; the tests and the build green; the report and the
  ledger written on `as-017`.
