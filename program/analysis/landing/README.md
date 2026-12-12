# The public site (landing) — the analysis

The car service's public site, built in this app (D-AS-44), to the design made in trennity (TR-707,
https://claude.ai/artifact/KM9GrxNszuLdTK8go5Xo96, corrections 1–8) and the owner's decisions D-PX-980…996
(`/home/mush/projects/zipup-board/trennity/decisions.md`) and D-AS-38, -40, -44 here. The intake:
[../../backlog/INTAKE-2026-12-12-byd-and-landing.md](../../backlog/INTAKE-2026-12-12-byd-and-landing.md) item 2.

| # | Phase | State | Where |
|---|---|---|---|
| 1 | The request | **done** — D-PX-980…996, D-AS-38, -40, -44 | trennity's and our `decisions.md` |
| 2 | Design examples | not run (D-AS-7) — the design was made in trennity | — |
| 3 | The data | the cars for sale are entered by hand in the new section (D-AS-44); the parts and the service from our database | — |
| 4 | The database | **answered** (D-AS-45) | [db.md](db.md) |
| 5 | The scenarios | **written, six questions open** — AS-024's mocks take (a) (D-AS-48, -50) | [scenarios.md](scenarios.md) |
| 6 | The design | **drawn** in trennity (TR-707), corrections 1–8 in (7: the car search selects only, D-PX-995; 8: the cold star, the trail, the ABC MOTORS layer, D-PX-996), 9 on its way (the orbiting trail, 2 200 ms, D-PX-998); the header's «XYZ» → «ABC Motors» asked by trennity; to be approved with the scenarios | the artifact above; `trennity/design/prompts/design-prompt-autoservice-landing-fix*.md` |
| 7–10 | Behaviours, tickets, land, record | — | — |

## What the build answers (D-AS-44)

- **Where:** the same Laravel app — the public site at `/` (no login), the management behind the login (its own prefix).
- **Cars for sale:** a new management section «Մեքենաներ վաճառքի» — model (the warehouse's makes / models), year, price
  in drams, photos, in the showroom or on order, colour, description; published or not. The site shows only published.
- **The agent:** the chat answers through our server on Claude (a small model), from our database (cars, parts with
  price, the service), under a monthly cap (~$30, D-PX-980); past the cap, or after three misses (D-PX-985), it offers
  our phone / WhatsApp with the message prefilled. Voice (ElevenLabs) later.
- **Languages:** HY + RU.

## Still open (asked at phase 4 / 5)

N-EPC (writing to them, the 10-VIN check — D-PX-980) — outside the build for now.
