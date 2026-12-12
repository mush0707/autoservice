# AS-026 — decisions

Technical choices of the ticket session (2026-12-12), inside D-AS-53 and the ticket's Pre-approved.

1. **The stock is not recorded.** The ticket said the seeders record «also the stock … their calls make». A `stock` row is
   one per part and place, shared with real receipts: deleting a recorded row would delete real quantities. Instead the purge
   computes the demo's net quantity from its documents (received demo invoices' good rows, demo returns put back; demo sales
   and shelf write-offs taken out) and takes it back from the part's free quantities, the unplaced row first (B-DEMO-5). A
   ledger deviation.
2. **«Real» = not recorded and not a part of a demo row.** Owned children (lines, history, files, phones, owner changes,
   works, part requests with their reservations, sale / return lines) go with their demo parent even when made later
   (B-DEMO-3); any other record that points at a demo row stops the purge (B-DEMO-4), as the ticket's example («a real sale
   to a demo client») asks.
3. **`OrderScenarioSeeder` is not demo.** The ticket lists it among the demo seeders, but it writes only the orders' one
   scenario (D-AS-4), which every real order needs; it is never recorded (B-DEMO-2). The parts the orders' demo adds to the
   library stay too (the library is kept).
4. **The production guard stays, with one door.** The demo seeders still refuse a production database on their own;
   `DemoSeeder` (the launcher's command) passes them `launcher: true`.
5. **The numbers go on.** P-, T-, S- sequences are not reset after a purge (their rule: never given again).
6. **The launcher's state** is `demo`: `pending` (set before the seed, on a database with no account) → `done`; an old state
   file without it never loads the demo. A failed load is said, the app runs, the next start retries (B-DEMO-8). Its two
   lines are in `cmd/autoservice/texts_demo.go`, in English (D-AS-54), apart from `texts.go` that AS-027 translated.
