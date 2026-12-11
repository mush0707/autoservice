# AS-001 — report (2026-12-11)

trennity TR-701 (D-PX-974). The car service has its behaviours and motion law, the construction reads it, and the UI
kit carries it so a page gets it by using the kit.

## What was done

1. **ChatGPT, three rounds** (text only; raw answers in zipup-board `trennity/runs/TR-701.work/ans1.txt` … `ans3.txt`):
   round 1 — the behaviours block by block (475 proposals), filters web vs phone, the warehouse's blocks; round 2 — the
   pushback (our breakpoints 600 / 1100, no history entries for overlays, a window never over a window, a slow skeleton
   pulse, one toast per kind, confirms that name the object — all accepted) and the motion (tokens, easings, press,
   hover, focus, numbers, feedback, per HTML element, reduced motion, hard limits); round 3 — where more life is right,
   Back with unsaved data under Inertia (no sentinel history entry; a kept draft instead), the twelve «never» laws.
2. **The law** `program/design/behaviours.md`: § 0 tokens (the only values), § 1 twelve «never» limits, then **459
   rules in 63 blocks** — shared ground, motion, press / hover / focus, numbers / feedback, application, lists (web and
   phone filters, the URL), data blocks, forms and the guard, small controls, layers, states, keyboard, 17 HTML
   elements, the warehouse's eight blocks (places, parts, part form, place picker, stock, low stock, cell generator,
   import), architecture, and the kit map (who carries what; what stays the page's job). Each row: the rule, the
   numbers, web · tablet · phone, why, the limit. English, the visible texts in Armenian.
3. **The construction:** `CLAUDE.md` rule 9 (every front change reads and follows the law; never re-implements a kit
   behaviour); `program/review/README.md` reads the law and has a «Behaviours» checklist per block group (plus the
   classes this review taught); `program/tasks/README.md` — a front ticket names its rule ids.
4. **The kit:** `resources/css/motion.css` (tokens, reduced motion, every transition class, the success light, the
   pulse), `motion.ts` (the same numbers in script, `afterPress`, `holdChosen`, `fade`, `arrive`), `v-press` /
   `v-press.tint` (+ the `kit` plugin), `pressNavigate`, the overlay stack `layers.ts` (Escape to the top layer only, Tab
   trapped in the top window, scroll lock, focus back to the opener or its survivor, a window over a window reported),
   transitions in TModal, TSidePanel, TConfirmDialog, the dropdowns, TToastHost (one per kind, ≤ 3, pause on hover),
   TTabs (no remount), TTree (a bordered chevron, full keyboard, remembered branches), TSkeleton (200 ms delay, three
   pulses), TDataTable (press-then-open, `flash`, `motionKeys`, refresh keeps rows); **`TFilterBar`** + `useListQuery`
   (web inline + chips + «Մաքրել ֆիլտրերը»; phone sheet with a draft and «Կիրառել · N»; the URL through Inertia,
   replace for a search, push for the rest, the page's other parameters kept); the unsaved-changes guard (`useGuard` +
   `TGuardHost`, `dirty` on windows, `useUnsavedGuard` for page forms with `beforeunload` and kept drafts); the shell's
   page entrance and phone menu.
5. **`/ui`:** a «Վարքագծեր» section shows each behaviour live (tokens, press, the filter bar in the URL, rows in / out /
   lit, windows with the guard, the toasts' slots, skeleton → content); every card names its rule ids.

## Tests

- `npm test` — **90** Vitest, green (the law in step with the code: ids, tokens, no literal waits; the list query; the
  guard's logic; toasts; the overlay stack; v-press; TFilterBar web / tablet / phone; TModal with the guard; the
  review's cases; the existing kit, shell and /ui tests).
- `php artisan test` — **24**, green. `npm run build` (vue-tsc + vite) — clean.

## Review

20 findings — 18 fixed in `ab52fe8` (two of them by amending the law to what the kit does), 2 deferred to B-01. See
[review.md](review.md).

## Deviations

- Committed directly on `main` (the build chat's instruction: other chats work in the same checkout); no branch to land.
- No screenshots: the build chat was told to use no browser.
- `--motion-base` 200 ms (the ticket's own example) where ChatGPT proposed 150; overlays enter in 220, leave in 120.
- Changed beside the pre-approved list: `Layouts/AppLayout.vue` (page entrance, phone menu), `resources/js/kit/` (the
  /ui demos), `resources/js/test/helpers.ts` (a TransitionGroup stub that renders its tag), `stores/guard.ts`.
- Touch buttons are now drawn 46 px (was 44 on a phone only), so the press never draws a target under 44 (B-MOTION-18).

## For the owner

Ինչ փոխվեց
- Բոլոր կոճակները, տողերը, սալիկները — սեղմելիս «սեղմվում» են (կոճակը՝ թեթև փոքրանում, տողը՝ ներկվում), էջ բացողը մի պահ մնում է ընտրված, հետո էջը բացվում է (նախկինում՝ առանց արձագանքի)
- Պատուհանները, կողային պատուհանը, ցանկերը, ծանուցումները — հայտնվում և թաքնվում են հանգիստ, արագ անիմացիայով (նախկինում՝ միանգամից)
- Ֆիլտրերը — վեբում՝ տողում, ընտրվածները՝ չիպերով և «Մաքրել ֆիլտրերը», հեռախոսում՝ ամբողջ էկրանով պատուհան «Կիրառել · N»-ով; ֆիլտրերը պահվում են հասցեում (նախկինում՝ միայն բացվող ցանկեր)
- Չպահպանված փոփոխություններով պատուհանը փակելիս կամ էջից դուրս գալիս — հարցնում է «Մնալ» / «Չպահպանել ու փակել» (նախկինում՝ փակվում էր)
- Ծանուցումները — մեկ տեսակից մեկը, առավելագույնը երեքը, մկնիկը վրան պահելիս չեն անհետանում
- Escape-ը փակում է միայն վերևի շերտը, ֆոկուսը վերադառնում է իր տեղը
- Փոխված տողը 2 վայրկյան լուսավորվում է
- Համակարգը «կրճատված շարժում» կարգավորման դեպքում կանգնած է
- UI kit (/ui) — նոր «Վարքագծեր» բաժին՝ ամեն վարքագիծ կենդանի, կանոնի համարով

Click-through list:

```zipup-checks
ticket: AS-001
list: the behaviours law on /ui
where: php artisan serve → http://127.0.0.1:8000/ui (sos.harutyunyan@hotmail.com / password)
- /ui «Վարքագծեր» · Սեղմում | press the buttons and the rows; the tile «Պահեստ → Տեղեր» stays pressed a moment, then a toast
- /ui «Վարքագծեր» · Ֆիլտրեր | choose filters: chips appear, «Մաքրել ֆիլտրերը», the URL changes; Back returns them
- /ui at 390 px | «Ֆիլտրեր» opens a full-screen sheet; «Կիրառել · N» counts; ✕ drops the draft
- /ui «Վարքագծեր» · Պատուհաններ | type in the side panel / window, then ✕ or Escape: the question; «Մնալ» keeps it
- /ui «Վարքագծեր» · Տողեր | add / remove / change: the new row fades in and lights up, the removed fades out
- /ui «Վարքագծեր» · Ծանուցումներ | three «Պահպանված է» → one slot; four kinds → three toasts
- /ui light and dark, 1440 / 768 / 390 | the motion is calm, nothing blinks or bounces
```
