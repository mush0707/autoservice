# AS-022 — report (2026-12-12)

Run by a ticket session on **Claude Opus 5.5** (`claude-opus-5-5`). Branch `as-022` from `main` `9f67e32` (AS-021 landed),
worktree `/home/mush/projects/.work/as-022/wt`. Commits: `891de3a` (the screens), `879edf1` (the review's fixes, the
shots), and this report's commit.

## What was done

1. **The screens to the approved design** (D-AS-41, read from the artifact's `Service.dc.html` and `canvas.json`):
   - **C1** `/clients` — the search (name, phones, plate, VIN, the hit marked), the kind and car filters with their counts,
     «Ակտիվ / Արխիվ N»; plates as chips, the last visit, the open count linking to the client's tab.
   - **C2** the new client's side panel (person / company, the ՀՎՀՀ, phones with «Հիմնական», the first car behind a switch;
     a phone / ՀՎՀՀ / VIN another holds — the words and «Բացել →»); the same panel edits.
   - **C3** the client's page — the side card, three tabs with their counts (in the URL; a select on a phone), cars with
     «Փոխել տիրոջը», the work orders, «Գնումներ»; archive (disabled with its reason while an order is open) / restore.
   - **C4** the car's window, **C5** the owner change (a new client made in place comes back picked), **C6** the car's
     service book with its owners and their periods.
   - **S1** `/service` — status and parts filters (their badges and counts), the flags, open first.
   - **S2** `/service/new` — the client found or made in place, the car tiles (made in place too), the mileage with the last
     one, the complaint, the sticky foot.
   - **S8** `/service/{id}` — the data, the steps with who and when, **S3** the works (library search, a typed work, price in
     place), **S4** the parts (the orders' search with «Վերջինները», the car's parts first, the one-row stepper, states,
     the order link), the totals with what is left out; **S7** cancel; **S9** the library window (xl, edit in place,
     archive / restore, «Օգտագործված»).
   - «Տպել», «Հանձնել» and «Պատվիրել պակասը» stand disabled «Շուտով» — their windows are AS-023's.
2. **The kit**: `TPlate`; `TDataTable`'s `header` slot; `TInput` `inputmode="tel"`; `AUTOCOMPLETE_DEBOUNCE` /
   `SEARCH_DEBOUNCE` exported. Their Vitest (`ui/__tests__/clients-kit.test.ts`).
3. **The law** — `behaviours.md`: B-CLIENT-11…13, B-CAR-9…11, B-SERVICE-5, B-WORK-17…22 added; B-CAR-7, B-WORK-15 amended;
   § 17's rows. The session's readings: [decisions.md](decisions.md).
4. **Props shaping** (no new write): the filters' counts (under the search and the other filters), C3's `since` and
   `clientOptions`, the works' names on a work order's row, S9's `used`, S8's library with the archived; `library` and
   `counts` lazy.

**Outside Pre-approved (needed, named for the owner):** the route `GET /service/new` (`service.manage`,
`Service\PageController::create`) — the design draws S2 as a page with an address; it only shapes props. The owner's
word is asked below.

## Tests

- `php artisan test` — **310 passed** (4354 assertions): `/service/new` (its page, `?client=`/`?car=`, an archived client
  never, 403, guest), the counts under the search and filters, `since`, `works`, `used`; RoutesTest 98.
- `npm test` — **246 passed**: `clients/__tests__/logic.test.ts` (steps, line states, the missing, what is left out,
  payloads, purchases, owners), `clientOptions.test.ts` (latest only), `clients-kit.test.ts`; the smoke test's interim page
  is now «Ելք».
- `npm run build` — clean.

## Nothing broken — measured (D-AS-39, G-UX-30)

Chromium (Playwright) on a copy of the dev database, every view at **1440, 768, 390 × light, dark × HY, EN** —
29 views (C1 ×4 states, C3 ×5, C6, S1 ×3, S8 ×4 statuses, S2 ×3, the works search, the parts' «Վերջինները», the windows C2
×3, C4, C5, S9, S7) = **348 measured, 0 findings** after the fixes. Checked in the page: a sideways page scroll; a
button, badge, tab, plate, heading or crumb wrapping inside itself; a text cut by its box; a word touching its count inside
a tab / button / badge; neighbours overlapping in a row; a window's or a table's sideways scroll. Found and fixed on the
way: S8's works table scrolled at 390 (→ record rows on a phone); S4's part list pushed the page at 390 HY (→ its side
column wraps). The script: `/home/mush/projects/.work/as-022/shots.mjs`, the raw result `measure.json` beside it.

Shots (`data/`, HY): `<view>-<width>-<theme>.png` — light at 1440 / 768 / 390, dark at 1440 / 390 (145 files).

## Review

One reviewer (opus): 17 findings — 14 fixed, 1 deferred (B-030: the inline pickers onto `TAutocomplete`), 1 kept as is (the
archive confirm stays a plain window: archiving is reversible), 1 for the owner (the new route). See [review.md](review.md).
One line added to `program/review/README.md` § Check.

## For the owner

**Ինչ փոխվեց**

