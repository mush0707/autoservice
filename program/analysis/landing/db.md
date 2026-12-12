# The public site — the database (phase 4) — answered (D-AS-45)

On D-AS-44 and D-PX-983…996. PostgreSQL 17, as the rest of the app: money in whole drams (`bigint`), every table with
`created_at` / `updated_at` unless it says «never edited», every write of several rows in one transaction. The site
reads the warehouse (parts, their price and free quantity — AS-021), the makes and models, and writes only its own
tables below; nothing on the site writes the stock.

## 1. Cars for sale (D-AS-44, D-PX-983)

| table | columns | notes |
|---|---|---|
| `sale_cars` | id, model_id, year, trim, colour, price, availability, lead_days_min, lead_days_max, description_hy, description_ru, is_published, sort | `model_id` → the warehouse's `vehicle_models` (Changan, Deepal, Nevo); `price` in drams; `availability` `showroom` (Սրահում) · `on_order` (brought in `lead_days_min`–`max` days, D-PX-985) · `sold`; only `is_published` ones on the site; archived by `sold`, never deleted |
| `sale_car_photos` | id, sale_car_id, path, sort | the first is the cover; stored on the public disk, resized at upload |

## 2. The visitor's requests (D-PX-985, -986)

| table | columns | notes |
|---|---|---|
| `site_requests` | id, number, kind, name, phone, sale_car_id, part_id, quantity, with_service, preferred_at, message, conversation_id, status, client_id, work_order_id, handled_by | `number` `H-0001`; `kind` `car_order` · `car_preorder` · `test_drive` · `service_booking` · `part_order` · `question`; `phone` required (normalised as the clients'); `with_service` — the part with our installation (D-PX-986); `preferred_at` — a test drive's / a booking's time; `status` `new` → `contacted` → `done` or `cancelled`; `client_id` set when it is matched to or made a client (by phone); `work_order_id` when a booking becomes a work order (Q2) |
| `site_request_changes` | id, site_request_id, from_status, to_status, user_id, note, created_at | the request's history; never edited |

## 3. The agent's chat (D-PX-984, -985, D-AS-44)

| table | columns | notes |
|---|---|---|
| `chat_conversations` | id, token, locale, misses, ended_at, created_at | `token` — the visitor's anonymous id (a cookie), no login; `locale` `hy` / `ru`; `misses` — the times the agent could not help; at 3 it offers WhatsApp (D-PX-985) |
| `chat_messages` | id, conversation_id, role, content, cards, input_tokens, output_tokens, cost_micro_usd, created_at | `role` `visitor` / `agent`; `cards` — the structured answers (a car, a part with its price — never typed by the model, D-PX-986 —, a form); tokens and cost per answer; never edited; kept per Q3 |

**The cap.** The month's cost = Σ `cost_micro_usd` of this month; at the cap (a setting, ~$30) the agent stops calling the
model and answers with the phone / WhatsApp; the management sees the month's spend.

## 4. The site's settings

| table | columns | notes |
|---|---|---|
| `site_settings` | key, value | the name («XYZ Motors» placeholder, D-PX-990), phone, WhatsApp number, address, hours, the map's point, the chat's monthly cap, the model; managed in the management |

## 5. Permissions (new)

`site.cars.manage` (cars for sale), `site.requests.view`, `site.requests.manage` (statuses, make a client / a work order),
`site.settings.manage` (settings and the chat's cap). The public pages need none.

## Questions for the owner

- **Q1. Buying a part in the chat** (D-PX-986 — redirected to the bank and back). No bank is chosen yet. (a) Now the
  chat makes a **«part_order» request** with the part, the service choice and the phone, and our staff calls / confirms;
  the bank payment comes when a bank is chosen — *recommended*; (b) wait with the parts' purchase until the bank is
  chosen.
- **Q2. A request in the management.** (a) A new list «Հայտեր» (new first, a badge with the count of new ones): a
  service booking becomes a work order with one press (the client found by phone or made), a car order / pre-order
  stays a request — *recommended*; (b) only a list, by hand.
- **Q3. The chat's conversations kept.** (a) 90 days, then deleted (a visitor's words are personal) — *recommended*;
  (b) kept always.
- **Q4. Parts shown on the site.** (a) Every part with a sale price — «Առկա է» when free quantity > 0, else «Կբերենք
  X–Y օրում» (a pre-order) — *recommended*; (b) only the parts in stock.

## The answers (D-AS-45, 2026-12-12)

Q1 (a) a request now, the bank later; Q2 (a) «Հայտեր», a booking → a work order in one press; Q3 (a) 90 days;
Q4 (a) every part with a sale price, its availability shown.

## Added by the scenarios' answers (D-AS-50, 2026-12-12)

| table | change |
|---|---|
| `parts`, `part_sections`, `part_kinds`, `vehicle_makes`, `vehicle_models`, `services`, `service_groups` | + `name_ru` (nullable); the RU site shows `name_hy` while it is empty (Q1) |
| `sale_cars` | + `body` (`sedan` · `suv` · `crossover` · `hatchback` · `minivan` · `pickup`), `drive` (`fwd` · `rwd` · `awd`), `power_kw`, `battery_kwh`, `range_km` (all nullable integers / enums) (Q2) |
| `sale_car_specs` | id, sale_car_id, name_hy, name_ru, value_hy, value_ru, sort — the free spec table (Q2) |
| `site_requests` | `preferred_at` becomes `preferred_date` (date) + `preferred_part` (`morning` · `afternoon`) (Q3) |
| `site_settings` | + `parts_lead_days_min`, `parts_lead_days_max` (default 7, 14) (Q6) |
