# AS-004 — report (2026-12-11)

Branch `as-004` from `main` `bb0d0fb`, worktree `/home/mush/projects/.work/as-004/wt`; the chat ran on Claude Opus 5.5
(opus / medium, as the ticket asks). Commits: `11bbc50` (the code, the tests, the docs), `ceb3f4b` (the shots),
`d906d97` (the review's fixes), and this report's commit (report, review, ledger, BACKLOG B-006). Two earlier chats were cut
off before any commit; this one took the worktree as they left it (all ten files edited, nothing committed) and finished it.

## What was done

1. **The sidebar** — `KIT` removed from `resources/js/Layouts/nav.ts` (its docblock says why there is no kit item);
   `AppLayout.vue` loses the bottom `<ul>` with the «UI kit» item and its `IconComponents` import. Five sections stay;
   on `/ui` no item is lit.
2. **Home** — the button «Բացել UI kit-ը» is gone; the card keeps its text (`mb-0`, nothing follows it now).
3. **A section's empty page** (Պատվերներ · Տեխսպասարկում · Հաճախորդներ) — the button is gone; the empty state reads
   «Այս բաժինը դեռ պատրաստ չէ» / «Այստեղ կլինեն «{name}» բաժնի էջերը։» (EN «The pages of «{name}» will be here.»).
   The prop's type is the three sections `Section.vue` really serves.
4. **Texts** — `nav.kit` and `page.openKit` removed from `hy.ts` / `en.ts` (nothing else used them); `page.soonText`
   rewritten; `kit.*` kept.
5. **Docs** — `README.md`'s run line (the kit at `/ui` by its address only), `program/README.md`'s pages row «UI kit»
   (no link on the pages, D-AS-2), the last line of `behaviours.md` § 17 (no page links to `/ui`). No law rule named the
   kit's link, so no amendment.

Untouched, as the ticket says: the route `/ui`, the permission `ui.view`, `Pages/UiKit.vue`, `resources/js/kit/`.

## Tests

| Command | Result |
|---|---|
| `flock … npm test` (Vitest) | 12 files, 119 tests passed (118 before the review's fixes) |
| `flock … php artisan test` | 121 tests, 1225 assertions passed (no PHP file changed after it) |
| `flock … npm run build` | clean, run again after the review's fixes |

New in `resources/js/__tests__/smoke.test.ts`: the sidebar is the five sections and has no `a[href="/ui"]` for a person
who holds `ui.view`; on `/ui` no item is `.active` or `aria-current`; the section page in HY and EN has the exact texts,
no button, no «UI kit», no visit; Home in HY and EN keeps its text, has no button, no «UI kit», no visit. `/ui` → `UiKit`
for `ui.view`, its 403 and its guest redirect stay covered by `PagesTest` / `LoginTest`, unchanged.

**Shots** (`data/`, files only, from the worktree's server on the seeded dev database): Home, Orders at 1440 / 768 / 390,
light and dark; the open menu at 768 and 390; `/ui` typed by hand at 1440 light. Measured in the same run on every one:
five sidebar items, no link to `/ui`, no button and no «UI kit» on the page, no horizontal scroll; `/ui` opens the kit.

## Review

Reviewer subagent (opus), [review.md](review.md): 4 findings — 4 fixed in `d906d97` (one of them split: its
`PageController` half deferred as BACKLOG B-006, a comment outside the pre-approved list), 0 rejected, 0 kept, 0 owner.
Two lines added to the review's § Check.

## Deviations

- `program/review/README.md` (two § Check lines) and `program/backlog/BACKLOG.md` (B-006) are outside the Pre-approved
  list; the protocol asks for both after a review.
- The ticket's § Project names B-STATE-4, -5 for the empty state; those are the skeleton's rules. The rules that speak of
  an empty state's action are B-STATE-1, -2; they cover a list's first run, not this placeholder, and `Section.vue`'s
  comment says so (D-AS-2). `task.md` is frozen and was not edited.
- For the shots the dev database `autoservice_dev` (empty after the container's restart) was migrated and seeded
  (`php artisan migrate --seed`), as README's run lines do.

## For the owner

Ինչ փոխվեց
- Ձախ ընտրացանկ — հինգ բաժին է, ներքևում «UI kit» կետ այլևս չկա (առաջ՝ վեցերորդ կետ «UI kit»)
- Գլխավոր — քարտում միայն տեքստն է, «Բացել UI kit-ը» կոճակ չկա (առաջ՝ կոճակ կար)
- Պատվերներ · Տեխսպասարկում · Հաճախորդներ — «Այս բաժինը դեռ պատրաստ չէ» և «Այստեղ կլինեն «…» բաժնի էջերը։», առանց կոճակի (առաջ՝ «Հիմա պատրաստ է միայն UI kit-ը» և «Բացել UI kit-ը» կոճակ)
- UI kit-ի էջը — բացվում է միայն հասցեն ձեռքով գրելով՝ /ui (առաջ՝ ընտրացանկից և կոճակներից)

Before the landing the worktree's server is up on http://127.0.0.1:8004 (sos.harutyunyan@hotmail.com / `password`);
after it, `php artisan serve` on http://127.0.0.1:8000.

Click-through:

```zipup-checks
ticket: AS-004
list: The UI kit taken out of the pages
where: http://127.0.0.1:8004 (before landing) · http://127.0.0.1:8000 (after)
- Ձախ ընտրացանկ, 1440 | հինգ կետ՝ Գլխավոր, Պահեստ, Պատվերներ, Տեխսպասարկում, Հաճախորդներ; «UI kit» չկա
- Ձախ ընտրացանկ, հեռախոս (390) | ☰ կոճակով բացված ցանկում նույն հինգ կետը, «UI kit» չկա
- Գլխավոր | քարտում միայն տեքստը, կոճակ չկա
- Պատվերներ | «Այս բաժինը դեռ պատրաստ չէ», «Այստեղ կլինեն «Պատվերներ» բաժնի էջերը։», կոճակ չկա
- /ui ձեռքով գրված | UI kit-ի էջը բացվում է, ընտրացանկում ոչ մի կետ ընտրված չէ
```

Landing (dry run done: `git merge --no-ff --no-commit as-004` on `main` `ec5200e` in a throwaway worktree — clean,
the worktree removed after):

```zipup-owner
id: AS-004-land
kind: land
cwd: /home/mush/projects/autoservice
run: git merge --no-ff as-004 && git worktree remove /home/mush/projects/.work/as-004/wt && git branch -d as-004 && rm -rf /home/mush/projects/.work/as-004 && npm run build
does: lands AS-004 on main (the kit's links out of the pages), removes its worktree, branch and working folder, rebuilds the front
expect: a merge commit on main; the sidebar with five items after a reload
reversible: yes, before anything is built on it (git revert -m 1 <merge>)
```

The planner stops the worktree's server first: `pkill -f "artisan serve --port=8004"`.
