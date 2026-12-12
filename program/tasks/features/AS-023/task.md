# AS-023 — the warehouse's «Ելք» screens, handing over, the missing ordered — to the approved design (D-AS-41)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-023` from `main` **after AS-022 has landed** in `/home/mush/projects/.work/as-023/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 4 — a new warehouse block with three tabs and five windows, the nav badge |
| Depth | `wide` — as AS-022 |
| Needs | AS-022 on `main` |
| Read only | as AS-022, and `scenarios.md` S5, S6, W1–W5; the orders' general «Մնացած» (AS-009, AS-019) |
| Pre-approved | the part's page (`resources/js/Pages/Warehouse/Part*` and its props) for B-028; `resources/js/Pages/Warehouse/Exit*`, `resources/js/exit/`; the work order's handover and «Պատվիրել պակասը» windows; the orders' «Մնացած» gaining «Կցել պատվերին»; the sidebar's «Պահեստ» badge (the shared count); the kit where needed; `app.css` within the tokens; i18n; **`behaviours.md` — the screens' rules (B-EXIT, B-SALE, B-RETURN, B-WRITEOFF amended; B-NAV for the badge; § 17)**; Vitest |
| Not pre-approved | the server beyond props shaping (→ STOP) |

## Task
Draw W1–W5, S5, S6 to the design: «Ելք» with Հարցումներ · Վաճառք · Դուրսգրում (counts never touching — G-UX-30),
answering a request (places, free quantity, in part, «Չկա»), the direct sale (client required), the return (good / broken),
the write-off (reasons, the note for «Այլ», the orders' damaged items), «Հանձնել» (the total, an unanswered request named
and left out, the sale's link and toast), «Պատվիրել պակասը» (which lines, how many → a new draft or attach to a draft /
waiting order), the «Պահեստ» badge with the unanswered count.

**Also (B-028, W6):** the part's page lists its sales, returns and write-offs in its movements (who, when, the number with its link, the quantity) — the props shaped from AS-021's rows; B-028 closed.

**Nothing broken (D-AS-39, G-UX-30):** as AS-022 — measured at 1440, 768, 390, light and dark, HY and EN.

**Acceptance (the owner clicks):** the design's whole prototype path: new work order → works → parts → «Ելք» answers one in
part → «Պատվիրել պակասը» → attach to P-… → Պատրաստ → Հանձնել (one unanswered, named) → the sale → a return of one part
(broken); a direct sale; a write-off; the badge falling as requests are answered.

## Items
1. The block, the windows, the badge; the kit's growth with its Vitest.
2. The law's screen rules.
3. `npm test`, `php artisan test`, `npm run build` green; the shots; the breakage measurement.
4. **Review** — the reviewer (`wide`).
5. **Report** — with the landing block and the click-through list.
