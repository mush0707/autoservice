# AS-003 — the warehouse's screens: Պահեստ (three tabs, the part's page, every scenario's window) and the Login brought to the approved design (D-PX-969 … D-PX-975)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-003` from `main` (7563024) with `as-002` merged in, in `/home/mush/projects/.work/as-003/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high (the chat runs on Claude Opus 5.5) |
| Complexity | 4 — a designed page built one to one with every scenario's state; server props and the front together |
| Depth | `wide` — the shell (`AppLayout`, the account menu), the Login and kit pieces change besides the four pages |
| Needs | AS-001 (TR-701, the law and the kit, `7563024`), AS-002 (TR-702, the server, branch `as-002` at `b0b1e2d` — not landed yet, merged into this branch) |
| Read only | `program/design/behaviours.md` § 0, § 1, § 6, § 7, § 8, § 9, § 11, § 12, § 15; the scenarios; the design artifact (below); AS-002's README «The warehouse» |
| Pre-approved | `resources/js/Pages/Warehouse/*.vue`, `resources/js/warehouse/**`, `resources/js/Pages/Auth/Login.vue`, `resources/js/Layouts/*`, additions to `resources/js/ui/` with their Vitest, `resources/js/i18n/{hy,en}.ts`, an optional prop on the part's page (`tree`), the login's «signed out» note, feature tests |
| Not pre-approved | a new dependency, a table, a new route or permission, a new design token (→ STOP) |

## Request
trennity TR-703 (`/home/mush/projects/zipup-board/trennity/tasks/TR-703-autoservice-warehouse-screens/task.md`): «The page «Պահեստ» in
Inertia: its three tabs (Պահեստամասեր · Տեղեր · Քիչ մնացորդ) as the design draws them; every scenario with its states (empty,
loading, error, refused with the reason); the place picker (cell from the tree / by code, or a description with the autocomplete and
«+ Ավելացնել նոր …»); the part's add / edit (side panel or page, as designed); the import's dry-run and apply; makes and models. Only
the kit's components and its behaviours (no page-made animation or filter logic). 1440 / 768 / 390, light / dark, HY / EN. Feature
tests for each Inertia page's props and actions; Vitest for the page logic; `npm run build` clean.» Grown (D-PX-975): the approved
design is «Car service: Login and Warehouse» (https://claude.ai/artifact/HRUGcd3guHwMtbzhRJHxNP) — the source of truth; the part as a
full page, «Տեղեր»'s inner switch Cells / Outside cells, «Քիչ մնացորդ» its own tab, `btn-main`; also the built Login brought to this
design (its look only); the service's name, logo, the admin's name and the address stay placeholders.

## Task
The scenarios 0.1, A1–A8, B1–B3, C1–C7, D1–D5 (`/home/mush/projects/zipup-board/trennity/analysis/autoservice-warehouse/scenarios.md`)
on four Inertia pages answered by AS-002's routes, at 1440 / 768 / 390, light / dark, HY / EN.

## Items
1. The shell and the Login to the design.
2. Kit additions the pages need (with Vitest).
3. Պահեստամասեր (C1, C2, C5, C6, C7) and the part form (C3, C4).
4. The part's page (D4) with put / change / move (D1–D3), archive / delete (C5).
5. Տեղեր (A1–A8, B1, B2) and Քիչ մնացորդ (D5).
6. Feature tests, Vitest, the screenshots.
7. **Docs** · 8. **Review** · 9. **Report**
