# AS-023 — decisions

The technical choices this ticket took where the design, the scenarios and the law were silent (2026-12-12, the ticket
session). Each stands in the law (B-EXIT-15…23, B-WORK-23, -24, B-NAV-7, B-TOAST-10) so the owner can correct it.

| # | Choice | Why | Rule |
|---|---|---|---|
| 1 | «Ելք» is the fourth tab of the warehouse's frame (Պահեստամասեր · Տեղեր · Քիչ մնացորդ · Ելք); its own three tabs (Հարցումներ · Վաճառք · Դուրսգրում) are `TTabs` in the URL, a select on a phone. The page title stays «Պահեստ». | The design's W1 (`WH.tabs`, `WH.sub`) | B-EXIT-15, -18 |
| 2 | The sales tab is one list of sales and returns, newest first (`feed`, a union read on the server); the old `sales` / `returns` pages are gone from the props. | The design draws one list; two paginations side by side cannot interleave by date | B-EXIT-1 (amended) |
| 3 | The sale's window lives on «Ելք» only: S8's sale, C3's «Գնումներ», a part's movements and the toasts link to `/warehouse/exit?tab=sales&sale={id}`, which opens it on arrival. The design opened it in place over S8. | One window for a sale (no second copy on three pages); the return (W4) is `warehouse.exit`'s and lives in the same window | B-EXIT-16 |
| 4 | S6's «Նոր սևագիր» has no supplier select: the draft is made without a supplier and the hint says it is chosen on the order's page. The design drew a supplier select there. | The server's S6 makes a draft with no supplier (B-EXIT-12, AS-021); taking a supplier is a server change outside Pre-approved | B-WORK-24 |
| 5 | A toast may carry one action («Բացել վաճառքը», «Բացել») — the kit grew `useToasts().withAction` and a button in `TToastHost`. | The design's toasts after a sale, a handover and a return carry the link | B-TOAST-10 |
| 6 | A write-off is numbered `D-` + its id (no number column in db.md). | The design's «D-0003»; the id is never reused | B-EXIT-18, -22 |
| 7 | W3's and W5's part search is the warehouse's lookup (`warehouse.view`); one with `warehouse.exit` alone sees why it is not there; the «Պահեստ» nav item then opens «Ելք». | AS-020 decision 10's rule; opening the lookup is a server change | B-EXIT-19, -21, B-NAV-7 |
| 8 | The «Ելք» tab's damaged items show the first 50 with their count (B-029's first half). | B-029's trigger «AS-023 draws these lists» | B-WRITEOFF-3 (amended) |
| 9 | W3's client picker is `TAutocomplete` over the page's `clientOptions` (B-030's trigger for the sale window). | The kit gives the keyboard and the close; never a list of the page's own | B-EXIT-19 |
| 10 | W5's four reasons are a select on a phone. | Four Armenian words do not fit one segmented track at 390 (measured) | B-EXIT-21 |
| 11 | W3's lines are record rows below a desktop. | Its table needs 880 px; a tablet's window has 684 (measured) | B-EXIT-19 |
| 12 | The interim page (`clients/InterimPage.vue`) and its three words are removed: «Ելք» was the last page using it. | Dead code | — |
