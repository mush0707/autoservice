# AS-017 — report (2026-12-12)

The CSV import takes the person's files and gives a sample per kind (D-AS-31). Ran on **Opus 5.5** (the ticket says
sonnet / medium). Branch `as-017` from `main` 44825cf (AS-016 landed, 8f3c80e), worktree
`/home/mush/projects/.work/as-017/wt`. The session was cut off once after be31ce7 and resumed from the clean tree.

| Commit | What |
|---|---|
| `882507e` | Server: `ImportRequest` (the files per kind: `.csv`, ≤ 5 MB, not empty, UTF-8, the importer's columns, a row; the apply takes the `token` alone), `ImportController` (the dry run keeps the files under `imports/<user>/<token>/` in the private disk; the apply runs and deletes them; `DELETE /warehouse/import/{token}`; `GET /warehouse/import/sample/{type}`), `Samples` (from `PartsImporter::COLUMNS`), `PartsImporter::runFiles` + `header()` (the BOM); texts HY / EN; `ImportUploadTest`; the routes' counts |
| `be31ce7` | The window's first step (`ImportModal.vue`, `importFiles.ts`): three kinds, each `TFileDrop` and «Ներբեռնել նմուշ»; `TSteps`; errors under their kind; «Հետ» and leaving drop the checked files; the errors table names the kind; `import-files.test.ts`; B-IMPORT-2, -5 amended, B-IMPORT-9 added |
| `e727e1f` | The review's fixes: the real upload limit in the message and a 5 MB check in the window; «;»-separated files read; Excel's «?» CSV refused as not UTF-8; stale checks pruned; `TFileDrop`'s `name` (B-FILE-7); README; review/README § Check (two lines) |
| `23edb16` | review.md, BACKLOG B-024, B-025, the shots |

## What was done

- **The upload (item 1).** Step «Ֆայլեր» shows Պահեստամասեր, Նյութեր, Աքսեսուարներ, each its file field (a drop on a
  desktop / tablet, «Ընտրել ֆայլ» everywhere; on a phone the words say «Ընտրեք .csv ֆայլը»); «Ստուգել ֆայլերը» is on
  only with a file. Refused under its kind, in words to act on: not `.csv`, over 5 MB (the window says so before
  sending), empty, not UTF-8 (also Excel's plain «CSV», whose Armenian is «?»), no row under the header, the header
  lacking columns (named). A header with Excel's byte-order mark, more columns, or «;» separators reads. The checked
  files stay on the server under the dry run's token, the person's own; the apply sends the token alone (B-IMPORT-5) and
  deletes them; «Հետ», closing the window or a new dry run deletes them; anyone's left over a day goes at the next dry
  run. `as:import-parts` and its folder are unchanged; the window no longer offers the folder.
- **The samples (item 2).** `parts-sample.csv`, `materials-sample.csv`, `accessories-sample.csv`: the importer's eight
  columns as the header (generated from `PartsImporter::COLUMNS`) and two rows each of Changan / Deepal / Nevo (no BYD),
  in UTF-8 with a BOM so Excel shows Armenian. On the dev library the samples check as new rows, no errors.
- **The law (item 3, D-AS-17).** B-IMPORT-2 (the person's files and their refusals), B-IMPORT-5 (the token; the files
  deleted after the apply, on «Հետ», on leaving, on a new check), B-IMPORT-9 (the sample), B-FILE-7 (named file fields).

## Tests

- `php artisan test`: **259 passed** (`ImportUploadTest` 12 new: the samples' header equals the importer's, never BYD;
  the samples check as new and apply; one file is enough; each refusal on its kind; PHP's upload refusal names the real
  limit; «?» CSV; «;» CSV; BOM and more columns; the apply takes no file and only one's own token; a spent token;
  a new check drops the earlier; the prune; leaving; 403 and the login for the three routes. Updated: the import's
  old folder tests, the routes' counts 64 → 66 and 37 → 39).
- `npm test`: **220 passed** (`import-files.test.ts` 10: the pure step; the three kinds with their samples; check only
  with a file, sending only it; the refusal under its kind and gone with a new file; apply by the token alone; «Հետ»
  and closing drop the files; a spent token's refusal; 5 MB refused before sending; the named button).
- `npm run build`: clean. `law.test.ts` green.
- Shots (Playwright, Chromium, the worktree's build on `autoservice_dev`, dry runs only — nothing written; the checked
  files deleted by «Հետ»), `data/`, light: `files-{1440,390}` (the step), `refused-{1440,390}` (a `.txt` refused under
  Աքսեսուարներ), `report-{1440,390}` (the parts and materials samples: 4 new, 0 errors). At 390 the page's width stays
  390 (no sideways scroll); each «Ներբեռնել նմուշ» is 168 × 46 px.

## Review

An independent reviewer (opus) read the diff: 11 findings — 9 fixed, 2 deferred (B-024: the 413 of several files over
PHP's `post_max_size`; B-025: a second tab's check during an apply), 1 kept (the sample can be applied for real — by
design). [review.md](review.md).

## Deviations

- Opus 5.5, not sonnet.
- The kit's `TFileDrop` got a `name` prop (the ticket allows the kit «if TFileDrop lacks something»; B-FILE-7).
- `PartsImporter`'s entry changed (a file list, the BOM, the «;» separator); its rules of what a row means did not.
- The window uses the kit's `TSteps` instead of its own steps list (B-ARCH-1).

## For the owner

Ինչ փոխվեց
- Պահեստ → «Ներմուծել CSV» → «Ֆայլեր» — երեք տեսակ՝ Պահեստամասեր, Նյութեր, Աքսեսուարներ, ամեն մեկն իր ֆայլի դաշտով (համակարգչում՝ քաշել-գցել, ամենուր՝ «Ընտրել ֆայլ») (առաջ՝ ֆայլերը կարդացվում էին սերվերի թղթապանակից, ընտրել չէր լինում)
- Ամեն տեսակի կողքին «Ներբեռնել նմուշ» — ներբեռնվում է .csv՝ սյունակներով և երկու օրինակ տողով, Excel-ում բացվում է հայերենով (առաջ՝ երեք ֆայլի անուն, որոնք չէր լինում ներբեռնել կամ տեսնել)
- «Ստուգել ֆայլերը» — միանում է գոնե մեկ ֆայլ ընտրելուց հետո
- Սխալ ֆայլը (.txt, դատարկ, 5 ՄԲ-ից մեծ, ոչ UTF-8, առանց պետք սյունակների) մերժվում է հենց իր տեսակի տակ՝ ասելով ինչ անել, պակասող սյունակները՝ անուններով
- Ստուգման արդյունքում սխալների աղյուսակը ցույց է տալիս տեսակը (Պահեստամասեր…)՝ ֆայլի անվան փոխարեն
- «Կիրառել N տող» — կիրառում է հենց ստուգված ֆայլերը․ «Հետ» կամ պատուհանը փակելը ստուգվածը ջնջում է սերվերից

Նշում․ նմուշի տողերը հորինված կոդերով են․ ստուգման համար բավական է «Ստուգել ֆայլերը», «Կիրառել»-ը դրանք իսկապես կավելացնի գրադարան։

Landing. I ran the dry run myself: `git merge --no-ff --no-commit as-017` in a throwaway worktree of `main` at
`cbbad74` came out **clean** (30 files; `program/review/README.md` merged automatically). I removed that worktree
afterwards. No migration. The planner lands it, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-017
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-017/wt
git -C /home/mush/projects/autoservice branch -d as-017
rm -rf /home/mush/projects/.work/as-017
cd /home/mush/projects/autoservice && npm run build   # no migration
```

A real server needs PHP's `upload_max_filesize ≥ 5M` and `post_max_size ≥ 16M` (README). On this machine's PHP the
limit is 2 MB a file, and the refusal says so. The samples are far smaller.

The click-through list:

```zipup-checks
ticket: AS-017
list: the CSV import from your own files, a sample per kind
where: http://127.0.0.1:8000 after the landing — a 1440 window, then a phone (390) in the browser's device mode
- Պահեստ › «Ներմուծել CSV» | three kinds — Պահեստամասեր, Նյութեր, Աքսեսուարներ — each a file field and «Ներբեռնել նմուշ»; no server folder
- «Ներբեռնել նմուշ» on each kind | a file `<kind>-sample.csv`; it opens in Excel with its columns and two rows in Armenian
- «Ստուգել ֆայլերը» with no file | off
- choose the three samples › «Ստուգել ֆայլերը» | the dry run: 6 new, 0 errors (only check; «Կիրառել» would add the samples' parts for real)
- «Հետ» › under Աքսեսուարներ choose any .txt › «Ստուգել ֆայլերը» | refused under Աքսեսուարներ: choose a .csv, «Պահպանել որպես» → «CSV UTF-8»
- choose another file under Աքսեսուարներ | the refusal goes
- close the window at the dry-run step | the guard asks first; then the window closes
- a phone (390) › Պահեստ › «⋯» › «Ներմուծել CSV» | the same three kinds, «Ընտրեք .csv ֆայլը», no sideways scroll
```
