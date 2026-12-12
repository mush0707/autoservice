# Design prompt — the car service: «Հաճախորդներ», «Տեխսպասարկում» and the warehouse's «Ելք» — phase 6 (D-AS-20, -23…25, -30, -32, -36, -37)

Carries: G-UX-01…28, PX-09, PX-18, PX-20, PX-22…25 (`trennity/design/rules.md`), the behaviours law
(`program/design/behaviours.md`, its § 18 layout). On the answered [scenarios](../../analysis/clients-service/scenarios.md)
and [database](../../analysis/clients-service/db.md). Given in Claude Design's project «autoservice», a new conversation,
beside the approved «Car service: Login and Warehouse» and «Պատվերներ» (D-AS-14) — the look is fixed (D-PX-975); the
structure is drawn here and approved here (D-AS-7).

Copy everything below the line.

---

Car service — «Հաճախորդներ» (clients and their cars), «Տեխսպասարկում» (work orders) and the warehouse's new block «Ելք»:
design them as one new design artifact, in the same look as the approved «Car service: Login and Warehouse» and
«Պատվերներ» of this project.

**What this is.** The car service's own management system (Tabler admin: the sidebar Գլխավոր · Պահեստ · Պատվերներ ·
Տեխսպասարկում · Հաճախորդներ — **the current item filled in the primary blue, white text and icon**). The service repairs
Changan, Deepal and Nevo cars. **A client** (a person or a company) has cars — or none: someone who only buys parts. **A
work order** is a car's visit: works from a services library and parts **requested from the warehouse**; the warehouse
answers each request in its new block «Ելք», which also holds direct sales, returns and write-offs. The people: the
service advisor at a desktop (clients, work orders), the storekeeper at a tablet («Ելք»).

**The look — the same as the approved Warehouse and Orders.** Tabler (`@tabler/core`, Tabler Icons) and those artifacts'
components as drawn there (the table, the filter bar, the segmented control, windows with the ✕ at the right end of the
head, side panels, the stock window's quantity stepper — always one row «− number unit +», the part search with «Կոդ չկա»
greyed and «Վերջինները» on an empty field, toasts, empty states, the steps line with its history). Our rules: everything
pressable looks pressable at rest; a filter dropdown shows its chosen value in place of its name; the main action filled
in the theme's strongest contrast, every other bordered; a destructive action outlined in danger; small windows centred
at every width; **a window with a table as wide as its table needs, no sideways scroll while the screen has room**; one
edge line for the head, the body and the foot (16 px gutter on a phone and a tablet, 24 px on a desktop); no box inside a
box inside a box; a refusal says what to do in the words of the thing to fix; colour only for meaning, always with its
word; a mono for numbers and codes (`T-0001`, `S-0001`, `R-0001`, plates `35 OO 123`, VINs, part codes); tabular figures;
money in whole drams «45 000 ֏»; 44 px targets on a tablet and a phone; text fields ≥ 16 px on a phone.

**The statuses** of a work order (one badge each, colour + word): Ընդունված · Աշխատանքում · Պատրաստ · Հանձնված ·
Չեղարկված — a steps line on its page with who and when. A part's request: Սպասում է պահեստին · Տրված · Մասամբ տրված
(with the missing count) · Չկա · Պատվիրված (P-0007 as a link).

**The structure — your proposal, drawn and argued** (the owner approves it on your drawing): the clients' list, a client's
page with tabs, a car's page (its service book); the work orders' list and a work order's page; the warehouse's «Ելք» as a
new tab or page of «Պահեստ» — your call, argued; the windows below. Show where each global action lives.

**The scenarios to draw — every one, with its states (empty, loading, error, refused with the reason):**

- **C1 Clients** `/clients`: name (a company with its badge), main phone, the cars as plate chips («Մեքենա չկա»), the last
  visit, the open work orders. Search by name, phone, plate, VIN; filters person / company, with / without a car, archived.
  Empty: «Հաճախորդներ դեռ չկան» + «Նոր հաճախորդ».
- **C2 New client** (a side panel): person / company (a segment); name; phones (one required, «Ավելացնել հեռախոս»); a
  company's ՀՎՀՀ; e-mail; note; optionally the first car. Refused: **a phone another client holds** — «Այս հեռախոսը
  Արամ Պետրոսյանինն է» with a link; a ՀՎՀՀ already used; no name; no phone.
- **C3 The client's page**: the header (name, phones as call links, e-mail, note, «Խմբագրել», «Արխիվացնել» — refused
  while a work order is open, say why); tabs **Մեքենաներ** · **Տեխսպասարկումներ** · **Գնումներ** (sales and returns).
