# The public site (landing) — the scenarios (phase 5) — answered (D-AS-50)

On D-AS-44, -45, -38, -40, -46, trennity's D-PX-980…999, the design https://claude.ai/artifact/KM9GrxNszuLdTK8go5Xo96
(TR-707, corrections 1–10) and [db.md](db.md). Two sides: **the site** (anyone, no login, HY + RU) and **the
management** (behind the login, a permission each, HY + EN as the rest). Every refusal stands on its field in words the
person can act on (G-UX-05); every rule below becomes a B- rule with its ticket (D-AS-17). What the design draws but the
answers put later is marked **later**.

## The addresses

- The site at `/` (`/ru/...` for Russian; Armenian without a prefix), public.
- The management moves behind one prefix: `/admin` (`/admin` its home, `/admin/warehouse`, `/admin/orders`,
  `/admin/clients`, `/admin/service`, `/admin/ui` …); the old addresses answer a permanent redirect to the new ones;
  `/login` stays. After the login the person lands on `/admin`.

## The site — pages (anyone)

- **P1 Home** `/`. The entrance (D-PX-998, D-AS-46): the cold star → the red trail orbits once and enters → the core
  heats → the «CM» mark → the car search bubble (selects only, D-PX-995: make · model · year · price from–to · «Սրահում»
  · «Փնտրել» → P2 filtered). Once per visit (a session flag), never on scroll or a return; reduced motion → the end state
  at once. Then: «Մեքենաներ» — the 3 first published cars + «Ավելին»; «Մեր մասին»; short blocks Պահեստամասեր ·
  Աքսեսուարներ · Ծառայություններ; the map; the footer. The assistant glides block by block with the scroll and says one
  line per block (D-PX-987); hidden while a form is being filled.
- **P1m Home on a phone** (D-AS-38, G-UX-29): the site opens **as a chat** — the assistant's messages carry the content
  (the dealer, the cars as cards, the purpose question of A1); at the end the choice «Դիտել կայքը» (the site in its own
  phone layout) and the other directions as chips (more than four → «Ավելին» opens / closes them).
- **P2 Cars** `/cars`: filters make → model, year, price, body, drive, «Սրահում»; cards (photos, name + year, four specs,
  the price or «Գինը՝ ըստ հարցման», «Նայել»). Only published, not sold; «Սրահում» first, then by `sort`. Empty filter
  result: «Այս ընտրությամբ մեքենա չկա» + «Մաքրել ֆիլտրերը» + «Հարցնել չաթում».
- **P3 A car** `/cars/{car}`: gallery, name, year, four big specs, the price, «Սրահում» or «Կբերենք X–Y օրում»; actions
  «Գրանցվել թեստ-դրայվի» (P8 kind `test_drive`) · «Պատվիրել» (P8 `car_order`, or `car_preorder` when on order) ·
  «Զանգել» · «Հարցնել չաթում» (A-chat with the car filled); the spec table; the colours. A sold or unpublished car →
  410 «Այս մեքենան այլևս վաճառքում չէ» + its model's other cars.
- **P4 Parts** `/parts` and **Accessories** `/accessories` (the same page, its own sections — the warehouse's part
  sections): filters make → model, section → kind; cards: photo (placeholder when none), name, code, the price, the
  availability (D-AS-45 Q4: «Առկա է» when free > 0, else «Կբերենք X–Y օրում»). Only parts with a sale price > 0, not
  archived. The quiet line «Ճշգրիտ համապատասխանությունը հաստատում ենք վաճառքից առաջ». Search by name or code (an old
  code finds its part).
- **P5 A part** `/parts/{part}`: photos, name, codes, «Նշված է այս մոդելների համար», the price, the availability;
  «Պատվիրել» → P9; «Հարցնել չաթում». A part that lost its price or was archived → 410 with the search.
- **P6 Services** `/services` and **a service** `/services/{service}`: from the services library (AS-020), its groups,
  names and price («սկսած …» when the library price is the base); «Գրանցվել» → P8 kind `service_booking`.
- **P7 About, Contacts** `/about`, `/contacts`: from the site's settings (name, phone, WhatsApp, address, hours, the
  map's point — placeholders until given, D-PX-980); phone and WhatsApp as tap links.
- **P8 A request** (test drive, car order / pre-order, service booking, question): name, phone (required, normalised as
  the clients', D-AS-30), the preferred day and part of the day (test drive, booking — **Q3**), a message. Sent → «Հայտը
  ընդունված է · H-0001» + what happens next («աշխատակիցը կզանգի / կգրի WhatsApp-ով՝ հաստատելու»). Refused: no phone or a
  wrong one («Գրեք 8 թիվ, օրինակ՝ 091 234 567»); a day in the past; more than 5 requests from one phone or address in an
  hour («Շատ հայտեր՝ փորձեք մի փոքր հետո կամ զանգեք …»). Nothing on the site writes a client or a work order — only the
  request.
- **P9 A part ordered** (D-AS-45 Q1, the bank later): the part's card → «Փոխարինենք մեր սերվիսում» with the benefits'
  badges (placeholders) → «Պահեստամաս + տեղադրում» (a day, **Q4**) or «Միայն պահեստամասը» (pick-up at the service,
  **Q5**) → the summary with the part's total (its price × quantity; the installation's price per **Q4**) → «Ուղարկել
  հայտը» with the phone → `part_order` H-0001. The quantity ≤ 99, whole for «հատ» / «հավաքածու». The price shown and
  stored is the catalogue's at that moment; the request keeps it. «Վճարել» and the bank page **later** (a bank chosen).
