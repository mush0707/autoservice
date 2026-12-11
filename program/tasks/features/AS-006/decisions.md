# AS-006 — decisions

The owner's answers are in `task.md` (Q1–Q4 (a), D-AS-8). The technical choices this ticket took:

- **The history to the front** is the optional Inertia prop `priceHistory` (no JSON route): on the part's page the part's
  own; on the list the row's part is named by the request header `X-Price-Part` of the partial reload, so the URL never
  changes (B-BASE-13). The prop carries the current price too, so the window shows the server's number after a save.
- **The first price**: `old_price` is null when the part is at 0 and has no history yet; a part already priced before
  AS-006 gets its real old price on its first change; a return from 0 with a history keeps 0 as the old price.
- **Time**: the moment is stored as `timestamptz` (written with its offset); the history reads it in Asia/Yerevan,
  `dd.mm.yyyy HH:MM` — the app's own time zone stays UTC.
- **A price is required in the entry** (server and window) for a person who may set prices when the part is new or at 0;
  a person without the key enters a part at 0 without a price.
- **The entry sends the price only when changed or required**, so an untouched prefill never undoes a change made
  meanwhile (the review's finding 1).
- **`lookup/parts` answers `places`** (cell / description id and quantity per part) for the result line when the part is
  picked in the autocomplete; **Places** sends `sections` to a person who keeps the library (a new part in a cell's entry);
  **Parts** sends `tree` only when the entry's picker asks for it.
- **The flash of the entry** carries `part_id` besides the stock row's `id`, so the list lights the part's row.
- **Kit growth**: `TAutocomplete`'s `createLabel` (B-AUTO-11) and the «⋯» of a stacked `TDataTable` row (B-ROWACT-3) — the
  phone list needs the row's price action.
- **The part page's buttons keep their words** («Տեղադրել», a cell's «Տեղադրել պահեստամաս»); the window they open is titled
  «Մուտքագրել պահեստամաս», and Պահեստամասեր's main button is «Մուտքագրել».
