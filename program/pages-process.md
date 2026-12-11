# How a new page is built — the phases (D-AS-1)

**Every new page of the car service passes these phases, in this order, each approved by the owner before the next
starts** (the owner, 2026-12-11: «բոլոր նոր կառուցվող էջերի համար այս փուլերով պետք է անցնենք»). They are the path the
warehouse took (D-PX-961…975; step by step in
`trennity/analysis/autoservice-warehouse/build-steps.md`). The program's planner chat (opened in this repository with
`/start`) leads them; the build runs in ticket chats ([tasks/README.md](tasks/README.md)).

Done once for the whole program, not repeated per page: the repository and its hub, the stack, the template (Tabler),
the UI kit, the behaviours law, access (login, roles, permissions). A page uses them.

| # | Phase | What the planner does | What comes out | The owner's gate |
|---|---|---|---|---|
| 1 | **The request** | writes the owner's words verbatim and reads them (the planner's readings marked as his to correct) | a `D-AS-<n>` row in [decisions.md](decisions.md) | — |
| 2 | **Design examples found, not drawn** | searches the internet for real designs of this page's kind in this industry; asks ChatGPT's advice beside them; recommends one or two | a gallery page (an artifact) with the examples, the recommended, ChatGPT's advice | he picks |
| 3 | **The data** (when the page holds reference data) | ChatGPT searches it on our prompt; a random sample checked against the sources | CSV files under `program/analysis/<page>/` + the sample's result | he accepts |
| 4 | **The database** | the tables, columns, keys and rules the page needs, as a structure | `program/analysis/<page>/db.md` | **approved before any build** |
| 5 | **The scenarios** | every scoped scenario of the page (who does what, what the page answers, the refusals with their reasons), and from them the routes | `program/analysis/<page>/scenarios.md` | approved |
| 6 | **The design** | the prompt on the approved scenarios, Tabler-first, the full states at 1440 / 768 / 390, light / dark, HY / EN, our rules (`trennity/design/rules.md`) and the behaviours law; given in Claude Design's project «autoservice» (a new conversation per page) | the prompt `program/design/prompts/<page>.md`; the artifact's link | **approved** (with the designer's own choices named to him) |
| 7 | **The behaviours** | the page's blocks named in [design/behaviours.md](design/behaviours.md); a block the law does not cover gets its rules (worked out with ChatGPT when it is a new kind) | the law amended (B-ARCH-6) | — |
| 8 | **The tickets** | backend ∥ kit growth → screens to the approved design; each an `AS-<nnn>` ticket, each run in its own chat | `program/tasks/features/AS-<nnn>/` | — |
| 9 | **Land and run** | lands each branch (its report's landing block), migrates, seeds / imports, builds, runs | `main`; `php artisan serve` | **he clicks through** the report's list |
| 10 | **The record** | the page's steps added to its own `program/analysis/<page>/build-steps.md` (when, decision, ticket, what came out) | the record | — |

Rules of the path:
- **No examples gallery for a page** (D-AS-7): the look is fixed (Tabler, D-PX-975); phase 2 is not run — the page's
  structure is drawn in our design in phase 6 and approved there.
- **ChatGPT only after the owner's answers** (D-AS-5): when the planner has open questions on a page, ChatGPT is not
  consulted (in any phase) until the owner has answered them — his answers decide what we ask it.
- A phase is never skipped silently: when one does not apply (a page with no reference data skips 3), the planner says so
  in one line when he moves on.
- Never ahead of a gate: no code before 4 is approved, no screens before 6 is approved.
- A correction of his is written at once (`D-AS-<n>`; a design correction also as a rule in `trennity/design/rules.md`),
  and the last word wins.