- **P10 Errors**: 404 (a search + the assistant «Չգտա այս էջը»), 500 / offline (the phone).
- **P11 Language**: «ՀԱՅ / РУС» keeps the page; a text with no Russian yet shows the Armenian (**Q1**).

## The assistant's chat (A-)

- **A1 The first question** (D-AS-40): «Ինչո՞վ օգնեմ» — chips Մեքենա գնել · Թեստ-դրայվ · Պահեստամաս · Սերվիս · Հարց ·
  Այլ («Այլ» opens the free text); each opens its path. The composer is always there (writing; the voice **later**, its
  mic button shown disabled «Շուտով», as D-AS-36's printout).
- **A2 A car**: the assistant asks the budget, body, range; answers with car cards from P2's data (never a number it
  typed, D-PX-986); comparing two models — a table from the cars' specs; → P3's actions inside the chat.
- **A3 A part**: the visitor's words → the fields card (car · part · side / position), editable, «Ճիշտ է» → the search
  over the warehouse's parts (name, code, old code, model): found → 1–3 part cards with price and availability → P9's
  steps inside the chat; in no stock → the pre-order (the same request, «Կբերենք X–Y օրում», **Q6**).
- **A4 Service / test drive**: the service or the car chosen → day and part of day → the request (P8) inside the chat.
- **A5 Misses** (D-PX-985): not found / not understood / cannot help counts a miss (`misses`); misses 1 and 2 — it tries
  differently (a clearer question, the code, the car); at 3 — the WhatsApp card: «Զանգել» (a `tel:` / WhatsApp call) and
  «Գրել» (a `wa.me` link, the message composed from the conversation: the car, the part, the side, what was tried, the
  request's number if any). No «leave your number, we will call».
- **A6 The cap**: when the month's cost reaches the cap (a setting, ~$30) or the model is unreachable, the chat answers
  without the model: «Հիմա չեմ կարող պատասխանել» + the phone and WhatsApp; the pages and P8 keep working.
- **A7 Limits**: a message ≤ 1 000 characters («Կարճացրեք՝ 1 000 նիշ»); at most 30 messages a conversation and 60 an
  hour per address (then A6's card); the conversation kept 90 days, then deleted (D-AS-45 Q3); the visitor's anonymous
  cookie, no login.
- **A8 What it never does**: states a price, stock, a fit or a date not from a card; writes anything but a request;
  sees clients, orders or work orders.

## The management (behind the login)

- **M1 Cars for sale** `/admin/site/cars` (`site.cars.manage`): list (photo, model, year, price, availability, published)
  with filters; a car's form: model (the warehouse's Changan family models), year, trim, colour, price (drams, or
  empty = «ըստ հարցման»), availability (showroom / on order with X–Y days / sold), specs (**Q2**), descriptions HY / RU,
  published, photos (upload ≤ 10 MB each, jpg / png / webp, resized; the first is the cover; drag to reorder). Refused:
  no model; a year in the future or before 2000; on order without its days or min > max; published with no photo
  («Ավելացրեք գոնե մեկ լուսանկար»). Sold → off the site, kept.
- **M2 Requests «Հայտեր»** `/admin/site/requests` (`site.requests.view`): new first, the nav badge with the count of new
  ones; filters kind, status; a request's panel: what was asked (the car / the part with its stored price / the service),
  the phone (tap), the chat's conversation when it came from it, the history. Actions (`site.requests.manage`):
  «Կապվել եմ» (→ contacted), «Ավարտված», «Չեղարկել» (a reason); **a service booking → «Ստեղծել տեխսպասարկում»** in one
  press: the client found by the phone or made from the name and phone (D-AS-45 Q2), then the new work order's page with
  the client filled (the car picked there — S2); a part order → the client the same way and «Ստեղծել վաճառք» opens
  «Ելք»'s new sale with the part and quantity filled (the warehouse answers as today). Refused: a done / cancelled request
  changes no more.
- **M3 The site's settings** `/admin/site/settings` (`site.settings.manage`): name, phone, WhatsApp, address, hours, the
  map's point, the chat's monthly cap, the parts' default days (**Q6**); the month's chat spend and the conversations
  count shown. Refused: a cap < 0; a wrong phone.
- **M4 Conversations** — read in a request's panel only; no separate list now.

## Questions for the owner

- **Q1. Russian.** Parts, sections, services and makes have Armenian and English names, no Russian. (a) Add Russian
  names to them, filled by staff over time; until filled the RU site shows the Armenian — *recommended*; (b) the
  Russian made by Claude at save, staff correct it.
- **Q2. A car's specs** (the design's four icons, the spec table, the filters by body and drive). db.md has none. (a) Add
  body, drive, power (kW), battery (kWh), range (km) as columns, and a free spec table (name / value HY · RU) —
  *recommended*; (b) only a free text description.
- **Q3. Test drive and service booking time.** (a) The visitor picks a day and morning / afternoon, staff confirms by
  phone or WhatsApp — *recommended*; (b) real hour slots from a service calendar (a new schedule to keep).
- **Q4. The installation with a part.** (a) Offered without a price («գինը կհաստատի աշխատակիցը»), the visitor picks a
  day — *recommended*; (b) a library service tied to each part kind with its price.
- **Q5. Getting the part.** (a) Pick-up at the service only for now — *recommended*; (b) delivery too (address, its
  price).
- **Q6. «Կբերենք X–Y օրում» for a part not in stock.** (a) One setting for all parts (e.g. 7–14 days) —
  *recommended*; (b) days per supplier.

## The answers (D-AS-50, 2026-12-12)

Every question (a): Russian names filled by staff, the Armenian until then; the specs as columns + a free table; day and
morning / afternoon; the installation without a price; pick-up only; one «X–Y days» setting.
