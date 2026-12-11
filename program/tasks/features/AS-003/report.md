# AS-003 — report (2026-12-11)

The warehouse's screens and the Login, built on branch `as-003` (trennity TR-703) to the approved design «Car service:
Login and Warehouse» (https://claude.ai/artifact/HRUGcd3guHwMtbzhRJHxNP, D-PX-975). Base `7563024` (main, AS-001);
`as-002` (AS-002, TR-702 — the server, not landed yet) merged in at `3d7c0d9`, so landing `as-003` lands both.
Model: Claude Opus 5.5.

## What was done

- **The shell and the Login** to the design: a light sidebar with the logo's and the service's name placeholders, the
  current section tinted; the account button (avatar, name, role) and its menu with the person, the theme and the language
  as segmented controls, «Ելք». The Login: the logo and name over the card, «Մուտք համակարգ», the alerts «Դուք դուրս
  եկաք» (the server's new flash after the logout), the wrong pair (the design's words, also on the server), «Սերվերը չի
  պատասխանում» (what was typed is kept), the empty and incomplete fields on their fields, the password's eye, the
  language under the card. **A shell bug found and fixed:** Tabler hides a vertical navbar that has a top bar beside it
  unless `<html data-bs-navbar-position="combined">` — since TR-700 the menu was invisible on a desktop and the account on
  a phone.
- **Պահեստ · Պահեստամասեր** (C1, C2, C3, C5, C6, C7): the sections card (desktop) with counts, the chosen section's kinds and
  «Խմբագրել տեսակները» (names HY / EN, rename, drag or ↑ ↓ to reorder, a new kind; one save); the search over names and every
  code (the matched part highlighted, the matched other code named), the model, on a tablet / phone the section and the
  dependent kind, «Ակտիվ / Արխիվ» — all in the URL; the table (desktop), three columns (tablet), a list (phone, with
  «Վերականգնել» for an archived part); empty library, nothing found, refresh and failure states; the header's «Մակնիշներ և
  մոդելներ», «Ներմուծել CSV» («⋯» on a phone) and «Նոր պահեստամաս».
- **The part form** (side panel 620 px): names, section → kind, OEM, brand, other codes (repeatable), unit (locked while the
  part lies anywhere), price ֏, minimum, picture URL with its preview, the models by make; a code another part of the brand
  holds is said on its field with a link to that part; the guard asks before losing changes.
- **Makes and models** (wide window): makes with counts, a new make, the chosen make's models (years, parts), a model edited
  in its row, a new one in the last row. **Import**: three steps — the server folder's three CSVs, the dry run's report (new,
  updated, unchanged, errors with file / row / what to fix), «Կիրառել N տող» (off when nothing is new), the result.
- **The part's page** (D4, C4, C5): back to the list as it was, the name with its state and «Արխիվում», «Խմբագրել», «⋯»
  (archive / unarchive, delete — refused while it lies anywhere, archiving offered), «Տեղադրել»; «Որտեղ է դրված» with each
  place (a cell links to its window on Տեղեր), «Փոխել», «Տեղափոխել», the total against the minimum (a list on a phone);
  the part's data and the models it fits. `?put=1` opens «Տեղադրել».
- **The stock windows** (D1–D3, B3): «Տեղադրել» — the place picker (a cell by its code — «a0102» finds A-01-02 — or picked in
  the tree, «Ծառից», which loads the tree on demand; or a described place with the library's autocomplete and «+ Ավելացնել
  նոր …»), the stepper, the result before the save («…-ում արդեն կա 4 → կդառնա 6», «Նոր տեղ…», «Նոր նկարագիրը կավելանա
  գրադարանին»); «Փոխել» — the same number keeps the save off, 0 asks once naming what stays elsewhere; «Տեղափոխել» — to a cell
  or a description, «Ամբողջը · N», more than the place holds said on the field. A saved change lights its row, a new place
  is marked «Նոր», one toast.
- **Տեղեր** (A1–A8, B1, B2): the warehouse's name and address with «Խմբագրել»; «Բջիջներ / Բջջից դուրս»; the tree of rows and
  racks with their counts in words, «Գտնել բջիջը կոդով», «+ Շարք»; the chosen rack's cells as tiles (rename, deactivate —
  refused before the press with the busy cells named, «+ Բջիջներ» with the preview of made and skipped codes) or the chosen
  row's racks (rename, deactivate, «+ Դարակաշար»); a cell's window (`?cell=`): what lies there, rename, deactivate (refused
  while it holds stock), «Տեղադրել պահեստամաս» there; outside cells: the descriptions with counts, the chosen one's parts,
  rename, delete only when empty. Empty warehouse and failure states.
