# AS-024 — report (2026-12-12)

Run by a ticket session on **Claude Opus 5.5** (`claude-opus-5-5`). Branch `as-024` from `main` `1c6e2c1`, worktree
`/home/mush/projects/.work/as-024/wt`. Commits: `a2febe8` (the site), `8e2bf1e` (the review's fixes), `67b10d5` (main
`a402f29` merged in — BACKLOG and the review's lessons conflicted, both sides kept), and this report's commit. The chat was
stopped once by the machine's session ending and continued.

## What was done

1. **The client layer** (`resources/js/site/api/`, D-AS-48): one axios instance and the contract — `makes`, `cars.list /
   get`, `sections`, `parts.list / get`, `services.list / get`, `settings.get`, `requests.create`, `chat.send`. A mock
   adapter answers it after 350 ms from fixtures (8 published Changan / Deepal / Nevo cars with specs and a table, a sold
   and an unpublished one → 410; 20 parts in and out of stock with prices, an archived one → 410; the services library's
   seed; the settings' placeholders «XYZ Motors», `+374 XX XXX XXX`, 7–14 days), the way Laravel will (404, 410, 422 on the
   field, 429). `?mock_fail=all` (or a function's name, or `cap`) fails calls for the visit to draw the error states. The
   requests' rules (`mock/requests.ts`: the clients' phone, a past day, morning / afternoon, 1–99 whole, 5 an hour per
   phone, H-0001…, the price kept) and the chat's script (`mock/chat.ts`, A1–A8) are written once for the server to keep.
2. **The site** — its own Inertia app (`site.ts`, `site.blade.php`, no Tabler), `site.css` the design's look, HY + RU
   (`/ru/...`, Russian falls back to Armenian):
   - **P1** Home: the cars' slider, the emblem with the **2 200 ms entrance** (correction 9: the trail orbits once behind /
     in front, spirals in, the edges shine, the core heats, **the «M» mark of D-AS-52** — its first stroke red, the rest
     navy), the car search bubble (selects only), «Մեքենաներ» 3 + «Ավելին», «Changan-ը Հայաստանում», the short blocks,
     the map; once a visit, reduced motion → the end state. The assistant glides block by block with its one line, hidden
     while a field has the focus. **P1m**: a phone opens as the chat — the dealer, the showroom's cars, «Ինչո՞վ օգնեմ»,
     «Դիտել կայքը», the directions with «Ավելին».
   - **P2** Cars (filters in the address, «Սրահում» first, the empty state), **P3** a car (`/car/{id}` — see the STOP;
     gallery, four specs, the price or «ըստ հարցման», test drive / order / call / ask, the spec table, the colours, 410 with
     the model's others), **P4** Parts and Accessories (make → model, section → kind, a search finding old codes), **P5** a
     part (codes, models, price, availability; «Պատվիրել» → **P9** the window: the service offer, with installation / only
     the part, the quantity, the summary, H-…), **P6** services and a service (booking beside it), **P7** about, contacts,
     **P8** the request (day + part of day, refusals on their fields), **P10** 404 (search + the assistant) and the offline
     card, **P11** «ՀԱՅ / РУС» keeping the page.
   - **The chat A1–A8**: the purpose question; a car (budget, body, range → cards → compare); a part (words → the fields
     card → found / pre-order → P9's steps inside → H-…); a booking (test drive, service); three misses → the WhatsApp card
     with the `wa.me` text composed; the cap's card; 1 000 characters, 30 a conversation, 60 an hour; the voice «Շուտով».
3. **The server's part**: the site's 22 public routes (`routes/web.php`), `Site\PageController` (the page, the locale, the
   query), the root view per route name and nothing of the management shared (`HandleInertiaRequests`), the site's 404 for
   any address no route answers (`bootstrap/app.php`); **the management's home moved to `/admin`** and the login lands there
   (every management link to `/` moved). No migration, model or table.
4. **The law** — `behaviours.md` § 15 **B-SITE-1…36** with the site's tokens (`--site-entrance` 2200, `--site-glide` 600,
   `--site-breath` 4500 ms, zero under reduced motion), § 1's note, § 17's row; `law.test.ts` checks the site's sources and
   tokens; `window-head.test.ts` lets the site draw its own windows (on the kit's `useLayer`, B-SITE-20).

**D-AS-52**: the star's mark is the logo's «M» only, its first slanted stroke red and the rest navy (the planner's two
messages, task.md amended on main) — done; the small places (launcher, chat header, avatars) carry the star without letters.

## Tests

- `php artisan test` — **332: 331 passed**; the one red is AS-021's `ExitRaceTest` under the suite's load (B-033), green
  alone. The ticket's: `Site/SitePagesTest` (every page in HY and RU for a guest, nothing of the account shared, the filters
  from the address, the 404 in both languages, `/admin` behind the login, refused without `home.view`, the management's
  `/cars/{car}` kept), `RoutesTest` (the site open and naming no permission, 22 routes), `LoginTest`, `PagesTest` updated.
- `npm test` — **287 passed** (two older tests time out at 5 s when the machine is loaded by other sessions; green in the
  next whole run). The ticket's: `site/__tests__/api.test.ts` (filters, 410s, the fail switch, the phone, numbering,
  refusals, the hourly limit, Russian), `chat.test.ts` (A1, A2, A3 end to end, A5's three misses and the WhatsApp text, A6,
  A7, a request's number refused when not made in the conversation), `front.test.ts` (addresses, money, fallback, widths, a
  lost message and its retry).
