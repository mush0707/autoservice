# AS-020 — report (2026-12-12)

Run by a ticket session on **Claude Opus 5.5** (`claude-opus-5-5`). Branch `as-020` from `main` `d9c6b44` (AS-014 landed),
worktree `/home/mush/projects/.work/as-020/wt`. Commits: `3dc68b7` (the server), `597cf8c` (the review's fixes), and this
report's commit.

## What was done

1. **Migrations and models** — db.md §§ 1–3 in one migration: `clients`, `client_phones` (unique phone), `cars` (VIN
   unique when given), `car_owner_changes`, `service_groups`, `services`, `work_orders` (`T-0001` from a sequence),
   `work_order_status_changes`, `work_order_works`, `work_order_parts` (`order_line_id` nullable, for AS-021); checks on
   the kinds, the ՀՎՀՀ, the phone, the VIN, the statuses, the cancel reason, the quantities.
2. **Services** — `app/Clients/` (ClientService, CarService, Phone, Views, Refusal) and `app/Service/` (WorkOrderService,
   LibraryService, Totals, the `WorkOrderCancelled` hook, Refusal): one transaction per write, the order's row locked and
   its status read again, refusals on the acted-on field in HY / EN; a value another record holds (a phone, a ՀՎՀՀ, a VIN)
   refused naming it, its link in `flash` (B-CLIENT-5).
3. **Routes and permissions** — 25 routes (clients 9, service 11, the library 5), each behind one key; new keys
   `clients.manage`, `service.manage`, `services.manage`. `PageController::section` and `Section.vue` are gone: every
   section has its own pages.
4. **Interim pages** — `Clients/Index`, `Clients/Show`, `Cars/Show`, `Service/Index`, `Service/Show` show their props
   (`clients/InterimPage.vue`), until AS-022 draws them. The client pickers (S2, C5) are optional props read on a partial
   reload (`clientOptions`, `?client_q=`), no JSON API.
5. **Seeders** — `ServiceLibrarySeeder` in `db:seed` (5 groups, 12 works, only into an empty library);
   `ServiceDemoSeeder` (dev only, by `--class`): 4 clients (a company, one without a car), a car moved to a new owner,
   work orders accepted / in work / ready / cancelled with works and parts requests, one answered in part.
6. **The law (D-AS-17)** — `behaviours.md` § 15: B-CLIENT-1…10, B-CAR-1…8, B-SERVICE-1…4, B-WORK-1…16; B-PARTS-12 amended
   (the work orders). The session's readings where the scenarios were silent: [decisions.md](decisions.md).
7. **Ties to the warehouse** — a part a work order asked for is never deleted (`namedIn`) and its quantities are in the
   whole-units check; `as:forget-make` refuses a make with clients' cars or work orders' parts.

Outside Pre-approved (needed, named for the owner): `app/Console/Commands/ForgetMake.php`, `PartService::namedIn`,
`Part::QUANTITY_COLUMNS` (the new foreign keys would otherwise give a 500), `User::permissionKeys` sorted in PHP (the
database's collation put «services.manage» before «service.view»).

## Tests

- `php artisan test` — **292 passed** (3739 assertions): new `tests/Feature/Clients/ClientsRoutesTest`,
  `tests/Feature/Service/ServiceRoutesTest`, `ServiceTiesTest`, `tests/Unit/Clients/PhoneTest`; Schema, Routes (89),
  Pages, ForgetMake, WholeUnits, AccessSync updated.
- `npm test` — **230 passed** (the smoke test now opens an interim page; the law test globs the new folders).
- `npm run build` — clean.
- Shots: none. Depth `wide` asks for every touched page at 1440 / 768 / 390; these pages are interim `<pre>` dumps of the
  props, so the measure belongs to AS-022 that draws them (D-AS-39).

## Review

One reviewer (opus): 13 findings — 11 fixed, 1 deferred (B-027, for AS-021), 1 kept as is. See [review.md](review.md).

## What AS-021 and AS-022 take over

- **AS-021** (the warehouse's «Ելք»): the answer to a request (`answered`, `issued_quantity`, the reservations), a
  listener on `WorkOrderCancelled` that releases them, «Հանձնել» (`handed_over`, `handed_over_at`, the sale `S-…`), the
  missing ordered (`order_line_id`, B-027), the client page's «Գնումներ», a handed-over order in the demo.
- **AS-022** (the screens): draws the five pages from their props; S4's part search (today the warehouse's lookup, which
  needs `warehouse.view` — decision 10); the status badges' tones.

## For the owner

**Ինչ փոխվեց**

- Հաճախորդներ — բաժինը այլևս «պատրաստ չէ» չի ասում․ էջը ցույց է տալիս սերվերի տվյալները (հաճախորդներ, հեռախոսներ, մեքենաներ), քանի դեռ AS-022-ը չի նկարել այն (նախկինում՝ դատարկ էջ)
- Տեխսպասարկում — նույնը՝ աշխատանքային պատվերների ցանկը և պատվերի էջը տվյալներով (նախկինում՝ դատարկ էջ)
- Սերվերը արդեն պահում է հաճախորդներին (անձ / ընկերություն, ՀՎՀՀ), հեռախոսները՝ միանման ձևով, ուրիշի հեռախոսն ու VIN-ը մերժում է՝ անունով
- Մեքենա՝ մոդել, տարի, համարանիշ, VIN, վազք․ տիրոջ փոխում՝ պատմությամբ
- Տեխսպասարկում՝ T-0001 համարներով, վազքը չի իջնում, աշխատանքներ գրադարանից կամ ձեռքով, պահեստամասեր՝ որպես հարցում պահեստին, քայլեր մինչև «Պատրաստ», չեղարկում՝ պատճառով
- Ծառայությունների գրադարան՝ 5 խումբ, 12 աշխատանք՝ սկզբնական գներով (կփոխեք)

Մնացածը՝ էկրանները (AS-022), պահեստի «Ելք»-ը և «Հանձնել»-ը (AS-021)։

**Landing** — the dry run `git merge --no-ff --no-commit as-020` in a throwaway worktree of `main` (`d9c6b44`): **clean**,
removed after.

```zipup-owner
id: AS-020-land
kind: land
cwd: /home/mush/projects/autoservice
run: git merge --no-ff as-020 && php artisan migrate && php artisan db:seed && php artisan db:seed --class=ServiceDemoSeeder && npm run build
does: lands AS-020 on main, creates the clients / service tables, adds the new permissions and the services library, fills the dev database with the sample clients and work orders
expect: the merge clean; «Migrating … create_clients_and_service_tables DONE»; «The service's demo: 4 clients, 4 work orders.»
reversible: yes, before anything else lands — php artisan migrate:rollback --step=1 and git reset of the merge (the planner's call)
```

Clean-up after landing: `git worktree remove /home/mush/projects/.work/as-020/wt`, `git branch -d as-020`,
`rm -rf /home/mush/projects/.work/as-020`.

```zipup-checks
ticket: AS-020
list: the interim pages after landing (php artisan serve)
where: http://127.0.0.1:8000
- /clients | 4 հաճախորդ՝ «Արարատ Տաքսի ՍՊԸ»-ն ընկերություն, «Գոռ Մանուկյան»-ը առանց մեքենայի
- /clients?q=091 | գտնվում է «Արամ Պետրոսյան»-ը (հեռախոսով)
- /service | 4 տեխսպասարկում, բացերը վերևում, չեղարկվածը՝ ներքևում
- /service/{T-…} «Պատրաստ»-ը | պահեստամասի տողում «missing»՝ 1, ընդհանուրը՝ աշխատանքներ + տրվածը
```