- **Քիչ մնացորդ** (D5): below the minimum, the furthest first: what is there with its state, the minimum, what is missing in
  amber, «Տեղադրել» (the part's page with its window); a list on a phone; «Բոլոր պահեստամասերը բավարար են».

**The law's rules each screen carries** (program/design/behaviours.md): the frame — B-HEADER-1…3, B-TABS-1 (amended), -3, -6,
B-PAGE-1…3, -7, -8, B-NAV-1…6; Պահեստամասեր — B-PARTS-1…11 (1, 3, 6 amended, 4 withdrawn), B-FILTER-1…34 (TFilterBar,
`useListQuery`), B-SEARCH-*, B-TABLE-*, B-ROW-1…9, B-PAG-*, B-STATE-2…11; the part form — B-PARTFORM-1…7, B-DRAWER-*,
B-GUARD-2; makes / import — B-MODAL-*, B-IMPORT-1…8 (1, 2, 4 amended); the part's page — B-STOCK-1…18 (2, 4, 7, 16 amended,
3, 6 withdrawn), B-PICKER-1…13 (1 amended), B-CONFIRM-*, B-FEEDBACK-1; Տեղեր — B-PLACES-1…13 (4, 8 amended), B-TREE-*,
B-GENERATOR-1…7 (4 amended); Քիչ մնացորդ — B-LOW-1…5 (1 amended). Every amendment is marked «amended AS-003» in the law.