- `npm run build` — clean.

## Nothing broken — measured (D-AS-39, G-UX-30)

Chrome over the DevTools protocol, 13 views (home, cars, a car, a gone car, parts, accessories, a part, services, a
service, about, contacts, a request, 404) at **1440, 768, 390 × light, dark × HY, RU = 156 measured**: a sideways scroll, a
control or heading cut, a pill self-wrapping, a target under 40 px, neighbours overlapping. Found and fixed: the slider's
arrow over the emblem at 1440, the dots under the phone's emblem, the footer's phone invisible on navy, a part card's price
wrapping at 768. **Left: 0** (`data/breakage.json`). The measurement ran before the review's fixes; those changed no layout
(the window's outside press, the form kept, hovers under a fine pointer, colours to classes). The scripts lived in the
session's scratch folder and were lost with the session; the shots stay.

Shots (`data/`, HY): `<view>-<width>-<theme>.jpg` (78 of the 92) and the chat's flow at 1440 / 390: `flow-entrance-mid / -end`,
`chat-open`, `-fields`, `-found`, `-sum`, `-done`, `-whatsapp`.

## Review

One reviewer (opus): 12 findings — 10 fixed, 2 deferred and a part of one deferred (B-039 the 404 for a cross-bundle
Inertia visit, B-040 the offline card's phone, B-041 the site's guard), 1 part kept (the progress bar's colour). See
[review.md](review.md); one line added to `program/review/README.md` § Check.

## Deviations

- **P3 at `/car/{id}`, not `/cars/{id}`** — the management's client car page holds `/cars/{car}`; moving it is not
  pre-approved → the owner's question below ([decisions.md](decisions.md) 1).
- Files outside Pre-approved, needed by the move to `/admin` and the second bundle: `bootstrap/app.php`,
  `HandleInertiaRequests.php`, `LoginController.php`, `vite.config.ts`, `resources/views/site.blade.php`, the management's
  links to `/` (`Layouts/{AppLayout.vue,nav.ts}`, crumbs in 8 pages), `i18n/{index,en}.ts` and `test/helpers.ts` (the
  site's keys kept out of the management's), the tests named above, `README.md`.
- The merge of main into the branch (`67b10d5`) is a plain merge commit (`--only` cannot make one).
- The six (a) answers are the mocks' only (D-AS-50 as corrected); the questions stay open.

## For the owner

**Ինչ փոխվեց**

- Կայքը `/` հասցեում — նոր հանրային կայք՝ Գլխավոր, Մեքենաներ, Պահեստամասեր, Աքսեսուարներ, Ծառայություններ, Մեր մասին, Կապ, հայերեն և ռուսերեն (նախկինում՝ `/`-ը կառավարման գլխավորն էր)
- Գլխավոր — աստղիկի մուտքը (կարմիր հետքը պտտվում է, մտնում կենտրոն, միջուկը տաքանում է, հայտնվում է «M»-ը), կողքին՝ մեքենայի որոնումը
- Օգնականը — ոլորման հետ սահում է բլոկից բլոկ և ասում մեկ տող, սեղմելով բացվում է չատը
- Չատ — «Ինչո՞վ օգնեմ», մեքենայի ընտրություն, պահեստամաս՝ դաշտերի քարտով, պատվեր և հայտ H-…, երեք վրիպումից հետո՝ WhatsApp
- Հեռախոսում — կայքը բացվում է չատով, «Դիտել կայքը» կոճակով
- Պահեստամասի էջ › «Պատվիրել» — տեղադրումով կամ առանց, քանակ, ամփոփում, հայտ
- Մեքենայի էջ — թեստ-դրայվի, պատվերի հայտ, «Հարցնել չաթում»
- Կառավարման գլխավորը — այժմ `/admin`, մուտքից հետո բացվում է այնտեղ (նախկինում՝ `/`)
- Բոլոր տվյալները առայժմ օրինակներ են (mock), հայտերը չեն պահվում սերվերում

The site's car page stands at `/car/{id}` because the management's client car page already holds `/cars/{id}`:

```zipup-stop
id: AS-024-car-address
question: Կայքի մեքենայի էջը սցենարով `/cars/{id}` է, բայց այդ հասցեն արդեն զբաղեցնում է կառավարման «հաճախորդի մեքենա» էջը։ Ինչպե՞ս անենք։
a: Կառավարման բոլոր հասցեները տեղափոխել `/admin/...`-ի տակ (հին հասցեները՝ վերահղմամբ), կայքը ստանում է `/cars/{id}` | սցենարի պես, առանձին տոմս (recommended)
b: Թողնել կայքի մեքենան `/car/{id}`-ում | ոչինչ չի փոխվում
free: yes
```

**Landing** — the dry run `git merge --no-ff --no-commit as-024` in a throwaway worktree of `main` (`a402f29`): **clean**,
removed after. No migration; 22 new public routes; no new permission; `axios` a new dependency (`npm ci` before the build).

```zipup-owner
id: AS-024-land
kind: land
cwd: /home/mush/projects/autoservice
run: git merge --no-ff as-024 && npm ci && npm run build
does: lands AS-024 on main (the public site at / and /ru on mocks, the management's home at /admin) and builds both bundles
expect: the merge clean; «✓ built in …»
reversible: yes, before anything else lands — a git reset of the merge (the planner's call)
```

Clean-up after landing: `git worktree remove /home/mush/projects/.work/as-024/wt`, `git branch -d as-024`,
`rm -rf /home/mush/projects/.work/as-024`. (The session's `php artisan serve` on 8124 is stopped.)

To see an error state: add `?mock_fail=all` to any address (`?mock_fail=` clears it); the chat's cap: `?mock_fail=cap`.

```zipup-checks
ticket: AS-024
list: the public site on mocks (php artisan serve)
where: http://127.0.0.1:8000
- / | աստղիկի մուտքը մեկ անգամ՝ հետքը պտտվում է, միջուկը կարմրում է, «M»-ը, հետո որոնման պղպջակը; թարմացնելիս՝ այլևս չի խաղում
- / → որոնում | Deepal, «Սրահում», «Փնտրել» → մեքենաների էջը ֆիլտրով
- մեքենա → «Գրանցվել թեստ-դրայվի» | առանց հեռախոսի «Ուղարկել» → մերժում դաշտի տակ; լրացրեք → «Հայտը ընդունված է · H-…»
- /parts → «Առջևի լուսարձակ, ձախ» → «Պատվիրել» | «Պահեստամաս + տեղադրում» → «Շարունակել» → օր, հեռախոս → H-…
- / → ոլորեք | օգնականը սահում է բլոկից բլոկ և ասում մեկ տող
- չատ → «Պահեստամաս» | գրեք «deepal s07 2023 arjevi dzax fari» → դաշտերի քարտ → «Ճիշտ է» → գտնված մաս → «Պատվիրել» → հայտ
- չատ | երեք անհասկանալի հաղորդագրություն → WhatsApp քարտ՝ պատրաստի տեքստով
- РУС | նույն էջը ռուսերեն
- 390 px, / | կայքը բացվում է չատով → «Դիտել կայքը»
- /login | մուտքից հետո բացվում է /admin
```
