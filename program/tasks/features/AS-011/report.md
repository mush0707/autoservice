# AS-011 — report (2026-12-12)

The login's password eye now shows the **state** (D-AS-18, G-UX-23): a crossed eye while the password is hidden, an open
eye while it is visible. The button's `aria-label` / `title` still name the action («Ցույց տալ գաղտնաբառը» while hidden,
«Թաքցնել գաղտնաբառը» while visible).

The session ran on **Opus 5.5** (the ticket asks sonnet / low; the chat was started on Opus), on branch `as-011` in
`/home/mush/projects/.work/as-011/wt`, from `main` at `28692a3`. The first chat was cut off before its commit (the
machine's Claude process exited); the second checked the uncommitted edits, found them as intended and finished.

| Commit | What |
|---|---|
| `400217d` | the swap, its Vitest, the law's B-FIELD-9, the shots |
| this report's commit | the report and the ledger |

## What was done

1. **The swap.** `resources/js/Pages/Auth/Login.vue`: `IconEye` while `showPw`, `IconEyeOff` otherwise (before: the
   reverse); a comment cites B-FIELD-9 / G-UX-23. The labels are unchanged.
2. **The Vitest.** `resources/js/__tests__/smoke.test.ts` › «the login page» (where the login's tests already live):
   hidden → `.tabler-icon-eye-off`, the input `type="password"`, the label «Ցույց տալ գաղտնաբառը»; after a press →
   `.tabler-icon-eye`, `type="text"`, the label and title «Թաքցնել գաղտնաբառը». Checked to fail on the old swap.
3. **The law.** `program/design/behaviours.md` § 9: **B-FIELD-9** — a secret's show / hide toggle shows the state, its
   label names the action (D-AS-17, *added AS-011*).

## Tests

| Command | Result |
|---|---|
| `npx vitest run resources/js/__tests__/smoke.test.ts resources/js/ui/__tests__/law.test.ts` | 18 passed (the new test fails with the old icons: checked by reverting the swap locally, then restored) |
| `npm run build` | clean (vue-tsc + vite) |

One earlier run in the first chat reported one failure on a cold start that did not reproduce in three later runs; the
log of that run was not kept, so its cause is not known (most likely the kit page's 2 s render on a cold transform).

**Shots** (the worktree's `php artisan serve` on :8011, Chrome headless at 390 × 844, light):
`data/390-light-hidden.png` (the crossed eye over dots) and `data/390-light-visible.png` (the open eye over the text).
The script read the icon's class in each state: `tabler-icon-eye-off` / `tabler-icon-eye`.

## Review

None — depth `light` names no reviewer.

## Deviations

- The Vitest went into the existing `smoke.test.ts` beside the login's two tests (the page has no test file of its own;
  a new file would repeat the Inertia mocks).
- The model: Opus 5.5 instead of sonnet / low.

## For the owner

Ինչ փոխվեց
- Մուտքի էջ › գաղտնաբառի աչքը — թաքնված գաղտնաբառի դեպքում խաչված աչք է, բացելուց հետո՝ բաց աչք (առաջ՝ հակառակը)

Landing. I ran the dry run: `git merge --no-ff --no-commit as-011` in a throwaway worktree of `main` (`28692a3`) came
out **clean**, and that worktree was removed afterwards. The planner lands, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-011
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-011/wt
git -C /home/mush/projects/autoservice branch -d as-011
rm -rf /home/mush/projects/.work/as-011
cd /home/mush/projects/autoservice && npm run build   # no migration, no PHP change
```

The click-through (the acceptance path):

```zipup-checks
ticket: AS-011
list: the password's eye shows the state
where: http://127.0.0.1:8000/login after the landing (signed out)
- the login › the password field, hidden | a crossed eye; hovering it says «Ցույց տալ գաղտնաբառը»
- the login › press the eye | the password is shown as text, the eye is open; hovering says «Թաքցնել գաղտնաբառը»
- the login › press again | dots and the crossed eye again
```