- **C4 A car**: make → model (the warehouse's), year, plate, VIN (17 characters), mileage, note. Refused: a VIN another car
  holds (its owner, a link); a future year.
- **C5 «Փոխել տիրոջը»** on a car: pick or make the new client; the car's history line stays.
- **C6 The car's page**: its owner and past owners, its work orders by date with the mileage at each — a service book.
- **S1 Work orders** `/service`: number `T-0001`, client, car (model + plate), status, total, date. Filters: status, the
  parts' state («Սպասում է պահեստին», «Պակաս կա»); search by number, client, phone, plate, VIN. Open first.
- **S2 New work order**: the client (search; «+ Նոր հաճախորդ» in place), the car (or «+ Նոր մեքենա»), the mileage at
  arrival (refused below the car's last, naming it), the complaint.
- **S3 The works**: add from the services library (search, grouped) — its price copied, editable; or a typed work.
- **S4 The parts**: the part search (name, code, old code, model; the free quantity shown), the quantity stepper, the price
  prefilled from the part's sale price, editable — each line a request «Սպասում է պահեստին» until answered.
- **S5 The steps**: Աշխատանքում → Պատրաստ → **«Հանձնել»** — a confirm with the total (works + issued parts); **a request
  the warehouse has not answered is named in the confirm and left out** («Արգելակի բարձիկներ — պահեստը չի պատասխանել,
  չի մտնի հաշվի մեջ»); after it the sale `S-0042` links from the page.
- **S6 The missing**: a line given in part shows its missing count; «Պատվիրել պակասը» asks **which lines and how many**
  (checkboxes, editable quantities), then **a new draft order** or **attach to an existing draft / waiting order** (a pick
  of P-…); the line then reads «Պատվիրված · P-0007».
- **S7 Cancel**: the reason required; «the reserved parts return to their shelves» said in the confirm.
- **S8 The work order's page**: header (number, client, car, mileage, complaint, status), steps with history, works,
  parts (asked, given, missing, order link, price, amount), the total; **«Տպել» shown disabled with «Շուտով»** (D-AS-36).
- **S9 The services library** (a window from the page — a table, so wide enough): groups and services with their price;
  add, rename, change the price, archive.
- **W1 «Ելք»** in the warehouse: tabs **Հարցումներ** (open requests, oldest first: work order, car, part, quantity, free
  quantity) · **Վաճառք** · **Դուրսգրում**. **The «Պահեստ» item in the sidebar shows the count of unanswered requests**
  as a badge (D-AS-37), falling as they are answered.
- **W2 Accept a request**: the places holding the part with their free quantity; how many from which (prefilled from the
  fullest); in full or in part; «Չկա» answers 0. Refused: above a place's free quantity.
- **W3 A direct sale**: **the client required** (pick or make, no car needed); lines (part, place, quantity, price); a
  confirm with the total → `S-…`.
- **W4 A return**: from a sale; the lines and how many come back (≤ sold less returned); each **good** (back with no place,
  «Չդասավորված») or **broken** (written off); → `R-…`.
- **W5 A write-off**: part, place, quantity, reason (Վնասված · Կորած · Ներքին օգտագործում · Այլ — a note required); the
  orders' damaged items offered with «Դուրս գրել».

**Frames to return:** every scenario at **1440, 768 and 390**, light and dark, in Armenian; the longest labels in English
at 390; the device widths labelled with their icon. A live prototype of the main path: Նոր տեխսպասարկում (a new client
and car in place) → works → parts → «Ելք» accepts one in part → «Պատվիրել պակասը» → attach to P-… → Պատրաստ → Հանձնել
(one request unanswered, named) → the sale → a return of one part (broken). **Name every choice of your own** (a
structure, a component the Warehouse and Orders do not have) in a short list at the end, so the owner can approve or
change each.

Sample data: clients «Արամ Պետրոսյան» (+374 91 123456, Changan CS55 Plus 2022, `35 OO 123`), «Լիլիթ Հովհաննիսյան» (no car),
«ԱՎՏՈՏՐԱՆՍ ՍՊԸ» (ՀՎՀՀ 02345678, three Deepal S07); work orders T-0001…T-0015 in every status; works «Յուղի փոխում · 8 000 ֏»,
«Ընթացային մասի ախտորոշում · 5 000 ֏», «Արգելակային բարձիկների փոխում · 12 000 ֏»; parts «Յուղի զտիչ · C201F280100-0101 · 1
· 6 500 ֏», «Առջևի արգելակի բարձիկներ (հավաքածու) · C385F350201-0400 · 1 · 38 000 ֏»; sales S-0001…, a return R-0001.
