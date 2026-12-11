# AS-007 — review

## Review 2026-12-11 (reviewer subagent, opus)

The reviewer read the diff `6fa7db0..48e0018`+`68800bc` against the ticket, `codes.md` and `program/review/README.md`:
5 findings (2 major, 3 minor). Every one was checked against the code; all are fixed in `ca1acfc`. Three new classes of
finding are now lines in the review's § Check.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| 1. A part without its code, fixed in the entry (its page's «Տեղադրել», `?put=1` from Քիչ մնացորդ): the server's `part_id` refusal was drawn nowhere — the save failed with nothing said | `resources/js/warehouse/EntryModal.vue` (fixed part block, `submit()`) | Fix — real (confirmed in the browser before the fix). Now the window says under the fixed part «Այս պահեստամասը կոդ չունի․ նախ տվեք կոդը…» and refuses before the server; `err('part_id')` is drawn there too (B-STOCK-23) | `ca1acfc` |
| 2. The import's «same part» ignored old main codes: after K1, a re-import of the old row made a duplicate part | `app/Warehouse/Import/PartsImporter.php` `samePart()`, `row()` | Fix — real. With no current holder, the part that held the code is the same part. Its old code is not added back to its codes. Test `test_a_row_with_a_code_the_part_left_is_still_that_part_never_a_duplicate` | `ca1acfc` |
| 3. The «Կոդ չկա» count did not follow a search or a filter (not in the list's partial reload) | `resources/js/Pages/Warehouse/Parts.vue` `useListQuery` | Fix — `noCodeCount` added to `only` | `ca1acfc` |
| 4. «Տալ կոդ» navigated without the 150 ms press (B-PRESS-4) | `EntryModal.vue` `giveCode()` | Fix — through `afterPress` | `ca1acfc` |
| 5a. With every found item disabled, the cursor started on a disabled item whose Enter leaves the window, though a create row could be picked (B-AUTO-12) | `resources/js/ui/logic/autocomplete.ts` `run()` | Fix — the cursor starts on the create row. The create row is read as it will stand once loading ends. Vitest added | `ca1acfc` |
| 5b. The refusal's link could name a part whose code only contains the refused one | `resources/js/warehouse/codes.ts` `pickHolder()` | Fix — the part whose main code equals the refused one comes first (Vitest). A part that holds it as an *other* code is still found by the first same-brand hit, which is the case the form had before | `ca1acfc` |
