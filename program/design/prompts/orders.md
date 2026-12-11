# Design prompt — the car service: «Պատվերներ» (orders to suppliers) — phase 6 (D-AS-4, -6, -9…13)

Carries: G-UX-01…22, PX-09, PX-18, PX-20, PX-22…25 (`trennity/design/rules.md`), the behaviours law
(`program/design/behaviours.md`). On the approved [scenarios](../../analysis/orders/scenarios.md) (D-AS-13) and
[database](../../analysis/orders/db.md) (D-AS-12). Given in Claude Design's project «autoservice», a new conversation, beside
the approved «Car service: Login and Warehouse» — the look is fixed (D-PX-975); the structure is drawn here and approved
here (D-AS-7).

Copy everything below the line.

---

Car service — «Պատվերներ» (orders to suppliers): design this page as a new design artifact, in the same look as the approved
«Car service: Login and Warehouse» of this project.

**What this is.** The car service's own management system (Tabler admin: the sidebar Գլխավոր · Պահեստ · Պատվերներ ·
Տեխսպասարկում · Հաճախորդներ). **Design only «Պատվերներ»**, completely, plus the one change it makes in «Պահեստ». The orders
are **purchases of parts from suppliers** — today one kind, the scenario «Պատվեր դեպի Չինաստան» (the supplier is a Chinese
company, e.g. «MOBITECH CO., LTD»; the cars are Changan, Deepal, Nevo, BYD). The parts are the warehouse's library (each with
its manufacturer's code, e.g. `C673F280104-3803`, `C385F280703-0305`). The people: the owner / administrator at a desktop,
the storekeeper at a tablet (he receives the goods).

**The look — the same as the approved Warehouse.** Tabler (`@tabler/core`, Tabler Icons): its layout, page header with title
and actions, cards, tables with search / filters / pagination, forms, badges, dropdowns, modals, side panels, light and dark.
Use the Warehouse artifact's components as they are drawn there (its table, filter bar, segmented control, windows, the stock
window's stepper, toasts, empty states). Our rules: everything pressable looks pressable at rest; a filter dropdown shows its
chosen value in place of its name; the main action filled in the theme's strongest contrast, every other bordered; a
destructive action outlined in danger; small windows centred at every width; no box inside a box inside a box; a refusal says
what to do in the words of the thing to fix; colour only for meaning, always with its word; a mono for codes and numbers
(`P-0001`, `261210MS09688ED`, part codes); tabular figures; 44 px targets on a tablet and a phone; text fields ≥ 16 px on a phone.

**The statuses** of an order (one badge each, colour + word, the same everywhere): Սևագիր (draft) · Սպասման մեջ (waiting) ·
Ակտիվ (active — the supplier confirmed, read-only from here) · Pickup (the invoice came) · Մաքսայինում (at customs) ·
Ստացված (received) · Չեղարկված (cancelled). Show them as a steps line on the order's page with who and when for each passed step.

**The page's structure — your proposal, drawn and argued** (the owner approves the structure on your drawing): one list of
orders with the page's global actions; an order's own page; an invoice's own page; the windows below. Show where each global
button lives and how «Մնացած» stands out without shouting.

**The scenarios to draw — every one, with its states (empty, loading, error, refused with the reason):**

- **O1 The list** `/orders`: our number `P-0001`, the scenario, the supplier, the status badge, the supplier's order no, the
  invoice no, the lines count, the date, and the row's **«Մնացած»** button (O9). Filters: status, supplier, scenario. **Search by
  our number, the supplier's order no and the invoice no** (one field). Newest first, paginated. Empty: «Պատվերներ դեռ չկան» +
  «Նոր պատվեր». **The page's global buttons:** «Նոր պատվեր» (main), **«Մուտքագրել ինվոյս»**, **«Մնացած»** (the general one, with
  its count), «Մատակարարներ».
- **O2 New order / O3 edit** (draft and waiting only): the supplier (a select of active suppliers; may stay empty in a draft);
  the lines — a part from the library (search by name, code, old code «հին կոդ … → …», model; a part without a code greyed
  «Կոդ չկա», not pickable), the quantity (the stepper, the unit beside it); a part once per order; remove a line. «Պահպանել
  սևագիր» and **«Ուղարկել սպասման»** (needs the supplier and one line — refused otherwise, on the field). Draw it as a page or a
  wide side panel — your call, argued.
- **O4 Activate** (in waiting): a small window — **the supplier's order number** (the PO contract's «Contract No», e.g.
  `261210MS09688ED`) required, and optionally the PO contract's file (xlsx / pdf). Refused: empty; the same number on another
  order of this supplier («Այս համարով պատվեր արդեն կա՝ P-0007»). After it the order reads «Ակտիվ» and nothing is editable.
