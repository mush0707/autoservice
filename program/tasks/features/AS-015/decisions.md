# AS-015 — decisions

The owner's request is in `task.md` (D-AS-27). No question was asked. The technical choices this ticket took:

- **«The last entry into stock» is read as the last change of the part's stock rows** (`max(stock.updated_at)`). The
  repository has no movements (D-PX-968): an entry creates or raises a `stock` row, and that row's `updated_at` is the
  only time kept. A recount (`StockService::set`) and a move also change it, so they also lift a part in «Վերջինները»; a
  row set to 0 or moved out is deleted with its time. Reading «entries only» would need a column, which is a migration,
  and that is not pre-approved. B-AUTO-2 says «its last stock change»; BACKLOG B-019 holds the narrower reading with its
  trigger.
- **The order: `greatest(parts.created_at, max(stock.updated_at)) desc nulls last`, then the id.** PostgreSQL's
  `greatest` skips a NULL, so a part without stock sorts by its creation. Archived parts are left out, as in a search.
  The latest time is one joined aggregate (`leftJoinSub`), so the list is one query.
- **The kit, not the two pages, carries the empty field** (`TAutocomplete`'s `emptyHeading`, B-ARCH-1). The ticket
  allowed the kit only if the field could not open with an empty query. It could open, but it said «Ոչինչ չի գտնվել»
  under an empty field, and it had no heading. Both come from the kit's list, so the change lives there: «Ոչինչ չի
  գտնվել» only after a typed query, the heading over an empty field's answer, and no list at all when an empty field
  has nothing to offer. That last rule also holds for the places' description field.
- **The heading's text is one key, `ui.latest`** («Վերջինները» / «Latest»), shared by the two fields.
- **The order form keeps the latest in their order.** Under a search, the parts that can be picked come first (the
  design's order). Under «Վերջինները» they stay newest first, with the greyed ones where they fall (B-AUTO-2, -12).
