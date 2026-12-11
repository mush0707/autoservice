# AS-007 — decisions

The owner's answers are in `task.md` (Q1–Q4 (a), D-AS-11). The technical choices this ticket took:

- **The law: a block of its own, B-CODE-1…10**, not B-PRICE generalised. The window's shape is the same (B-CODE-1 says it
  is the price window's mechanism), but a code has rules a price does not: the brand rule with the holder's link, the
  read-only field in the form, the other codes offered to a part without one, the search by old codes, the filter.
  B-PRICE's ids stay as they are (B-ARCH-6).
- **A part without its main code** is `parts.oem_code` null — 304 on the dev data: the 272 without any code and **the 32
  with only a supplier's code** (none of them has an `oem` code). All 304 read «Կոդ չկա», sit under the filter and cannot
  be entered (the planner's reading). Their code window offers their other codes as one-press choices with the type
  («JML-BYD-0002 · Մատակարարի»); the person still saves. A supplier's code is not made the main code on its own.
- **The old main code leaves `part_codes`** when K1 changes it, so C4 holds against current codes only and another part of
  the brand may take it. The part stays findable through `part_code_changes.old_code_norm` (the list, `lookup/parts`, the
  entry, the import's «same part» lookup).
- **Creating a part writes no code history** (as the import writes no price history): the history is of changes, and its
  first row is the first change. A part that gets its first code through K1 has «—» as its old code.
- **The import never sets a main code on a part already in the library.** Before, it filled a null `oem_code`. A row's
  OEM codes join the part's codes, and K1 offers them.
- **The entry's «Տալ կոդ»** closes the entry (through the guard when dirty) and opens the part's page with `?code=1`
  (used once), not a window over the entry (B-MODAL-10, B-STOCK-23). The same goes for the library form's «Փոխել» /
  «Տալ կոդ»: the panel closes, then the code window opens.
- **«Looks like a code»** (`looksLikeCode`, the entry's «+ Նոր պահեստամաս «…»»): one word of 4–64 Latin letters, digits
  and «- . /» with at least one digit. Such text goes to the code field; anything else goes to the name.
- **The form's button for a part without a main code reads «Տալ կոդ»**, because «Ավելացնել կոդ» is already the other
  codes' button in the same form. The part's page keeps «Ավելացնել կոդ», as the ticket says.
- **The filter's count** is what «Կոդ չկա» would list under the list's other filters (search, section, archive). It
  comes back with every list visit.