- Հաճախորդներ — իսկական ցանկ՝ որոնում (անուն, հեռախոս, համարանիշ, VIN), «Տեսակ» և «Մեքենա» ֆիլտրեր՝ թվերով, «Ակտիվ / Արխիվ» (նախկինում՝ սերվերի տվյալների ժամանակավոր էջ)
- «Նոր հաճախորդ» — կողային վահանակ՝ անհատ / ընկերություն, հեռախոսներ, ՀՎՀՀ, առաջին մեքենան նույն տեղում. ուրիշի հեռախոսը մերժվում է՝ անունով և «Բացել →» հղումով
- Հաճախորդի էջ — քարտ (հեռախոսներ՝ զանգի հղումով), ներդիրներ Մեքենաներ · Տեխսպասարկում · Գնումներ՝ թվերով, արխիվացում / վերականգնում
- Մեքենայի էջ — սպասարկման գրքույկ, տերերի պատմությունը, «Փոխել տիրոջը», «Խմբագրել»
- Տեխսպասարկում — ցանկ՝ կարգավիճակի և «Սպասում է պահեստին / Պակաս կա» ֆիլտրերով, բացերը վերևում
- «Նոր տեխսպասարկում» — առանձին էջ՝ հաճախորդ գտնել կամ ստեղծել տեղում, մեքենան ընտրել կամ ավելացնել, վազք, գանգատ
- Տեխսպասարկման էջ — քայլեր (ով, երբ), աշխատանքներ (ցանկից կամ գրված, գինը տեղում), պահեստամասեր (որոնում, քանակ, վիճակ), ընդամենը՝ ինչը դեռ հաշվում չէ
- «Չեղարկել» — պատճառով պատուհան, ասում է՝ ինչ է վերադառնում դարակ
- «Ծառայությունների ցանկ» — լայն պատուհան՝ խմբեր, գներ, խմբագրում տեղում, արխիվ / վերականգնում
- «Հանձնել», «Պատվիրել պակասը», «Տպել» — երևում են, բայց անջատված «Շուտով» (պատուհանները՝ AS-023)

The new route is outside the ticket's Pre-approved; one answer before landing:

```zipup-stop
id: AS-022-new-route
question: «Նոր տեխսպասարկում»-ը դիզայնում առանձին էջ է (/service/new). Դրա համար ավելացվել է մեկ նոր էջի հասցե (միայն ցուցադրում, ոչ մի նոր գրանցում)։ Թողնե՞լ։
a: Թողնել /service/new էջը (recommended) | landed as built; the client and the car made in place come back picked; the page has its own address
b: Հանել հասցեն | S2 becomes a state of the service list without its own address; a follow-up ticket redraws it
free: yes
```

**Landing** — the dry run `git merge --no-ff --no-commit as-022` in a throwaway worktree of `main` (`9f67e32`): **clean**,
removed after. No migration; no new permission.

```zipup-owner
id: AS-022-land
kind: land
cwd: /home/mush/projects/autoservice
run: git merge --no-ff as-022 && npm run build
does: lands AS-022 on main (the clients' and the service's screens) and builds the front
expect: the merge clean; «✓ built in …»
reversible: yes, before anything else lands — a git reset of the merge (the planner's call)
```

Clean-up after landing: `git worktree remove /home/mush/projects/.work/as-022/wt`, `git branch -d as-022`,
`rm -rf /home/mush/projects/.work/as-022`. (The session's throwaway database `autoservice_as022` is already dropped.)

```zipup-checks
ticket: AS-022
list: the prototype path up to «Պատրաստ» and the clients' pages (php artisan serve)
where: http://127.0.0.1:8000
- /service | «Նոր տեխսպասարկում» → էջ է՝ ներքևում կպած կոճակով
- /service/new | գրեք «Տիգրան» → «Նոր հաճախորդ՝ «Տիգրան»» → վահանակ՝ առաջին մեքենայով → պահպանելուց հետո հաճախորդն ու մեքենան ընտրված են
- /service/new | գրեք վազք → «Ընդունել մեքենան» → բացվում է T-… էջը
- /service/{T-…} | աշխատանք՝ գրեք «յուղ» → ընտրեք → գինը փոխեք տողում
- /service/{T-…} | պահեստամաս՝ դաշտին սեղմեք → «Վերջինները» → ընտրեք → քանակը +/− → «Սպասում է պահեստին»
- /service/{T-…} | «Սկսել աշխատանքը» → «Պատրաստ է» → քայլերի գծում ով և երբ
- /service/{T-…} | «Հանձնել»-ը և «Տպել»-ը անջատված են՝ «Շուտով»
- /clients | որոնում «091» → գտնում է հեռախոսով, համապատասխան մասը նշված է
- /clients/{id} | ներդիրների բառն ու թիվը չեն կպչում իրար, «Տեխսպասարկում» ներդիրը փոխում է հասցեն
- /cars/{id} | «Փոխել տիրոջը» → որոնել → ընտրել → տերերի ցանկում նախկին տերը մնում է
- /service | «Ծառայությունների ցանկ» → լայն պատուհան, աղյուսակը ամբողջությամբ, «Խմբագրել» տողում
```
