# AS-022 — Clients / Service screens: clients, cars, work orders, the services library — to the approved design (D-AS-41)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-022` from `main` **after AS-021 has landed** in `/home/mush/projects/.work/as-022/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 4 — six pages and their windows on the kit |
| Depth | `wide` — the pages, the kit if it grows: `npm test` whole, `php artisan test` (props), `npm run build`, the reviewer; shots of every scenario at 1440, 768, 390, light and dark |
| Needs | AS-021 on `main` |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; **the design https://claude.ai/artifact/ERFUxMZXHrN19RaDdwmJLt (approved, D-AS-41, with correction 1 — read its frames with the artifacts tools: `list_files`, `read_file` of `project/Service.dc.html` and `canvas.json`)**; `program/analysis/clients-service/scenarios.md` C1–C6, S1–S4, S7–S9; `program/design/behaviours.md` whole (§ 0, § 1, the kit map § 17, layout § 18); `trennity/design/rules.md` G-UX-01…30; `resources/js/ui/`; the orders' screens (AS-009) as the closest pattern |
| Pre-approved | `resources/js/Pages/{Clients,Cars,Service}/`, `resources/js/clients/`, `resources/js/service/`; the kit (`resources/js/ui/`) where the design needs a component it lacks; `resources/css/app.css` within the tokens; `resources/js/i18n/{hy,en}.ts`; the sidebar items; **`behaviours.md` — the screens' rules (B-CLIENT, B-CAR, B-WORK amended, § 17)**; Vitest |
| Not pre-approved | the server beyond props shaping; «Ելք» and the handover / missing windows (AS-023) (→ STOP) |

## Task
Draw C1–C6, S1–S4, S7–S9 to the design: the clients' list and states, the new client panel (person / company, phones,
the refused phone with its link), the client's page with its tabs (**word, count and next tab never touching — G-UX-30**),
cars and the owner change, the car's service book, the work orders' list and states, the new work order (client and car
made in place), works and parts (the part search with «Վերջինները», the one-row stepper), the work order's page (steps
with history, «Տպել» disabled «Շուտով»), cancel, the services library window (wide enough for its table, G-UX-28).

**Nothing broken (D-AS-39, G-UX-30):** before the report, every screen measured in the browser at 1440, 768, 390, light
and dark, HY and EN: no text touching / overlapping / cut, no control wrapping inside itself, no sideways scroll in a
window with room, one edge line. The report lists what was measured.

**Acceptance (the owner clicks):** the design's prototype path up to «Պատրաստ» (without «Ելք»): a new work order with a new
client and car, works, parts requested, the steps; the clients' pages.

## Items
1. The pages and windows; the kit's growth with its Vitest.
2. The law's screen rules.
3. `npm test`, `php artisan test`, `npm run build` green; the shots; the breakage measurement.
4. **Review** — the reviewer (`wide`).
5. **Report** — with the landing block and the click-through list.
