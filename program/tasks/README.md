# Ավտոսերվիս program protocol

The contract between the owner, trennity's planner and the ticket sessions of the car service. The repository's
`CLAUDE.md` makes it mandatory. It takes Poxi's protocol (`/home/mush/projects/poxi/tasks/README.md`) in direction and
cuts it to **one repository**: the code and the hub are `/home/mush/projects/autoservice`, the hub is its `program/`
folder (D-PX-973). Paths in this file are rooted at the repository; a path that starts with `trennity/` is in
`/home/mush/projects/zipup-board/trennity/`.

## The cycle

| # | Step | Who | What comes out |
|---|---|---|---|
| 1 | **Request**: the owner's words in the program's planner chat (this repository, `/start`; D-AS-1) — a new page passes [the phases](../pages-process.md) first | owner | a `D-AS-<n>` row in [program/decisions.md](../decisions.md) |
| 2 | **Plan**: open questions asked, the request split into tickets | the program's planner | one `task.md` + `ledger.json` (`waiting`) per ticket, `AS-<nnn>` |
| 3 | **Run**: the ticket's items, tests with the code | a ticket session in this repository (a `claude -p` chat: `bin/ticket-chat.sh AS-<nnn> "<title>"`) | commits on the ticket's branch |
| 4 | **STOP** (a choice that is not the session's): the question as a block | ticket session → owner | `zipup-stop` block; ledger `stopped`; the answer in the ticket's `decisions.md` |
| 5 | **Review** ([below](#the-review-at-the-end)): an independent reviewer reads the diff against the ticket and [review/](../review/README.md) | a reviewer subagent, triaged by the ticket session | `review.md`; fixes in the same chat; deferred items as BACKLOG rows |
| 6 | **Report**: what was done, the tests, the review, «Ինչ փոխվեց», the owner's click-through list | ticket session | `report.md`, ledger `done` |
| 7 | **Land**: the planner reads the report and merges the branch onto `main` | the program's planner | ledger `state_note` «landed … clean» |
| 8 | **Owner checks**: the click-through list in a browser (`php artisan serve`) | owner | every problem a new ticket, every design correction a rule in `trennity/design/rules.md` |

## Where the files live

| Path | What | Written by |
|---|---|---|
| `program/tasks/<type>/AS-<nnn>/task.md` | the ticket ([shape below](#the-task-file)) | the planner |
| `program/tasks/<type>/AS-<nnn>/report.md` | the ticket's dated report | the ticket session |
| `program/tasks/<type>/AS-<nnn>/review.md` | the review's findings and their triage, dated | the ticket session |
| `program/tasks/<type>/AS-<nnn>/ledger.json` | the ticket's one record — **its status is written only here** | the ticket session (the planner when it lands) |
| `program/tasks/<type>/AS-<nnn>/decisions.md` | the owner's answers and the technical choices of this ticket, verbatim | whoever took the decision |
| `program/tasks/<type>/AS-<nnn>/data/` | measurements, screenshots (`<width>-<theme>.png`) | the ticket session |
| `program/backlog/AS-<nnn>/` | the same folder for a ticket with no version yet | as above |
| `program/backlog/BACKLOG.md` | ideas and bugs found along the way, not approved | any session |

`<type>` is `features`, `refactoring`, `bugs` or `analysis`. Task files are written in English; the owner is spoken to in
Armenian. No empty folders or placeholder files; a new document is indexed in its folder's `README.md`.

### Numbering

`AS-001`, `AS-002`, … — the next free number over `program/tasks/*/AS-*` and `program/backlog/AS-*`, three digits, never
reused. A ticket's branch and working folder are its id in lower case (`as-001`).

## The task file

```markdown
# AS-<nnn> — <what, in the owner's terms> (D-PX-<nnn>)

| Field | Value |
|---|---|
| Type / version | features · <version or Unassigned> |
| Branch | `as-<nnn>` from `main` in `/home/mush/projects/.work/as-<nnn>/wt`. Never push. Never `git stash`. |
| Model / effort | e.g. `opus / medium`; say in the first answer which model the chat runs on |
| Complexity | 1–5 ([below](#complexity)) |
| Depth | `light`, `standard` or `wide`, then why ([below](#the-tests)) |
| Needs | tickets it builds on, with their landed hashes |
| Read only | the exact files and sections to read |
| Pre-approved | files, routes, permissions, tables, components, dictionary keys the ticket may add or change |
| Not pre-approved | a new dependency, a new top-level folder, a table outside db.md, a new design token (→ STOP) |

## Request
The owner's words, verbatim, with the decision ids (`trennity/decisions.md`).

## Questions and answers
- Q: … — A: … (owner, verbatim, with the date)

## Task
Goal, scope (pages and their states), acceptance (what the owner will click through), out of scope.

## Project
The screens and the canvas they are built from (Claude Design, project «autoservice»), the scenarios they cover
(`trennity/analysis/autoservice-warehouse/scenarios.md` ids), the design rule ids to keep (`trennity/design/rules.md`),
**the behaviour rules it touches** (`program/design/behaviours.md` ids, e.g. `B-FILTER-1…34, B-STOCK-1…18` — every
ticket names them, **a server-only one too** (D-AS-17); a behaviour the law lacks — a rule of what is allowed, refused,
counted or kept — is an amendment item of the same ticket), the tables they read and write (`db.md` §).

## Engineering
### Done — what exists that this builds on (path:line)
### Planned — routes and their permissions, controllers, Form Requests, migrations, Inertia pages, kit components, i18n keys, tests

## Sources
- paths read while writing the ticket

## Items
1. … (numbered; the last three are always **Docs**, **Review**, **Report**)

## Done when
- …
```

A ticket that has started is frozen: a change of scope is a new ticket or a STOP answer, not an edit of `task.md`.

### Complexity

| C | Basis (the first row that holds, from 5 down) | Usual model / effort |
|---|---|---|
| 5 | a protocol or rule that changes how tickets are written; auth, the layout, shared ground | opus / high |
| 4 | a designed page built one to one with every scenario's state; server and front together; a STOP is likely | opus / medium–high |
| 3 | one page or window with its states and its routes; a migration with its model | sonnet / medium, opus / medium when a design must be read |
| 2 | one component or one route with its test | sonnet / medium |
| 1 | one file, a text, a class | sonnet / low |

## Ticket working folder

Everything a ticket needs outside the shared checkout is in **one folder, `/home/mush/projects/.work/as-<nnn>/`**:

```bash
W=/home/mush/projects/.work/as-<nnn>
git -C /home/mush/projects/autoservice worktree add -b as-<nnn> "$W/wt" main
cd "$W/wt" && composer install && npm ci && cp /home/mush/projects/autoservice/.env .env
```

The ticket's code **and** its `program/tasks/<type>/AS-<nnn>/` files are committed on that branch, so one merge lands
both. `git add <paths>` then `git commit --only <paths>`; never a bare commit; never `stash`, `reset`, `checkout --`,
`clean`. Every message ends with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## The tests

The PHP tests run on the database `autoservice_test` of the container `tb-pg-test` (`bin/test-db start`): one PHP run at
a time on the machine, so every heavy command goes through the lock — `flock /tmp/autoservice-heavy.lock php artisan
test`, the same for `npm test` and `npm run build`. The ticket's **Depth** decides what it runs:

| | **light** | **standard** | **wide** |
|---|---|---|---|
| **When** | a text, a class, an icon, one component's look; no logic | logic in one page or component, one route with its Form Request, a migration | shared ground: auth, `HandleInertiaRequests`, the layout, `app.ts`, `config/`, a dependency, the kit's shared logic |
| **Tests** | the test file of what it changed, if one exists (`php artisan test --filter <Test>`, `npx vitest run <file>`) | the test files of what it changed and the ones it adds | `php artisan test` and `npm test` whole |
| **At the end** | `npm run build` only if a `.vue` / `.ts` changed | `npm run build` | `npm run build` |
| **Reviewer** | none | when logic changed or more than four code files | always |
| **Shots** | none | the page at 1440 and 390, light (the owner looks) | every page it touches at 1440 / 768 / 390, light and dark |

A ticket adds a test for every route it adds (the page answers its Inertia component, a person without the permission
gets 403, a guest goes to the login, each refusal of its Form Request on its field) and a Vitest for every new piece of
component logic. Screenshots are files in the task's `data/` (`<width>-<theme>.png`), never opened in the chat.

## The review at the end

**When.** After the last code item and the Docs item, before the Report, in the tickets whose depth names it.

**How.**

1. The ticket session runs one reviewer subagent (opus), giving it: the ticket path, the base commit, the worktree, and
   [program/review/README.md](../review/README.md) as its instructions. The reviewer reads the diff and returns
   findings; it changes no file.
2. The session checks every finding against the code (a finding is a claim, not a fact) and gives it one verdict:

   | Verdict | Meaning | What happens |
   |---|---|---|
   | **Fix** | real and in the ticket's scope | fixed in the same chat, listed under **Applied** with the commit |
   | **Deferred** | real, cheap to postpone | a BACKLOG row with its **trigger** |
   | **Rejected** | wrong, or out of scope | one line why |
   | **Kept as is** | real, but the fix costs more than it buys | one line why |
   | **Owner** | a choice the session may not take (scope, look, money, data) | a `zipup-stop` block |

3. `review.md`, dated: `## Review <date> (<reviewer>, <model>)`, then **Applied**, **Deferred**, **Rejected**, **Kept as
   is**, **Owner**, each a table `| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |` (an empty
   section is left out).
4. The ledger's `review` key: `{"at": "…", "by": "…", "findings": n, "fixed": n, "deferred": n, "rejected": n, "kept": n, "owner": n}`.

Every new class of finding the triage confirms becomes one line in [review/README.md](../review/README.md) § Check, in
the same commit, so the next review catches it.

## Ledger (after every ticket)

At the end of every ticket (in the same commit as the report) and at every STOP (status `stopped`): `ledger.json` in the
ticket's folder.

```json
{
  "id": "AS-001",
  "title": "The warehouse's places: rows, racks, cells",
  "kind": "ticket",
  "zb": "D-PX-966",
  "repo": "autoservice",
  "type": "features",
  "versions": [{"id": null, "scope": null, "status": "done"}],
  "version": "backlog",
  "status": "done",
  "state_note": "one line: where it stands",
  "apps": ["app"],
  "screens": ["warehouse"],
  "complexity": 4,
  "report": "tasks/features/AS-001/report.md",
  "source": null,
  "needs": [],
  "decisions": [],
  "backlog": {"opened": [], "closed": []},
  "deviations": [],
  "review": null,
  "product": {"done": ["what a person can now do"], "planned": []},
  "engineering": {"done": ["routes, pages, tables, tests"], "planned": []},
  "updated_at": "2026-12-11 12:30 +04:00"
}
```

- `zb` keeps the board's key name; it holds the trennity decision the ticket comes from.
- `repo` is always `autoservice`; `apps` is `["app"]`; `screens` names the pages the ticket changes.
- `status`: `done`, `partial`, `running`, `stopped`, `waiting`, `deferred`. **Status is written only here.** Facts only
  from the report and git; unknown → `null` / `[]`. Paths in it are relative to `program/`.

Reading the status of every ticket:

```bash
for f in /home/mush/projects/autoservice/program/{tasks/*/*,backlog/*}/ledger.json; do [ -f "$f" ] && jq -r '[.id, .status, (.complexity // "-"), .state_note] | @tsv' "$f"; done | column -t -s $'\t'
```

## Blocks the owner answers

The same blocks as Poxi and Zipup, so the board reads them unchanged: `zipup-stop` (a question: `id`, `question`,
options `a: <label> | <what happens>`, one `(recommended)`, `free: yes|no`), `zipup-owner` (a command the owner runs:
`id`, `kind`, `cwd`, `run`, `does`, `expect`, `reversible`; never a password or a token), `zipup-checks` (a
click-through list: `ticket`, `list`, `where`, then `- <place> | <what to look at>`). They stand in `report.md` and in
the chat's last answer, with one plain line above each.

## Landing

At the end the report's «For the owner» holds the landing block: the dry run done by the session (`git merge --no-ff
--no-commit` of the branch in a throwaway worktree of `main`, removed after; clean or the conflicts) and the clean-up
(`git worktree remove …`, `git branch -d as-<nnn>`, `rm -rf /home/mush/projects/.work/as-<nnn>`). The planner lands; a
session never merges into `main` unless its ticket says so. Nothing is pushed: the repository has no remote until the
owner gives one.

## What changed, in product words

Every ticket ends its last answer, and `report.md`'s «For the owner», with **«Ինչ փոխվեց»**: one line per change,
`<page / window / button> — <what the person sees or does now> (before: …)`, in Armenian, no paths or classes; at most
ten lines; nothing changed → `Ինչ փոխվեց — ինտերֆեյսում ոչինչ` and one line on what was done instead.
