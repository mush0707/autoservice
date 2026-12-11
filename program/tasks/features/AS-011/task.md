# AS-011 — the password's eye shows the state (D-AS-18, G-UX-23)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-011` from `main` in `/home/mush/projects/.work/as-011/wt`. Never push. Never `git stash`. |
| Model / effort | sonnet / low; say in the first answer which model the chat runs on |
| Complexity | 1 — one icon swap, its rule and its test |
| Depth | `light` — `npx vitest run` of the login's test (a new one if none), `law.test.ts`, `npm run build`; no reviewer; shots of the login at 390, light, visible and hidden |
| Needs | — |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; `trennity/design/rules.md` G-UX-23; `program/design/behaviours.md` § 9 (B-FIELD); `resources/js/Pages/Auth/Login.vue:115-127` |
| Pre-approved | `resources/js/Pages/Auth/Login.vue`; a Vitest beside the page's tests; `program/design/behaviours.md` (one B-FIELD rule for a secret's show / hide toggle) |
| Not pre-approved | anything else (→ STOP) |

## Request
The owner, 2026-12-12 (D-AS-18), on a screenshot of the login with the password visible and a crossed-out eye: «իկոնկան թարս է դրել».

## Task
The toggle shows the **state**: `IconEye` (open) while the password is visible, `IconEyeOff` (crossed) while it is hidden.
The `aria-label` / `title` keep naming the action («Թաքցնել գաղտնաբառը» while visible, «Ցույց տալ գաղտնաբառը» while
hidden). A Vitest: hidden → `IconEyeOff` and the type `password`; after a press → `IconEye` and the type `text`.
The law: a B-FIELD rule «a secret's show / hide toggle shows the state (G-UX-23)» (D-AS-17); `law.test.ts` green.

**Acceptance (the owner clicks):** the login → the password hidden shows a crossed eye; a press shows the password and an open eye.

## Items
1. The swap and its Vitest.
2. The law's B-FIELD rule.
3. `npm run build` green; shots `data/390-light-{hidden,visible}.png`.
4. **Docs** — none expected.
5. **Report** — with the landing block and the click-through list (no reviewer at `light`).

## Done when
- The eye shows the state; the test and the build green; the report and the ledger written on `as-011`.
