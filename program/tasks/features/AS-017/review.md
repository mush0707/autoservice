# AS-017 — review

## Review 2026-12-12 (independent reviewer subagent, opus)

The diff `44825cf..be31ce7` against the ticket, `program/review/README.md`, `CLAUDE.md`,
`behaviours.md` § 0, § 1, B-IMPORT-*, B-FILE-*. Eleven findings; each checked against the code before its verdict. The
reviewer found clean: the token's path (uuid on apply and on leave, under the person's own folder), the three routes'
permission, files refused on the apply, the size message keyed by field, the samples checking as new on the seeded
library (none of their codes in TR-693's CSVs), the dry run's one rolled-back transaction.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. The 5 MB promise against PHP's 2M `upload_max_filesize`: a 3 MB file failed as `uploaded` with «maybe over 5 MB» | `ImportRequest::messages`, `limitMb`; `lang/*/app.php` `import_uploaded`; `ImportModal::check`; README | Fix: the `uploaded` refusal states the server's real limit (`min(5 MB, upload_max_filesize)`); the window refuses a file over 5 MB under its kind before sending; README names the ini values a server needs (`upload_max_filesize ≥ 5M`, `post_max_size ≥ 16M`). The 413 of several files over `post_max_size` → Deferred (below) | e727e1f |
| 2. Excel where the decimal point is a comma writes «;»: the header read as one field, all eight columns «missing» | `PartsImporter::separator`, `file`; `ImportRequest::problem` | Fix: the separator is read from the first line («;» with no comma → «;»), in the check and in the importer's entry (not its row rules) | e727e1f |
| 3. Excel's plain «CSV» writes «?» for Armenian; valid ASCII passed the UTF-8 check and would import «????» | `ImportRequest::problem` | Fix: a file with «???» and no Armenian letter is refused as not UTF-8 (the same words) | e727e1f |
| 5. Checked files left for nobody (a closed tab; a dry run that threw after storing) | `ImportController::store`, `prune` | Fix: a dry run that throws deletes its folder; every dry run deletes anyone's checked files older than a day. A scheduled prune is not needed while the import is the only writer | e727e1f |
| 6. README still described the server's folder | `README.md` (the warehouse's actions; what a screen keeps) | Fix: the routes, the token, the samples, the ini values | e727e1f |
| 7. A wrong test file named in a comment | `importFiles.ts` | Fix | e727e1f |
| 8. Three identical «Ընտրել ֆայլ» / ✕ for a screen reader; the refusal not tied to them | `TFileDrop` (kit), `ImportModal` | Fix: the kit's `name` prop names the button and the ✕, `aria-describedby` ties the refusal; B-FILE-7 added | e727e1f |
| 9. Test gaps: PHP's `uploaded` refusal; closing at the report drops the files; a spent token's refusal shown | `ImportUploadTest`, `import-files.test.ts` | Fix: those three, plus «;», «?», the prune and the 5 MB check in the window | e727e1f |
| 11. «5120 ԿԲ (5 ՄԲ)» hard-coded beside `:max` | `lang/*/app.php` `import_big`, `import_uploaded` | Fix: `:mb` from `FILE_KB` and from the real limit | e727e1f |

### Deferred

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1 (rest). Several files over `post_max_size` → Laravel's 413 page, no word in the window | `bootstrap/app.php`, `ImportModal` | Real; on a default PHP only three files of ~3 MB at once; each file over 5 MB is refused in the window already | BACKLOG B-024 — before a real server unless `post_max_size ≥ 16M` |
| 4. A second tab's dry run deletes the files of an apply running in the first | `ImportController::store` | Real, rare (one person, two tabs, at once); the apply is one transaction, so nothing is half-written — it rolls back with a 500 | BACKLOG B-025 |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 10. The sample's invented codes can be applied into the real library | `Samples::ROWS` | Real, by design: the sample is a shape to fill, and «Կիրառել» is a deliberate press after the report. The click-through list checks the dry run only and says so | report.md, «For the owner» |