**Kit additions** (with Vitest): `TDataTable` `serverPaged` / `stacked` (a phone's list by the `item` slot) / `rowClass`;
`TInput` `append` slot and `inputmode`; `TSegmented` option `alert` (the amber count); `TTree` `meta` words, `muted`,
`reveal()`.

## Tests

- `php artisan test`: **121 passed** (113 before; 8 new in `WarehouseScreensTest` — every page resolves to its Vue file, the
  picker's tree only on a partial reload, a put comes back with its row, a new description joins the library, `?cell=` /
  `?description=`, the cells' made / skipped report, the import's dry run writes nothing, the signed-out note; `LoginTest`
  follows the new words).
- `npm test`: **115 passed** (18 for the page logic — quantities in thousandths, the stock checks, the code highlight, the
  cell search, the cells plan; 7 for the kit additions, among them TTree's keyboard path — BACKLOG B-01's tree half).
- `npm run build`: clean.
- Through the real UI (a headless browser on the worktree's own database, no picture opened): login (empty, wrong pair),
  D1 by a cell code and by a new description, D2 (same number off), D3 (too much refused, then moved), C5 refused, C3 add,
  C4 conflict with the link and the guard, C2 search in the URL with the highlight, A7 cell window, A6 refused, A5 preview
  and add, A8, B1, C7 dry run — all as expected, no console error or warning; no horizontal overflow at 1440 / 768 / 390
  on any page or window.

## Review

[review.md](review.md): 26 findings — 24 fixed (`8449cb4`), 2 deferred (B-004, B-005). After the fixes: `php artisan
test` 121, `npm test` 115, `npm run build` clean, the UI flows and the 390 / 768 / 1440 overflow probes again clean.

## Deviations

- The branch holds AS-002 (merged in, not landed): landing `as-003` lands both.
- The import reads TR-693's three CSVs from the server's folder (AS-002's import) — the design's drop zone shows the
  folder's files instead of an upload.
- OEM and brand are not required in the form (the server allows them empty; imported parts lack them), though the design
  marks them.
- A new kind gets the typed name in both languages; the section's names are two fields (the server requires both).
- A row chosen in the tree shows its own card (rename, deactivate, «+ Դարակաշար») — the design draws no row controls.
- The toast after «Տեղադրել» has no «Բացել բջիջը» link (the kit's toasts carry no action); the new place's row links its cell.
- «Delete only a part that never lay anywhere» reads «that lies nowhere now» (AS-002's rule, no history kept).
- The wrong pair's server text is now the design's words (`app.auth.invalid_credentials`).
- Outside the ticket's pre-approved list: `resources/css/app.css` (the shell's and the warehouse's classes, the 44 px small
  buttons on touch), `resources/js/logic/email.ts`, `resources/views/app.blade.php` (`data-bs-navbar-position="combined"`).
- The law: 18 rows amended or withdrawn where the approved design differs (B-ARCH-6) — B-TABS-1, B-PLACES-4, -8,
  B-PARTS-1, -3, -4, -6, B-PICKER-1, B-STOCK-2, -3, -4, -6, -7, -16, B-LOW-1, B-GENERATOR-4, B-IMPORT-1, -2, -4.

## For the owner

Ինչ փոխվեց
- Մուտք — նոր տեսքով՝ լոգոյի ու անվան տեղ, «Դուք դուրս եկաք», սխալ զույգի և անհասանելի սերվերի ծանուցումներ, գաղտնաբառի աչք, լեզուն քարտի տակ (առաջ՝ պարզ ձև)
- Ձախ ընտրացանկ — հիմա երևում է համակարգչում, հաշիվը՝ հեռախոսում (առաջ՝ թաքնված էր)
- Հաշվի մենյու — անուն, էլ. փոստ, դեր, թեմա և լեզու որպես ընտրիչներ, «Ելք»
- Պահեստ · Պահեստամասեր — բաժիններ, որոնում ցանկացած կոդով, ֆիլտրեր, աղյուսակ / ցանկ, նոր պահեստամաս, մակնիշներ, ներմուծում (առաջ՝ «էջը պատրաստ չէ»)
- Պահեստամասի էջ — որտեղ է դրված, տեղադրել / փոխել / տեղափոխել, խմբագրել, արխիվ, ջնջում
- Պահեստ · Տեղեր — շարքեր և դարակաշարեր, բջիջներ, բջջի պատուհան, բջիջների ավելացում, բջջից դուրս տեղեր
- Պահեստ · Քիչ մնացորդ — նվազագույնից քիչ մնացած պահեստամասերը՝ «Տեղադրել» կոճակով

Screenshots (the parts tab, files only): `/home/mush/projects/zipup-board/trennity/runs/TR-703/shots/{1440,768,390}-{light,dark}.png`.

Landing (dry run done on `main` 7563024 in a throwaway worktree: clean; it lands AS-002 too):

```
git -C /home/mush/projects/autoservice merge --no-ff as-003
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-003/wt
git -C /home/mush/projects/autoservice branch -d as-003
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-002/wt && git -C /home/mush/projects/autoservice branch -d as-002
rm -rf /home/mush/projects/.work/as-003 /home/mush/projects/.work/as-002
docker exec tb-pg-test psql -U tb -d postgres -c 'drop database autoservice_as003'
cd /home/mush/projects/autoservice && php artisan migrate --seed && php artisan as:import-parts --apply && npm run build && php artisan serve
```

The owner's click-through: http://127.0.0.1:8000/login (after the landing; before it, the worktree's server on
http://127.0.0.1:8793 with its own database), sos.harutyunyan@hotmail.com / `password`.
