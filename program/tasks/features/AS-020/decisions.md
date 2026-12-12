# AS-020 — decisions

The technical choices this ticket took where the scenarios and db.md were silent (2026-12-12, the ticket session). Each
is a rule of the law (B-CLIENT, B-CAR, B-SERVICE, B-WORK) so AS-022 draws it and the owner can correct it.

| # | Choice | Why | Rule |
|---|---|---|---|
| 1 | A car's owner change keeps the old work orders' `client_id` (the client who brought it then); the car's page lists them all. | db.md § 1 «its work orders stay with the car»; the sale (AS-021) belongs to who paid | B-CAR-6 |
| 2 | The owner change is refused while a work order of the car is open. | an open order's client would no longer own its car | B-CAR-6 |
| 3 | A car's edit may correct the mileage, never below the highest arrival mileage of its work orders not cancelled. | «never lowered» (db.md) without locking a typo made at creation | B-CAR-5 |
| 4 | An answered part line keeps its quantity; its price stays editable while the order is open. | S4 «an answered one only by a new request» read as the quantity; D-AS-24 (2) the price editable in the order | B-WORK-8 |
| 5 | One part waiting twice in one order is refused; after the warehouse answers, a new request of the same part is allowed. | S4: more of an answered part is a new request | B-WORK-7 |
| 6 | A library work's Armenian name is what the order copies. | the shop's working language; the order keeps it whatever the library does after | B-WORK-5, B-SERVICE-3 |
| 7 | The steps route moves `accepted` → `in_work` → `ready` only, one at a time, never back; `handed_over` is AS-021's (the sale). | the ticket's scope | B-WORK-9 |
| 8 | The reservations' release on a cancel is an event fired inside the cancel's transaction (`App\Service\WorkOrderCancelled`). | the hook the ticket asked for; AS-021's listener runs in the same transaction | B-WORK-16 |
| 9 | The client pickers (S2, C5) are optional Inertia props read on a partial reload (`clientOptions`, `?client_q=`), not a JSON lookup. | CLAUDE.md: no JSON API but the warehouse's three lookups | B-WORK-15, B-CAR-7 |
| 10 | S4's part search is the warehouse's `/warehouse/lookup/parts` (it already gives the sale price and the places); it needs `warehouse.view`. AS-022 decides whether a service-only person needs it without that key. | «the same search as the orders» | — |
| 11 | A person's tax number is dropped; a company's is unique (8 digits). A group's name and a work's name in its group are unique ignoring case. | C2; one line per work in S3's picker | B-CLIENT-3, B-SERVICE-2 |
| 12 | A make whose models a client's car has is never forgotten (`as:forget-make` refuses); a part a work order asked for is never deleted. | the cars' and work orders' foreign keys would fail with a 500 | B-CAR-8 |
| 13 | The signed-in person's permission keys are sorted in PHP, not by the database's collation. | the collation skips the dot: «services.manage» sorted before «service.view» and broke two tests' exact order | — |
