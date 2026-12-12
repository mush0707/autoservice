# AS-022 — decisions

The technical choices this ticket took where the design, the scenarios and the law were silent (2026-12-12, the ticket
session). Each is a rule of the law (B-CLIENT-11…13, B-CAR-9…11, B-SERVICE-5, B-WORK-17…22) so the owner can correct it.

| # | Choice | Why | Rule |
|---|---|---|---|
| 1 | S2 is its own page, `/service/new` (`service.manage`), with `?client=` / `?car=` to pick them; the S1 list no longer sends `makes` and `clientOptions`. A route outside Pre-approved, named in the report. | The design draws «Նոր»-ը as a page with its sticky foot and a URL (`/service/new`); the client and the car made in place must come back picked after a full answer (B-CLIENT-7), and a page without a route breaks B-PAGE-1 | B-WORK-18 |
| 2 | Props shaping only (no new write): C1's and S1's filter counts (`counts`), C3's «since», the works' names on a work order's row (C3, C6), C3's `clientOptions` (C5 opens from a car's row there), S9's «Օգտագործված» (`used`), S8's library with the archived works (S9 opens from S8 too; S3's picker filters them out). | The design draws each of them; the server's existing data | B-CLIENT-11, -13, B-WORK-17, B-SERVICE-5 |
| 3 | «Հանձնել» (S5) and «Պատվիրել պակասը» (S6) are drawn on S8 now, disabled with «Շուտով»; their windows are AS-023's. | The ticket's Not pre-approved; the owner sees where they will be (D-AS-36's «coming soon» state, as «Տպել») | B-WORK-19, -21 |
| 4 | The sales and returns on C3 «Գնումներ» are not pressable yet; the sale's window is AS-023's. | The same | B-CLIENT-13 |
| 5 | S4's part search stays the warehouse's lookup (`/warehouse/lookup/parts`, `warehouse.view`); a person without that key sees one line saying why (AS-020 decision 10). | Opening the lookup to `service.manage` is a server change outside the ticket; the admin holds both | B-WORK-21 |
| 6 | A waiting line's stepper sends its last value once, `SEARCH_DEBOUNCE` (300 ms) after the last press; a line's price commits on leaving the field or Enter. | The server's edit route answers each change; never a request per press or per key (B-BASE-12) | B-WORK-20, -21 |
| 7 | C5's «+ Նոր հաճախորդ» closes the owner window, opens C2, and brings the owner window back with the new client picked. The design's «Փոխանցման օրը» field is left out: the server writes the change's own time. | Never a window over a window (B-MODAL-10); no such column in db.md | B-CAR-10 |
| 8 | A typed work (S3) is added at 0 ֏ and its price filled in its row. | The design's row «… որպես գրված աշխատանք՝ գինը լրացնել»; the server takes a typed work only with a price | B-WORK-20 |
| 9 | C1's «Ակտիվ / Արխիվ N» lives in the URL as `archived=1` (the server's own filter), drawn as a segmented choice, never a chip. | The design; B-FILTER-10 | B-CLIENT-11 |
| 10 | The client's tabs are in the URL (`?tab=wos`, `?tab=buys`); C1's open count links to `?tab=wos`. | B-TABS-3; the design's open work orders as links have no numbers in C1's props | B-CLIENT-11, -13 |