- **O5 The order's page** `/orders/{order}`: the header (number, scenario, supplier, status, the supplier's no, the invoice no as
  a link), the steps line with the history, the lines table (part, code, ordered, **confirmed**, **remaining**, the invoice's unit
  price and amount with the currency «USD» when there is one), the files (the PO contract: upload / download), its «Մնացած», and
  only the actions its status allows (Խմբագրել · Ուղարկել սպասման · Ակտիվացնել · Չեղարկել).
- **O6 Cancel** — only in draft, waiting or active: a confirm window with **the reason required** («Գրեք չեղարկման պատճառը»);
  the cancelled order shows the reason. Once an order is in an invoice the cancel is not offered (say why in its tooltip).
- **O7 «Մուտքագրել ինվոյս»** (the page's global button): pick one file (xls / xlsx — a packing-list-shaped table: part no,
  description, quantity, unit price and amount in USD, **ORDER NO per row**, case no). **The system finds the orders by the
  ORDER NOs in the file** and shows **a preview grouped by order**: per order its header (P-0003 · 261210MS09688ED) and its rows —
  code, part, quantity in the file, ordered, the difference — with the unit price / amount and the currency. **A row whose
  order is not ours / not active, or whose code is not in that order, is shown in a disabled style with its reason and
  ignored** («Այս կոդը P-0003-ում չկա · անտեսվում է»). The invoice number prefilled from the file's name, editable. Totals.
  «Հաստատել» → the orders move to Pickup. States: reading the file; a file of the wrong shape («Չգտնվեց ORDER NO սյունակը»);
  no row of an active order; orders of two suppliers in one file; the invoice number already used.
- **O8 The invoice's page** `/orders/invoices/{invoice}`: number, supplier, currency, status, its orders (links), every row
  (ignored rows disabled), the file to download. Its steps act on **all its orders at once**: **«Հասել է մաքսային»**, then
  **«Ստացված»** — the invoice's whole list with a **«Վթարված»** quantity per row (0 … the row's quantity); a summary line before
  saving «Պահեստ կմտնի 187 · Վթարված 3»; a confirm; after it the good quantity is in the warehouse **with no place yet**, the
  damaged listed apart on the invoice. Refused: damaged above the row's quantity.
- **O9 An order's «Մնացած»**: on each row and on the order's page a **coloured button with the count** of lines not filled
  (hidden at 0); it opens a window — part, code, ordered, **in the invoice in green**, remaining. Read-only.
- **O10 The general «Մնացած»** (the page's button): the same window over every order, **filtered by supplier**; here lines are
  picked (checkboxes, the remaining quantity proposed, editable) and **«Ստեղծել նոր պատվեր»** makes a draft for that supplier;
  the picked lines leave the list. Empty: «Մնացած ապրանք չկա».
- **O11 Suppliers** (the page's button): a window — the list (name, country, phone, e-mail, active), add / edit (name,
  country, phone, e-mail, note), archive / restore. Refused: an empty or repeated name, a malformed e-mail.
- **O12 In «Պահեստ»:** a filter **«Չդասավորված»** on Պահեստամասեր (the parts received with no place, with the count), and
  «Տեղադրել» on such a row — the approved «Տեղափոխել» window from «Առանց տեղի» to a cell or a described place, the whole
  quantity offered.

**Frames to return:** every scenario at **1440, 768 and 390**, light and dark, in Armenian; the longest labels in English at
390; the device widths labelled with their icon. A live prototype of the main path: Նոր պատվեր → lines → Ուղարկել սպասման →
Ակտիվացնել (the number) → Մուտքագրել ինվոյս (the preview, an ignored row) → Հաստատել → Մաքսային → Ստացված (3 damaged) →
the order's «Մնացած» → the general «Մնացած» → a new draft. **Name every choice of your own** (a structure, a component the
Warehouse does not have) in a short list at the end, so the owner can approve or change each.

Sample data: suppliers «MOBITECH CO., LTD» (Չինաստան), «Chongqing Auto Parts Trading» (Չինաստան), one archived; orders
P-0001…P-0012 in every status; lines like «HEATER ASSY · C673F280104-3803 · 1», «DISPLAY TERMINAL ASSY, SMART COCKPIT ·
C673F280401-0109-AA · 1 · 1260.04 USD», «SMART KEY ASSY · C385F280703-0305 · 140 · 54.00 USD · Deepal», «SMART KEY ASSY ·
C236F280705-0200 · 25 · S07»; supplier numbers like `261210MS09688ED`, `261120MS09167ED`; an invoice `261119MS09131ED`.
