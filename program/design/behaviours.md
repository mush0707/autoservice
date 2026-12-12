# Behaviours and motion — the law of every block

The car service's interaction law (D-PX-974, AS-001 / trennity TR-701): what opens after what, what closes and when,
where the focus goes, what is kept, how a filter looks on the web and on a phone, and how every element appears, hides
and answers a press. Worked out in three rounds with ChatGPT (the raw answers: `trennity/runs/TR-701.work/ans1.txt`,
`ans2.txt`, `ans3.txt` in zipup-board) and cut to our rules (`trennity/design/rules.md`: G-UX-01…22, PX-18, -20, -22…-25).
Where a ChatGPT proposal contradicted our rules, ours won; the pushback and its answers are in `ans2.txt` § 0.

**Who reads it.** Every front change (`CLAUDE.md` rule 9): a ticket names the rule ids it touches, the reviewer fails a
diff that breaks one (`program/review/README.md` § Behaviours). **The kit carries it** (`resources/js/ui/`, § 17): a page
that uses the kit gets the behaviour; a page never re-implements one the kit gives (B-ARCH-1). A rule changes only by an
amendment to this file in the ticket that needs it, named in its report (B-ARCH-6).

**How to read a row.** `Id` — cited in tickets, code comments and reviews, never renumbered. `Rule` — what happens.
`Numbers` — the values (only tokens of § 0). `Web · tablet · phone` — the difference (`=` when the same at every width;
desktop ≥ 1100 px, tablet 600–1099 px, phone < 600 px — B-BASE-1). `Why` — one line. `Limit` — what must never happen.
Visible texts are written in Armenian, as the person sees them.

## 0. Tokens — the only values a page may use

Defined once in `resources/css/motion.css` (CSS variables) and `resources/js/ui/motion.ts` (the same numbers for script);
the test `resources/js/ui/__tests__/law.test.ts` keeps this table, the CSS and the script in step. Under
`prefers-reduced-motion: reduce` every duration, distance and the press / modal scales collapse (B-MOTION-12).

| Token | Value | Reduced | Used for |
|---|---|---|---|
| `--motion-instant` | 0ms | 0ms | a state that must not move: a number, a focus ring, a disabled state |
| `--motion-press` | 80ms | 0ms | the press-in of `v-press` |
| `--motion-fast` | 120ms | 0ms | every exit; a dropdown / menu / tooltip entry; hover; the press release; a chip; a field's border |
| `--motion-base` | 200ms | 0ms | local entries: tabs' content, a row, a toast, the segmented pill, a chevron, a branch, the page's content |
| `--motion-slow` | 220ms | 0ms | an overlay's entry: modal, side panel, the phone filter sheet |
| `--motion-settle` | 300ms | 0ms | the fade-out of a success highlight; **the ceiling** of any one transition |
| `--motion-spin` | 800ms | static | a pending spinner's turn (repeating) |
| `--motion-pulse` | 1600ms | static | one skeleton pulse (three at most, then still) |
| `--delay-navigation` | 150ms | 0ms | the chosen state shown before a page opens (G-UX-13) |
| `--delay-tooltip` | 500ms | 500ms | a tooltip waits this long on hover / focus |
| `--delay-loading` | 200ms | 200ms | a skeleton or a spinner appears only after this wait |
| `--hold-highlight` | 2000ms | 2000ms | a just-changed row stays lit, then fades over `--motion-settle` |
| toast holds | success 4000ms · info 5000ms · warning / danger 8000ms | same | how long a toast stays (paused on hover / focus) |
| script waits (`motion.ts`) | search 300ms · autocomplete 200ms · sheet count 250ms · toast resume ≥ 1000ms · «Պատճենված է» 1500ms | same | the debounces and holds that live in script (`SEARCH_DEBOUNCE`, `AUTOCOMPLETE_DEBOUNCE`, `COUNT_DEBOUNCE`, `TOAST_RESUME_MIN`, `COPIED_HOLD`) |
| `--ease-standard` | cubic-bezier(0.2, 0, 0.2, 1) | — | a state change, a move in place |
| `--ease-enter` | cubic-bezier(0.16, 1, 0.3, 1) | — | a surface arriving (decelerates) |
| `--ease-exit` | cubic-bezier(0.4, 0, 1, 1) | — | a surface leaving (accelerates) |
| `--ease-linear` | linear | — | a spinner, a determinate progress bar |
| `--distance-xs` | 4px | 0px | a dropdown, a tooltip, tabs' content, a branch, the page's content, an inline error |
| `--distance-sm` | 8px | 0px | a toast leaving, a selection bar |
| `--distance-md` | 16px | 0px | a toast arriving |
| `--distance-lg` | 24px | 0px | a side panel, the phone sheet |
| `--scale-press` | 0.97 | 1 | a pressed button, icon button, tile, chip |
| `--scale-modal` | 0.98 | 1 | a modal's entry and exit |
| tints | hover 4% · press 8% (body colour); row hover 5% · row press 14% · selected 10% (primary); success 14% | same | theme-relative mixes, never a fixed black overlay (B-HOVER-2) |

**Spacing and the gutter** *(added AS-012, § 18)*. Defined once in `resources/css/app.css` (`:root`); the same test keeps
this table and the CSS in step and fails on a padding, margin, gap or inset off the scale in `app.css` or in any `.vue`
file's `style` (B-LAYOUT-9). Tabler's spacing utilities stand on the same scale: `1` = 4, `2` = 8, `3` = 16, `4` = 24,
`5` = 32 px (`-6` and up never).

| Token | Value | Used for |
|---|---|---|
| `--space-1` | 4px | an icon beside its text, a badge's air, a popover's distance from its trigger |
| `--space-2` | 8px | the gap of touch controls (B-BASE-3), a toolbar's gap, a tight row's padding |
| `--space-3` | 12px | a row's own padding (its tint's growth past the edge line, B-LAYOUT-2), a field group's gap |
| `--space-4` | 16px | a popover's inset (B-LAYOUT-4), a sheet's and a window's inset, the gap between cards |
| `--space-5` | 20px | a large empty area's inset |
| `--space-6` | 24px | a block's distance from the page's edge where it floats (a toast) |
| `--space-7` | 32px | a section's distance |
| `--space-8` | 40px | an indent under an avatar or a section icon |
| `--page-gutter` | 16px phone and tablet (< 1100 px) · 24px desktop (≥ 1100 px) | the one edge line of every width (B-LAYOUT-1) |

## 1. Never — the limits a page author is most likely to break

| Id | Never |
|---|---|
| B-NEVER-1 | Never a touch target under 44 × 44 px (also while pressed or animating); never zoom switched off, never a phone field's text under 16 px (G-UX-01, G-UX-09). |
| B-NEVER-2 | Never pressability that shows only on hover: every button has a border, a fill or a tint at rest; every ✕ and ⓘ has a border (G-UX-03, -16, -18). |
| B-NEVER-3 | Never two main actions in one choice; never a destructive action without a confirm that names its object (PX-24, G-UX-17). |
| B-NEVER-4 | Never a preview between a row and its page: the chosen state for 150 ms, then the page (PX-10, G-UX-13). |
| B-NEVER-5 | Never a search / filter bar over a list that is empty with nothing filtered; never hidden while a filter or a search is on (G-UX-14). |
| B-NEVER-6 | Never a window over a window: only a confirm may stand above one; a small window is centred above every bar at every width (G-UX-19). |
| B-NEVER-7 | Never unsaved data lost without the guard's question; never `history.pushState` from a page; never a list that loses its filters, page or scroll on return. |
| B-NEVER-8 | Never stock below zero, never an unconfirmed stock change shown as done, never the same change sent twice. |
| B-NEVER-9 | Never a breakpoint, a device colour, a duration, an easing or a behaviour of a page's own: only § 0's tokens and the kit. |
| B-NEVER-10 | Never an action delayed for an animation (the 150 ms before a navigation is the one deliberate wait), never input blocked by one, never reduced motion ignored. |
| B-NEVER-11 | Never a transition over 300 ms, more than eight animated elements in view, more than one large surface moving; never a list's layout or an operational number animated. |
| B-NEVER-12 | Never decorative colour, blinking, a ripple, a bounce, a staggered list, a shake or a motion that loops (a spinner and three skeleton pulses excepted). |

## 2. Shared ground — B-BASE

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-BASE-1 | The widths are PX-23's, and only they. | desktop ≥ 1100 · tablet 600–1099 · phone < 600 px | at the low end of a range controls wrap, never shrink | one set of numbers for the whole project | no page invents a breakpoint |
| B-BASE-2 | Touch targets: the hit area itself, not the drawn icon; a control drawn smaller gets an invisible extension (`.tb-hit`). | 44 × 44 min — drawn 46 on touch (or a 46 px `.tb-hit`), so a press keeps 44; frequent warehouse controls 48; a quantity stepper 56 | the extension applies on any coarse pointer, at any width | gloves, standing between racks | never under 44 on touch |
| B-BASE-3 | Independent touch controls keep a gap. | 8 px; 12 px between a stepper's buttons and its field | = | a glove presses two things | never under 8 px |
| B-BASE-4 | Everything pressable is pressable-looking at rest (G-UX-03). | border, fill or tint | a ghost / text-only button never on a phone | the person never guesses | hover is never the only cue |
| B-BASE-5 | A choice that opens a page shows its chosen state first, then the page opens (G-UX-13). | `--delay-navigation` 150 ms; 0 under reduced motion | = | the person sees what was pressed | no other action waits |
| B-BASE-6 | One main action per choice, filled in the strongest contrast; the others bordered; a destructive one outlined in danger (PX-24, G-UX-17). | — | = | the next step is obvious | never two filled buttons side by side |
| B-BASE-7 | Armenian labels are long: a control grows with its label; widths are never fitted to English. | +40 % room | a phone's main button takes its own full-width row when its label does not fit | HY is the default language | no fixed width cut to an English label |
| B-BASE-8 | Zoom and text selection stay on. | — | = | reading small codes | `user-scalable=no` never |
| B-BASE-9 | Escape closes only the uppermost layer; one press never closes two. | — | = | layers close in the order they opened | a dropdown inside a modal closes alone |
| B-BASE-10 | Closing a layer returns the focus to its opener; when the opener is gone (a deleted row), to the nearest survivor, else the page's heading. | — | = | the keyboard never lands on `body` | focus is never lost |
| B-BASE-11 | A route change closes every transient layer (a dropdown, a menu, the phone menu). | — | = | nothing floats over the wrong page | a dirty form asks the guard first (B-GUARD-3) |
| B-BASE-12 | Every change sent to the server has a pending state, server-side validation and protection against a second send. | the button pending at once | = | a double press is common with gloves | never two requests for one press |
| B-BASE-13 | Overlays add no history entry and never change the URL; Back means navigation. | — | = | Inertia owns the history | no page calls `history.pushState` |
| B-BASE-14 | The kit owns closing, focus, navigation feedback and touch sizes; a page declares states, never its own versions. | — | = | one behaviour everywhere | a page that re-implements one fails the review |

## 3. Motion — B-MOTION

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-MOTION-1 | A single non-repeating transition on a working screen stays under the ceiling. | ≤ `--motion-settle` 300 ms | = | a tool used all day | never longer |
| B-MOTION-2 | Only § 0's tokens: durations, delays, holds, easings, distances, scales. A delay or a hold is never a transition's duration. | § 0 | = | one rhythm | a literal ms in a component is a review failure |
| B-MOTION-3 | Four easings: standard, enter, exit, linear. No spring, bounce, elastic or overshoot. | § 0 | = | a control stops where expected | no `cubic-bezier` of a page's own |
| B-MOTION-4 | Surfaces arrive from a short distance, never across the screen. | 4 / 8 / 16 / 24 px | the phone sheet and a side panel 24 px | a 600 px slide distracts | never more than 24 px |
| B-MOTION-5 | An overlay enters in `--motion-slow` with `--ease-enter` and leaves in `--motion-fast` with `--ease-exit`; a popover enters and leaves in `--motion-fast`. | 220 / 120 ms | = | arrival is read, departure is not | an exit never longer than its entry |
| B-MOTION-6 | The parts of one overlay (its backdrop, its panel) move together, never one after another. | total = the longest part | = | a window opens in one step | no sequence |
| B-MOTION-7 | No animation delays a save, a stock change, a selection, a validation or a request. | 0 ms wait | = | the work goes first | only B-BASE-5's 150 ms |
| B-MOTION-8 | No animation locks input; the locks that exist are functional (a window's trap, a pending save). | — | = | the person can act while things move | never `pointer-events: none` on a page for a transition |
| B-MOTION-9 | At most eight independently animated elements in view; nested ones count; one animated group beats many children. | ≤ 8 | = | calm | over budget → the secondary effects are dropped |
| B-MOTION-10 | At most one large surface (a modal, a panel, the sheet) moves at a time; its backdrop does not count. | 1 | = | the eye follows one thing | never two windows animating |
| B-MOTION-11 | No stagger in lists, trees, tables or forms. | — | = | the data must look stable | never a cascade |
| B-MOTION-12 | Reduced motion: every duration, distance and scale collapses; fades, slides, the press scale, the pulse and the spinner's turn are gone; colours, the press tint, focus, selection and validation stay; script timings read it too (the navigation wait becomes 0). | tokens → 0 | = | the person asked for stillness | never a tiny non-zero duration as a fake zero |
| B-MOTION-13 | Nothing loops except a pending spinner (stops with its operation) and the skeleton pulse (three cycles, then still). | spin 800 ms · pulse 1600 ms × 3 | = | stillness when the person stops | no infinite animation |
| B-MOTION-14 | No blinking, flashing, bouncing, shaking, ripples, confetti, parallax, particles, hover lift or zoom. | — | = | PX-09, PX-13: a calm room | never |
| B-MOTION-15 | Never animate height, max-height, width, margin, padding, grid tracks or top / left; the segmented pill's and a progress bar's width are the only width animations. | — | = | layout animation janks a tablet | a list's layout never moves |
| B-MOTION-16 | Position moves by `transform`, appearance by `opacity`; nothing else animates but colours. | — | = | 60 fps on the storekeeper's tablet | no animated blur, filter or large shadow |
| B-MOTION-17 | A transition names its properties. | — | = | `all` animates what nobody meant | never `transition: all` |
| B-MOTION-18 | A press never moves a control away from the pointer and never takes its hit area under 44 px: on touch a pressable is drawn ≥ 46 px (or carries a 46 px `.tb-hit`), so the 0.97 press keeps ≥ 44. | scale on the surface, not the wrapper | = | a glove misses a moving target | never under 44 px while pressed |
| B-MOTION-19 | Focus moves, focus rings and `aria-` states never wait for an animation's end. | 0 ms | = | the keyboard is never late | no `transitionend`-gated focus |
| B-MOTION-20 | A quick second change interrupts and retargets the running animation; animations never queue. | — | = | twenty stepper presses, one state | no queued motion |
| B-MOTION-21 | Correctness never depends on `transitionend`: a zero-duration or interrupted transition completes too. | — | = | reduced motion and fast hands | no state set only in an animation callback |
| B-MOTION-22 | No artificial minimum loading time: a fast operation may finish without a skeleton or a spinner ever showing. | `--delay-loading` 200 ms | = | no flash | never a spinner held to be seen |
| B-MOTION-23 | Back, a scroll restore, a resize or a partial reload never replays an entrance. | — | = | entrances mark a first arrival | never on a re-render |
| B-MOTION-24 | `will-change` only on what is moving now, never on every row or button. | — | = | memory of a tablet | no permanent layer promotion |
| B-MOTION-25 | A parent and its children never compound movements: when the page's content slides, its header and tabs only fade. | — | = | one movement per arrival | no slide inside a slide |
| B-MOTION-26 | Motion never carries information that no static state, text or icon carries too. | — | = | reduced motion loses nothing | never meaning by motion alone |

## 4. Press, hover, focus — B-PRESS, B-HOVER, B-FOCUS

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-PRESS-1 | A button, an icon button, a navigable tile or card, a chip's ✕ presses to a scale (`v-press`), with its own tint (main: the fill darkens / lightens; secondary: neutral; danger: danger). | `--scale-press` 0.97 | = | a discrete control answers physically | the surface scales, never the hit wrapper |
| B-PRESS-2 | A table row, a tree row, a dropdown / autocomplete option, a tab, a nav item, a segmented option presses with a tint only (`v-press.tint`). | row press 14 % primary | = | a scaled row makes its text swim | rows never scale |
| B-PRESS-3 | The press comes in `--motion-press` and leaves in `--motion-fast`; a very short press stays visible at least `--motion-press`. | 80 / 120 ms | = | a quick tap is still seen | the action is never delayed by it |
| B-PRESS-4 | A press that opens a page keeps its chosen state 150 ms, then the visit runs (`afterPress`, `pressNavigate`). | `--delay-navigation` | = | G-UX-13 | 0 under reduced motion |
| B-PRESS-5 | Enter / Space show the same press as a pointer; a held key repeats nothing. | — | = | the keyboard is a first-class hand | one activation per press |
| B-PRESS-6 | A disabled or busy control is not pressed and has no hover. | — | = | nothing answers that cannot act | never a press on `disabled` / `aria-busy` |
| B-PRESS-7 | A local action (save, a stock change, a checkbox, opening a dropdown) runs at once; its feedback runs beside it. | 0 ms | = | the work goes first | only navigation waits |
| B-PRESS-8 | Pointer-down starts the feedback, the click acts; a pointer that leaves or is cancelled clears the press. | — | = | a drag away is a change of mind | never an action on pointer-down |
| B-PRESS-9 | No ripple, radial wave, expanding circle, click particle or cursor-following effect. | — | = | B-MOTION-14 | never |
| B-PRESS-10 | A modified click (Ctrl / ⌘ / Shift / Alt, a middle button) and the context menu are the browser's: never delayed, never intercepted. | — | = | a new tab must work | `pressNavigate` lets them through |
| B-HOVER-1 | Hover exists only with a fine pointer that hovers (a desktop mouse). | `(hover: hover) and (pointer: fine)` | web only | a touch has no hover; a stuck hover lies | never the only cue |
| B-HOVER-2 | Hover changes colour only: a theme-relative tint, a border, a text colour. | `--motion-fast`; hover 4 %, row hover 5 % | web only | stillness | never a size, a position, a scale, an elevation or a weight |
| B-HOVER-3 | A card never floats on hover (no lift, no bigger shadow, no zoom). | — | = | a working surface stays put | never `translateY` on hover |
| B-HOVER-4 | A tooltip waits on hover or focus and leaves at once; it never stays over a window that opened. | `--delay-tooltip` 500 ms; in `--motion-fast` + 4 px | web only; a touch never depends on a tooltip | the name of an icon, not an instruction | a touch control has a visible label or a labelled menu |
| B-FOCUS-1 | The keyboard focus is a ring at once (`:focus-visible`), apart from hover and selection. | 2 px, offset 2 px, primary colour, 0 ms | = | the keyboard sees where it is | never removed without a replacement |
| B-FOCUS-2 | A field also changes its border while it holds the focus. | `--motion-fast` | = | where the typing goes | — |
| B-FOCUS-3 | The ring keeps 3 : 1 against its surroundings in both themes; it is never clipped by an overflow, scaled away by a press or hidden under a sticky bar. | ≥ 3 : 1 | = | WCAG 2.4.7 | never clipped |
| B-FOCUS-4 | A disabled control uses the muted tokens; a whole section is never greyed by opacity. | instant | = | the reason stays readable | — |
| B-FOCUS-5 | Disabled ≠ pending: a pending button shows its activity, a disabled one its unavailability. | — | = | the person knows whether to wait | — |
| B-FOCUS-6 | State priority: disabled → pending → pressed → selected → hover → rest; the focus ring is its own layer over all of them. | — | = | one look per state | — |

## 5. Numbers and feedback — B-NUMBER, B-FEEDBACK

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-NUMBER-1 | An operational number (a stock, a count, a price, a total, a page count) changes to its new value at once. | `--motion-instant` | = | an intermediate number is a lie about stock | no count-up, flip, roll or slide |
| B-NUMBER-2 | Every quantity, price, count and code uses tabular figures; a cell keeps its width when the digits change. | `.tb-num` | = | columns stay aligned | — |
| B-NUMBER-3 | A number typed in a field gets no success colour; success is for a confirmed change only. | — | = | the server decides | — |
| B-NUMBER-4 | A number changed by a background refresh (not the person's own action) changes without a highlight. | — | = | a highlight means «you did this» | never a highlight for someone else's change |
| B-NUMBER-5 | A badge's number never pulses, bounces or grows. | — | = | B-MOTION-14 | — |
| B-FEEDBACK-1 | A row (or a value) the person just changed and the server confirmed lights up in the success tint (`flash`). | `--tint-success` 14 % | = | where the change landed | text never turns green |
| B-FEEDBACK-2 | The light holds, then fades; a second change of the same row restarts it. | `--hold-highlight` 2000 ms + `--motion-settle` 300 ms | = | seen, then gone | never blinking |
| B-FEEDBACK-3 | A move lights both places at once (from and to), never one after the other. | — | = | one change, one moment | no sequence |
| B-FEEDBACK-4 | More than eight rows changed at once: no row lights; a toast sums it up. | > 8 rows | = | B-MOTION-9 | — |
| B-FEEDBACK-5 | A field's error: the border turns danger and the message fades in under it in space already kept. | `--motion-fast` | = | the field says what to fix (G-UX-05) | no shake, no flash, no moving field |
| B-FEEDBACK-6 | On a failed submit the first invalid field takes the focus and scrolls into view without an animated scroll. | — | = | the next step is shown | the entered values stay |
| B-FEEDBACK-7 | A save that closes its window or leaves its page does so at once after the server's answer; no success check is held for show. | 0 ms | = | the work goes first | — |
| B-FEEDBACK-8 | A save that leaves the form open shows «Պահպանված է» with a still check in the button for 2 s or until the next edit. | `--hold-highlight` | = | the person sees it took | the button keeps its width |
| B-FEEDBACK-9 | A failed save gives the button back at once, keeps every value and says why on the field or above the form. | — | = | nothing typed is lost | never the whole form red |
| B-FEEDBACK-10 | An uncertain stock change (the answer did not come) shows a «checking» state, never a guessed success or failure. | — | = | stock is money | never an optimistic quantity |

## 6. The application — B-PAGE, B-HEADER, B-NAV, B-TABS

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-PAGE-1 | Every meaningful screen has a route (a part, a cell, an edit page). | — | = | a link can be shared and reopened | no screen reachable only by clicks |
| B-PAGE-2 | A new page starts at the top; Back restores the list's scroll. | — | = | the person returns where they were | no animated scroll restore |
| B-PAGE-3 | On a new page the focus goes to its main region; back on a list, to the row the person came from where it still exists. | — | = | the keyboard keeps its place | — |
| B-PAGE-4 | The search, the filters, the sort, the page and a content tab live in the URL; a window's state does not. | `useListQuery` | = | Back, reload, a shared link | one state, one URL |
| B-PAGE-5 | A list's state belongs to its history entry, never to a global store shared by lists. | — | = | two lists never fight | — |
| B-PAGE-6 | The content takes the width it is given; one column on a phone; its edges stand on the page gutter (B-LAYOUT-1). *(amended AS-012)* | `--page-gutter` 24 / 16 / 16 px | desktop wide · tablet narrower · phone one column | PX-07: no empty space | no horizontal page scroll at 390 px |
| B-PAGE-7 | A new page's content region (its header with it, as one group) fades in and rises 4 px; the sidebar, the top bar and the background stay still. | `--motion-base`, `--ease-enter`, 4 px | = | arrival without movement of the frame | the shell never moves |
| B-PAGE-8 | The same page reloaded in part (a filter, a list page, a save) and a move through the history (Back / Forward) never replay the entrance. | — | = | B-MOTION-23 | keyed by the page component only |
| B-HEADER-1 | The header: the breadcrumb or back, the title, an optional line, the main action. | — | = | the same place on every page | — |
| B-HEADER-2 | At most one main and two secondary actions in view; the rest in a bordered «⋯» menu. The orders' list is the one exception (the approved design D-AS-14): on a desktop «Մատակարարներ», «Մնացած», «Մուտքագրել ինվոյս» and the main «Նոր պատվեր»; a tablet folds «Մատակարարներ» into «⋯», a phone «Մուտքագրել ինվոյս» too. *(amended AS-009)* | 1 + 2 (orders: 1 + 3 on a desktop) | as said | calm | the main action is never hidden in a menu |
| B-HEADER-3 | The title and the actions share a row on a desktop; they wrap on a tablet; on a phone the main action takes its own full-width row when its label does not fit. | — | as said | B-BASE-7 | the title is never truncated to keep one line |
| B-HEADER-4 | The header scrolls away with the page; only a task's own controls may stick. | — | = | room for the data | — |
| B-NAV-1 | The sidebar on a desktop; on a tablet and a phone (< 992 px, Tabler's) it folds under the top bar's menu button. | Tabler's vertical layout | as said | one navigation, the theme's | no hover-only navigation |
| B-NAV-2 | A nav item opens its page after its 150 ms pressed state; a modified click opens a new tab. | B-PRESS-4, -10 | = | G-UX-13 | no preview |
| B-NAV-3 | The current section is drawn filled (G-UX-27) and marked `aria-current`, derived from the route: the primary's background, its text and icon in `--tblr-primary-fg`, weight 600, the kit's radius; hover and press on it keep the fill, the other items' hover stays the light row tint. The same in the sidebar and the phone / tablet menu. *(amended AS-018)* | contrast ≥ 4.5:1, light and dark | = | where am I; never a faint tint that reads as disabled (D-AS-33) | never kept in a store; never confused with a hover |
| B-NAV-4 | The phone menu closes on a choice, Escape, a route change. | — | tablet · phone | nothing floats over the new page | — |
| B-NAV-5 | Every window and sheet stands above the navigation and its bars. | z-order § B-LAYER | = | G-UX-19 | never under a bar |
| B-NAV-6 | Resizing between widths is immediate: no animated sidebar or content width. | 0 ms | = | B-MOTION-15 | never |
| B-NAV-7 | **An item's count** *(added AS-023, D-AS-37 Q4)*: «Պահեստ» carries the requests waiting for «Ելք» (the shared `exitRequests`, B-EXIT-2) in a filled orange badge at the item's end, its words for a screen reader («Չպատասխանված հարցումներ՝ 3»); on the filled current item the badge takes the item's own colours; at 0 nothing. One who holds `warehouse.exit` but not `warehouse.view` sees the item too, and it opens «Ելք». | — | = | the storekeeper sees work waiting from any page | never a count that pulses (B-NUMBER-5); never a count to one who cannot answer |
| B-TABS-1 | Tabs switch content sections; a segmented control switches a choice inside one context. The warehouse's three sections are drawn as a segmented track (the approved design, D-PX-975) and behave as tabs: each its own URL (B-TABS-3), the pill moves at once, the page opens after the pressed state. *(amended AS-003)* | — | = | two different jobs | never chips that look like buttons (PX-22) |
| B-TABS-2 | ← → move between tabs, Home / End to the ends; the chosen tab is the only one in the Tab order. | — | = | the ARIA tabs pattern | — |
| B-TABS-3 | A content tab that is a section of the page lives in the URL (a history entry); a local segmented choice does not unless it is a committed filter. | — | = | Back returns to the tab | — |
| B-TABS-4 | Switching a tab never drops unsaved changes silently (the guard asks). | B-GUARD-3 | = | — | never |
| B-TABS-5 | At most five tabs on a desktop, three on a phone; more scroll sideways inside their track with a visible cue. | 5 / 3 | as said | Armenian labels | the track scrolls, the page never |
| B-TABS-6 | The new tab's content fades in and rises 4 px; the old one leaves at once; the tab bar itself does not move. | `--motion-base`, 4 px | = | content changes, the frame stays | never a slide between tabs |
| B-TABS-7 | The segmented control's chosen pill slides to its new place and width; the labels never move or change weight. | `--motion-base`, `--ease-standard` | = | PX-22 | the track's own width never animates |
| B-TABS-8 | A segmented control holds two to five choices; a row too wide for a phone scrolls inside its track. | 2–5 | phone scrolls | PX-22 | — |

## 7. Lists — B-TOOLBAR, B-SEARCH, B-FILTER, B-TABLE, B-ROW, B-ROWACT, B-PAG, B-BULK

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-TOOLBAR-1 | The bar's order: the search, the filters, the sort, then the list's secondary actions at the end. | — | = | the same reading order everywhere | — |
| B-TOOLBAR-2 | Controls wrap to a second or third line rather than shrink. | — | tablet wraps · phone: search full width, then the «Ֆիլտրեր» button | targets keep 44 px | never a shrunk control |
| B-TOOLBAR-3 | The bar exists once the list has a row, and stays while a filter or a search is on, also with zero results (G-UX-14). | — | = | the person can clear what hides the rows | never over a first-run empty list |
| B-TOOLBAR-4 | The bar stays during a load; results that arrive never move or remove the focused control. | — | = | typing is never interrupted | — |
| B-TOOLBAR-5 | The bar appears with its list; wrapping and reflow are instant. | — | = | B-MOTION-15 | — |
| B-SEARCH-1 | The parts search reaches the names (HY / EN), every code (spaces and dashes ignored), the brand, the fitting models, the section and the kind. | — | = | the person types what is on the box | — |
| B-SEARCH-2 | The placeholder names what is searched: «Փնտրել պահեստամաս» / «Որոնել…». | — | = | G-UX-07 | a placeholder is never the field's only label |
| B-SEARCH-3 | Width: 280–360 px inline; full width on a phone; its text 16 px on a phone. | 280–360 px | desktop / tablet inline · phone full width | G-UX-09 | — |
| B-SEARCH-4 | The search runs 300 ms after the last key; Enter runs it at once; nothing is sent while an IME composes. | 300 ms | = | one request per thought | never a request per key |
| B-SEARCH-5 | A non-empty search shows a bordered ✕; it clears and runs at once and keeps the focus in the field. | `--motion-fast` fade | = | G-UX-16 | the ✕ is never bare |
| B-SEARCH-6 | A new search goes back to page 1 and keeps the filters and the sort. | — | = | the first results first | — |
| B-SEARCH-7 | An exact code match ranks above a partial one, a partial code above a name. | — | = | the code is the strongest signal | — |
| B-SEARCH-8 | A table's search shows its results in the table, not in a dropdown of suggestions. | — | = | one place for results | — |
| B-SEARCH-9 | Escape closes a layer first; it never wipes the search text. | — | = | B-BASE-9 | — |
| B-SEARCH-10 | A late answer to an older search never overwrites a newer one (`latestOnly`). | — | = | the screen shows what was asked last | never |
| B-FILTER-1 | On a desktop at most three filters stand inline beside the search; the rest sit under «Այլ ֆիլտրեր». | 3 | desktop | the bar stays one calm line | never more than three inline |
| B-FILTER-2 | The parts list's inline filters: the car model, the section, the place; under «Այլ ֆիլտրեր»: the kind, the brand, the stock state, the archive. | — | = | the most used first | — |
| B-FILTER-3 | On a tablet at most two filters inline (the model, the section); the place moves under «Այլ ֆիլտրեր». | 2 | tablet | Armenian labels at 48 px | — |
| B-FILTER-4 | A filter chip reads its chosen value in place of its name («Արխիվացված», «Deepal S07», «A-03 +2»), with the «on» look; the name stays in the tooltip and `aria-label` (PX-20). | — | = | the bar says what is applied | — |
| B-FILTER-5 | «+2» is plain text inside the chip, never a count badge. | — | = | PX-20 | no badge beside a filter |
| B-FILTER-6 | Under the bar one removable chip per chosen value («Բաժին: Արգելակներ ✕»), values from «Այլ ֆիլտրեր» too; a default value makes no chip. | — | web: under the bar · phone: above the list | what is applied is always in view | — |
| B-FILTER-7 | A chip's ✕ is bordered with a 44 px hit area on touch; removing a chip never opens its dropdown; the focus moves to the next chip's ✕, else «Մաքրել ֆիլտրերը», else the search. | 24 px drawn, 44 px hit | = | G-UX-01, -16 | focus never lost |
| B-FILTER-8 | Chips wrap; more than six show six and a bordered «Ցույց տալ ևս N». | 6 | = | the list stays in view | — |
| B-FILTER-9 | «Մաքրել ֆիլտրերը» stands at the end of the chips only while a filter is off its default; it resets the filters, keeps the search and the sort. | — | = | one press back to everything | never shown with nothing to clear |
| B-FILTER-10 | The archive filter defaults to the active records; its options «Ակտիվ», «Արխիվացված», «Բոլորը»; the default makes no chip and no URL parameter. | — | = | archived parts hide by default (C2) | — |
| B-FILTER-11 | A single-choice dropdown commits and closes on a pick; a multiple one commits each toggle and stays open. | — | web | fewer presses | — |
| B-FILTER-12 | A filter dropdown closes on Escape, an outside press, its chip pressed again, a route change; what was committed stays. | — | web | B-BASE-9 | — |
| B-FILTER-13 | On open the focus goes to the chosen option (or the first); ↑ ↓ move; on close it returns to the chip. | — | web | the keyboard path | — |
| B-FILTER-14 | Dependent filters (section → kind): changing the section drops only the kinds that no longer belong, in the same commit. | — | = | no impossible filter | never two requests |
| B-FILTER-15 | «Այլ ֆիլտրեր» is a panel of the remaining filters, each a titled group of options. | 320–400 px wide, ≤ 60 dvh, scrolls inside | web | one more press, not one per filter | no dropdown inside a dropdown |
| B-FILTER-16 | Several values of one filter mean OR; different filters mean AND. | — | = | the expected logic | — |
| B-FILTER-17 | On a phone the «Ֆիլտրեր» button opens a full-height sheet above every bar; the button has the «on» look while a filter is on. | 100 dvh | phone | one hand, one place for every filter | never a cramped inline bar on a phone |
| B-FILTER-18 | The sheet's head (title, bordered ✕) and foot («Մաքրել ֆիլտրերը», «Կիրառել · N») stay; only its body scrolls; its options are full-width rows. | rows 48 px, text 16 px | phone | gloves | — |
| B-FILTER-19 | The sheet edits a draft copy: the list, the chips and the URL do not change until «Կիրառել». | — | phone | the person composes, then applies | never a request per tap |
| B-FILTER-20 | The draft's result count is asked 250 ms after the last change; a late answer is dropped (B-SEARCH-10). | 250 ms | phone | the button tells what «Կիրառել» will show | — |
| B-FILTER-21 | The main button reads «Կիրառել · 86» and changes with the draft; while counting it reads «Կիրառել» with a small spinner. | — | phone | PX-24's main CTA | — |
| B-FILTER-22 | «Կիրառել» always works: a count that fails or is slow never blocks it; zero is a valid result («Կիրառել · 0»). | — | phone | filtering is never held hostage | never disabled for a count |
| B-FILTER-23 | «Մաքրել ֆիլտրերը» inside the sheet resets the draft only. | — | phone | — | the list changes only on «Կիրառել» |
| B-FILTER-24 | ✕, Escape and Back drop the draft without a question; reopening starts from what is applied. | — | phone | filters are cheap to redo | never a guard over a filter draft |
| B-FILTER-25 | «Կիրառել» commits the draft in one visit, closes the sheet, returns the focus to «Ֆիլտրեր» and the list to its top. | one push | phone | one step | — |
| B-FILTER-26 | The sheet does not close on an outside press or a swipe. | — | phone | a stray touch never loses a draft | — |
| B-FILTER-27 | The sheet rises 24 px with a fade; it leaves 24 px down. | in `--motion-slow` / out `--motion-fast`, 24 px | phone | B-MOTION-4 | — |
| B-FILTER-28 | The URL, the visible list and the chips always describe the same committed query; a draft never leaks into them. | — | = | one truth | never mixed |
| B-FILTER-29 | A search replaces the history entry; a filter, a chip's removal, «Մաքրել», «Կիրառել», a sort, a page each push one. | replace / push | = | Back walks the person's steps, not their keystrokes | — |
| B-FILTER-30 | The URL is canonical: `q`, the filters in their order (`key` or `key[]`), `sort`, `page`; defaults, empty values and page 1 are left out; several values in their options' order. | `/warehouse/parts?q=…&section=4&places[]=31&sort=name&page=2` | = | one state, one URL | — |
| B-FILTER-31 | A same-page query keeps the page's state and scroll (`preserveState`, `preserveScroll`), reloads only the list's props (`only`), then scrolls to the list where the law says. | — | = | the page never jumps | — |
| B-FILTER-32 | Back / Forward rebuild the controls from the URL; remembered defaults never overwrite it. | — | = | the URL is the truth | — |
| B-FILTER-33 | A filter's chip text changes at once on commit; a chip fades in and out; its neighbours wrap at once. | `--motion-fast` | = | B-MOTION-15 | no rolling text, no animated width |
| B-FILTER-34 | A filter change never animates the list: the rows are kept while loading and replaced at once. | — | = | B-ROW-6 | no cascade |
| B-FILTER-35 | An option that is a state is drawn as its badge in the dropdown and in the phone sheet (`tone` — an order's status); its chip reads the word. *(added AS-009)* | — | = | the list's badge and the filter's are the same thing | the colour never alone (B-BADGE-2) |
| B-TABLE-1 | A real `<table>` on a desktop and a tablet: headings, `aria-sort`, keyboard sorting. | — | desktop · tablet | screen readers and the keyboard | — |
| B-TABLE-2 | Rows and headings have a minimum height. | row 48 / 64 px; heading 40 / 48 px | desktop / tablet; phone: record rows | PX-09's 48 px row; gloves | — |
| B-TABLE-3 | Text left; quantities and prices right with tabular figures; status and actions in their own aligned columns. | — | = | scanning | — |
| B-TABLE-4 | The default sort is stable, the id the last tie-breaker. | — | = | rows never swap on refresh | — |
| B-TABLE-5 | A sortable heading shows its sort affordance at rest; the active direction is explicit (↑ / ↓). | — | = | G-UX-03 | — |
| B-TABLE-6 | A long list keeps its heading in view while it scrolls. | sticky | desktop · tablet where the height allows | the columns stay named | — |
| B-TABLE-7 | On a phone a table becomes record rows: the most important first (name, code, quantity with unit, place, one action). | — | phone | eight columns never fit 390 px | never a squeezed table |
| B-TABLE-8 | A column hidden on a smaller width stays reachable on the record's page. | — | tablet · phone | nothing lost | — |
| B-TABLE-9 | A refresh keeps the rows while loading; a skeleton only on a first load. | — | = | B-STATE-6 | never the whole table replaced by a skeleton for a query |
| B-TABLE-10 | A row's main action is never behind a horizontal scroll. | — | = | gloves | — |
| B-TABLE-11 | The table's content fades in once after its skeleton; an ordinary refresh does not animate. | `--motion-base` | = | arrival only | — |
| B-TABLE-12 | **A table in a window sizes its columns by their content** *(added AS-019, G-UX-28)*: no fixed percentages; a name (a part, a supplier, a description) wraps past one measure (`tb-cell-text`) rather than widening the window for one long line; a number, a code, an order's number and every heading stay on one line (`tb-num`, `text-nowrap`); a quantity stepper's column takes the stepper's own width (`w-1`) and never less — the stepper stays one row (B-STOCK-26). | a name 10–22 rem | desktop · tablet; phone: record rows (B-TABLE-7) | the whole row seen without a scroll | never a cut heading («Նոր պատվեր…») |
| B-ROW-1 | A navigable row looks pressable at rest (a hover tint on a desktop, a chevron or a link look), and is a row the keyboard reaches (Tab, Enter / Space). | — | = | G-UX-03 | — |
| B-ROW-2 | A press on its content tints it and opens its page after 150 ms (G-UX-13). | B-PRESS-4 | = | PX-10 | no preview |
| B-ROW-3 | When the destination is a page, prefer a real link so a new tab and the context menu work. | — | = | B-PRESS-10 | — |
| B-ROW-4 | A checkbox, the «⋯» and any other control inside a row stop the row's press (G-UX-08). | — | = | one press, one action | never both |
| B-ROW-5 | Selecting text in a row does not open it. | — | web | codes are copied | — |
| B-ROW-6 | Returning from a record restores the list's filters, page, scroll and the row's focus. | — | = | the person continues | — |
| B-ROW-7 | A row the person created fades in, then lights up (B-FEEDBACK-1); the page names it (`motionKeys`, `flash`). | `--motion-base` | = | where it landed | — |
| B-ROW-8 | A row the person removed fades out (the page names it in `motionKeys`); the others close the gap at once. | `--motion-fast` | = | the removal is seen | no animated reflow |
| B-ROW-9 | Rows appearing or disappearing through a search, a filter, a sort, a page change or any server answer are replaced at once. | 0 ms | = | the result, not a show | never an animated re-order |
| B-ROWACT-1 | One frequent action stands inline; two or more secondary ones go into a bordered «⋯» menu. | — | = | the stock change is one press away | — |
| B-ROWACT-2 | In the warehouse the frequent row action is the stock change; edit, archive, history are secondary. | — | = | the storekeeper's job | — |
| B-ROWACT-3 | At most two visible action controls per row; a phone row has one «⋯». | 2 / 1 | desktop · tablet 2 · phone 1 | calm rows | — |
| B-ROWACT-4 | The «⋯» opens an anchored menu at least 200 px wide; touch items 48 px high. | 200 px, 48 px | = | gloves | — |
| B-ROWACT-5 | On a phone, when the menu does not fit under its button, it opens as a small centred choice window (G-UX-19), never a bottom sheet. | — | phone | G-UX-19 | never a bottom sheet |
| B-ROWACT-6 | On open the focus goes to the first enabled item; ↑ ↓ move; Enter picks; Escape closes. | — | = | the keyboard path | — |
| B-ROWACT-7 | A pick closes the menu before its window opens. | — | = | B-MODAL-12 | never a menu behind a window |
| B-ROWACT-8 | The menu closes on an outside press, Escape, a route change or a pick. | — | = | — | — |
| B-ROWACT-9 | No action exists only on hover or a long press (G-UX-21's drag to reorder is not an action: it keeps its keyboard way). | — | = | touch | never |
| B-ROWACT-10 | The menu drops 4 px with a fade; it leaves the same way. | `--motion-fast`, 4 px | = | B-MOTION-5 | — |
| B-PAG-1 | Pages, not infinite scroll, for the warehouse's working lists. | desktop 50 (25 / 50 / 100) · tablet 25 · phone 20 per page | as said | an exact place in a long list | no infinite scroll in the parts table |
| B-PAG-2 | A desktop shows «1–20՝ 57-ից», the pages (first, last, current ± 1) and the arrows; a phone «Նախորդ · 3 / 12 · Հաջորդ». | — | desktop · phone | — | — |
| B-PAG-3 | A page change goes into the URL, brings the list's top into view and the focus to the list. | — | = | B-PAGE-4 | — |
| B-PAG-4 | When a change removes the last row of a page, the nearest page with rows opens. | — | = | never an empty page 5 | — |
| B-PAG-5 | One page → no pagination. | — | = | calm | — |
| B-PAG-6 | «Բեռնել ևս» only under a list with rows and more of the same list (G-UX-20); its new rows fade in as one group. | `--motion-fast` | = | G-UX-20 | never under an empty state |
| B-BULK-1 | Selection by visible checkboxes, the first column; a phone enters selection by a bordered «Ընտրել». | — | desktop · tablet column · phone button | no hidden gestures | no long-press selection |
| B-BULK-2 | The header checkbox selects the current page only; partial is drawn as indeterminate. | — | = | no silent thousands | — |
| B-BULK-3 | The first selection brings a bar: the count, the allowed actions, a bordered ✕. | — | desktop above the table · tablet / phone a bottom bar | the actions follow the selection | — |
| B-BULK-4 | The bar rises with a fade and leaves the same way; its space is kept so the last row stays reachable; its count changes at once. | `--motion-base` in / `--motion-fast` out; 8 px (16 px touch) | = | B-MOTION-15 | no animated page height |
| B-BULK-5 | The selection survives a refresh of the same query and clears on a search, a filter, a sort, a page or a route change; it is never in the URL. | — | = | a selection means these rows | — |
| B-BULK-6 | A bulk confirm names the action and the count; a partial failure keeps the failed rows selected with their reason. | — | = | B-CONFIRM-2 | — |
| B-BULK-7 | At most 100 rows per bulk action; more goes through the import / a batch. | 100 | = | a mistake stays small | «Ընտրել բոլորը» never selects other pages silently |

## 8. Data blocks — B-TREE, B-CARD, B-BADGE

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-TREE-1 | Opening a branch and choosing a node are two different controls. | — | = | a press never does both | — |
| B-TREE-2 | A node with children has its own bordered chevron button that opens / closes it; the label chooses (or opens the node's page). | chevron 28 px (36 px touch, 44 px hit) | = | G-UX-03, -08 | the chevron never chooses |
| B-TREE-3 | Indentation per level. | 22 px | = | the depth reads at a glance | — |
| B-TREE-4 | Node height. | 40 px desktop · 48 px tablet / phone | as said | gloves | — |
| B-TREE-5 | Keyboard: ↑ ↓ through the visible nodes, → opens (or enters), ← closes (or goes to the parent), Home / End, Enter chooses. | — | = | the ARIA tree pattern | — |
| B-TREE-6 | Closing a branch that holds the focus moves the focus to its parent. | — | = | focus never lost | — |
| B-TREE-7 | Open branches are remembered across returns; the chosen node comes from the route or the picker. | `storageKey` | = | B-PLACES-5 | — |
| B-TREE-8 | A branch that loads shows a local loading line; the rest of the tree stays usable. | after `--delay-loading` | = | — | never the whole tree blocked |
| B-TREE-9 | Opening a node never chooses it or opens its page. | — | = | B-TREE-1 | never |
| B-TREE-10 | The chevron turns 90° (closed → right, open → down) around its centre. | `--motion-base`, `--ease-standard` | = | the link between the control and the branch | — |
| B-TREE-11 | A small branch (≤ 8 children) fades in 4 px into its final space; a larger one appears at once. | `--motion-base`; ≤ 8 | = | B-MOTION-9 | — |
| B-TREE-12 | A branch's height is never animated; its space is kept at once. | — | = | B-MOTION-15 | never `max-height` |
| B-TREE-13 | A node's label presses with a tint. | B-PRESS-2 | = | — | rows never scale |
| B-CARD-1 | An informational card is not pressable and does not look it. | — | = | G-UX-03 inverse | never a card that looks clickable and is not |
| B-CARD-2 | A navigable card has a border or tint and a navigation sign; it opens its page after its press (B-PRESS-4) and scales like a tile. | `--scale-press` | = | PX-10 | no preview |
| B-CARD-3 | A card's padding. | 20 px desktop · 16 px tablet / phone | as said | density vs. gloves | — |
| B-CARD-4 | A card's second actions are bordered buttons apart from its press area (G-UX-08). | — | = | one press, one meaning | — |
| B-CARD-5 | Cards are flat: shadows only for what floats (PX-09); one surface, no box in a box (PX-18). | — | = | calm | no hover lift |
| B-BADGE-1 | A badge tells a state, never an action. | — | = | — | a badge is never secretly pressable |
| B-BADGE-2 | Colours by meaning: grey archived / info, amber low stock, red none / error, green only for a meaningful success. | — | = | PX-09 | never colour alone: a word goes with it |
| B-BADGE-3 | Badge text size. | 12 px desktop · 13 px touch | as said | legibility | — |
| B-BADGE-4 | A quantity, a tree count or a filter's value is plain text, not a badge. | — | = | badges keep their meaning | — |
| B-BADGE-5 | A badge appears and leaves with a fade; its colour changes in `--motion-fast`; it never pulses. | `--motion-fast` | = | B-MOTION-14 | — |

## 9. Forms — B-FORM, B-FIELD, B-AUTO, B-SELECT, B-MULTI, B-GUARD

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-FORM-1 | A long form (a part) is a page or a side panel; a short transaction (a stock change, a rename) is a centred window. | — | = | the form gets the room it needs | — |
| B-FORM-2 | Width and columns: related short fields side by side, long fields and multi-selects alone on their row. | ≤ 960 px; 2 columns desktop, 2 on a tablet when each field gets ≥ 280 px, 1 on a phone | as said | scanning | — |
| B-FORM-3 | On open the first field takes the focus on a desktop; on a touch device the window itself does, so no keyboard jumps up. | — | desktop field · touch window | the keyboard covers half a tablet | — |
| B-FORM-4 | Required fields are marked; a field is checked when the person leaves it after typing, the whole form on submit. | — | = | G-UX-07 | no error before the person typed |
| B-FORM-5 | A refused submit keeps every value, shows each error on its field and focuses the first. | — | = | G-UX-05 | nothing typed is lost |
| B-FORM-6 | While saving, the main button is pending («Պահպանվում է…» / a spinner) and a second submit is impossible (`form.processing`). | — | = | B-BASE-12 | never two submits |
| B-FORM-7 | A save goes back to where the form was opened from and refreshes what it changed; opened directly, it goes to the saved record. | — | = | the person continues | — |
| B-FORM-8 | Dirty is measured against the first values, normalised (spaces folded, empty = none); a field brought back is clean again (`dirtyKeys`). | — | = | no false alarms | — |
| B-FORM-9 | A long form's actions stick to the bottom when they would scroll away; on a phone above the safe area. | — | = | the save is always reachable | — |
| B-FORM-10 | A conditional section fades in as one group; the layout changes once. | `--motion-base` in / `--motion-fast` out | = | — | no field-by-field entrance |
| B-FORM-11 | A form never animates its fields on entry; it arrives with its page or window. | — | = | B-MOTION-11 | — |
| B-FIELD-1 | A label above every field; a placeholder is an example, never the label. The one exception is a segmented field's input (B-SEGFIELD-1): its placeholder names it as the owner asked, and the label above the control names the value too. *(amended AS-014)* | — | = | the label stays while typing | no floating labels |
| B-FIELD-2 | Field heights; a phone's field text. | 40 px desktop · 48 px touch; ≥ 16 px text on a phone | as said | G-UX-09 | — |
| B-FIELD-3 | An error stands under its field in words of the thing to fix (G-UX-05), `aria-invalid` only while it is there. | 4 px under | = | — | an error with no field is a bug |
| B-FIELD-4 | Required, optional, disabled and read-only look different; a read-only value can be selected. | — | = | codes are copied | — |
| B-FIELD-5 | A code is a text field (leading zeros, dashes, letters kept); a quantity uses `inputmode="decimal"` with its unit as a fixed suffix — `inputmode="numeric"` for a unit counted whole (B-STOCK-25). *(amended AS-010)* | — | = | the phone shows the right keyboard | never `type=number` for a code |
| B-FIELD-6 | Enter submits only when it is unambiguous — never while an autocomplete's list is open. | — | = | — | — |
| B-FIELD-7 | A field's border and background change in `--motion-fast`; the focus ring is instant; resizing a textarea is instant. | `--motion-fast` | = | B-FOCUS-2 | — |
| B-FIELD-8 | A field that takes digits only (`v-digits`): a key, a paste or a drop that would put anything else in it (a point, a comma, a sign, a letter) is refused before it lands — where the browser lets the input be cancelled (an IME's composition cannot be: the character lands and the value's own check says it as an error); deleting and moving the caret are free. A refused character is said under the field («Քանակը պետք է ամբողջ թիվ լինի (հատ)», and to a screen reader by a live region always present) until the field is left. *(added AS-010)* | — | = | a wrong character never lands, and the person sees why it did not | never a silent refusal: «1.5» typed fast becomes «15» only with the reason in view |
| B-FIELD-9 | A secret's show / hide toggle (a password's eye) shows the **state**, not the action: an open eye while the text is visible, a crossed-out eye while it is hidden; its `aria-label` and `title` name the action («Ցույց տալ գաղտնաբառը» while hidden, «Թաքցնել գաղտնաբառը» while visible). *(added AS-011, D-AS-18)* | — | = | G-UX-23 — the person reads the field's state at a glance | never a crossed eye over a visible password |
| B-SEGFIELD-1 | **A choice that needs a value opens its input in place** (G-UX-25, `TSegmentedField`): in a segmented choice whose chosen option has a value (the part's unit and its minimum), the chosen option is that value's input, inside the option; its accessible name is the value's label with the option («Նվազագույն քանակ, հատ»), and so is its placeholder where it fits the input — where it does not (a long option on a phone), the placeholder is the value's label alone (`placeholderFor`). The option's name stays beside the typed value as its suffix. The control's label above names the value as well («Միավոր և նվազագույն քանակ»), so a typed number is never without its name (B-FIELD-1). The other options stay labels. *(added AS-014, D-AS-26)* | the option's border and background `--motion-fast`; the move itself instant | = | «թող input-ը բացվի radiobox-ի մեջ՝ ակտիվ ժամանակ» | never a separate field under the choice for the chosen option's value |
| B-SEGFIELD-2 | Its keyboard is one radio group: arrows (and Home / End) move the choice, skipping a disabled option, the focus staying on the radio; Tab goes from the chosen radio into its input, which has its name (the input is drawn before its suffix, so this one step goes right to left inside the option). A press on an option chooses it and puts the caret in its input. *(added AS-014)* | — | = | the radio pattern, and the value is one Tab away | arrows inside the input move the caret, never the choice |
| B-SEGFIELD-3 | The track wraps; an option's label is shown whole at every width, never cut or shortened (B-BASE-7); nor is the input's placeholder (B-SEGFIELD-1). The chosen option takes the rest of its row and wraps to a row of its own when less than 16 rem is left. *(added AS-014)* | the chosen option ≥ 16 rem; options 44 px on touch | = | Armenian labels are long; 390 px | never a cut label, never a track that scrolls sideways |
| B-SEGFIELD-4 | Choosing another option moves the input there and keeps the typed value; the value's check follows the new option (a unit counted whole takes digits only — B-FIELD-8, B-STOCK-25), so a value that no longer fits is said at once. *(added AS-014)* | — | = | nothing typed is lost to a change of mind | never a value wiped by a choice |
| B-SEGFIELD-5 | The value's error and hint stand under the whole control in the words of the thing to fix (B-FIELD-3, G-UX-05); the chosen option's border turns the danger colour and its input is `aria-invalid` only while the error is there. *(added AS-014)* | 4 px under | = | one control, one message line | never an error inside the option, never one with no control |
| B-SEGFIELD-6 | A locked choice (B-PARTFORM-7) keeps the input in its option and the value editable; the other options are disabled, their (i) still opens; why they are off stays said under the control, apart from an error (B-PARTFORM-7). *(added AS-014)* | — | = | the minimum changes while the unit cannot | — |
| B-AUTO-1 | An autocomplete for a library (place descriptions, makes, suppliers), not for a short fixed list. | — | = | — | — |
| B-AUTO-2 | It opens on the field's focus; an empty field offers the most used first — the part search (the entry's part, the order's «Ավելացնել պահեստամաս») offers instead the 10 latest parts, the ones last touched (the later of the part's creation and its last stock change), under a small heading «Վերջինները» (`emptyHeading`) so they are not read as a search's result. «Ոչինչ չի գտնվել» only after a typed query found nothing; an empty field with nothing to offer draws no list; the create row (B-AUTO-11) never for an empty field. *(amended AS-015, D-AS-27)* | up to 8; the part search 10 | = | B3: the library's most used; D-AS-27: «եթե դատարկ է՝ վերջին 10 ամենաթարմը ցուցադրիր» | never «Ոչինչ չի գտնվել» under an empty field |
| B-AUTO-3 | It asks the server 200 ms after the last key; exact matches first, use count breaks ties. | 200 ms | = | — | B-SEARCH-10 holds |
| B-AUTO-4 | The list shows a limited number, the rest scrolls inside. | 8 desktop / 6 touch; ≤ 320 px high (288 touch, shorter above a keyboard) | as said | — | — |
| B-AUTO-5 | Option height. | 40 px desktop · 48 px touch | as said | gloves | — |
| B-AUTO-6 | The focus stays in the field; ↑ ↓ move the cursor; Enter picks; Escape closes without wiping the text. | — | = | the combobox pattern | — |
| B-AUTO-7 | It closes on a pick, an outside press, Tab, Escape or a route change. | — | = | — | — |
| B-AUTO-8 | A free-text autocomplete keeps the typed text when closed; a restricted one needs a picked item. | — | = | B3 | — |
| B-AUTO-9 | A new library entry is made only by its explicit «+ Ավելացնել նոր «…»» row or by the parent's successful save. | — | = | no stray entries | the first suggestion is never committed on blur |
| B-AUTO-10 | The list drops 4 px with a fade on first opening; new results replace its content without replaying the entrance. | `--motion-fast`, 4 px | = | B-MOTION-23 | — |
| B-AUTO-11 | A library whose new entry needs more than its text (a part: the name and its kind) names its create row by the thing («+ Նոր պահեստամաս «…»», `createLabel`); the row turns the field into the entry's few fields in place — the typed text in the first — with a bordered way back to the search; the entry is made only by the parent's save (B-AUTO-9). *(added AS-006)* | — | = | E1, Q1 (a): the rest later in the library's form | never a window over the window for it (B-MODAL-10) |
| B-AUTO-12 | A found item that cannot be picked (a part without its code — D-AS-10) stays in the list greyed, with its reason as a badge («Կոդ չկա»); the cursor reaches it, a press or Enter never picks it. When there is a way to fix it the row names it («Տալ կոդ →») and a press runs it (`action`); the cursor starts on the first item that can be picked. *(added AS-007)* | — | = | the person sees why the part is not offered | never a hidden match, never a disabled item committed |
| B-AUTO-13 | A page may draw a found row its own way (the `item` slot — the order's part search: the code or «Կոդ չկա», «հին կոդ … → …», the models as chips, the reason on the right); the kit keeps the greying, the cursor and the never-picking of B-AUTO-12. *(added AS-009)* | — | = | the design's richer row | never a row behaviour of the page's own |
| B-SELECT-1 | A select for one value of a known list: the value and a chevron. | — | = | — | — |
| B-SELECT-2 | Up to seven options: a plain list (Tabler's `form-select`); eight or more: a searchable one (an autocomplete). | 7 | = | — | — |
| B-SELECT-3 | A pick commits and closes; Escape, an outside press or Back keep the previous value. | — | = | — | — |
| B-SELECT-4 | An optional value has an explicit empty choice or a bordered ✕. | — | = | — | — |
| B-SELECT-5 | A value that became unavailable is shown as such, never silently replaced. | — | = | data honesty | — |
| B-MULTI-1 | Chosen values are removable chips under the field, each ✕ its own control (G-UX-01). | — | = | — | — |
| B-MULTI-2 | A searchable list with checkboxes; a search narrows the options, never drops chosen ones. | — | = | — | filtering never clears a choice |
| B-MULTI-3 | Each toggle commits at once and the list stays open; Escape / an outside press close it, the choices stay. | — | = | — | — |
| B-MULTI-4 | After a chip's removal the focus goes to the next chip or the field. | — | = | — | — |
| B-MULTI-5 | Chips fade in and out; the control's height is never animated. | `--motion-fast` | = | B-MOTION-15 | — |
| B-GUARD-1 | One question for unsaved changes in the whole app (`useGuard` + `TGuardHost`): «Չպահպանված փոփոխություններ» — «Մնալ» (bordered, focused) / «Չպահպանել ու փակել» (or «… ու դուրս գալ»), danger-outlined. | small centred window | = | one behaviour everywhere | no page draws its own |
| B-GUARD-2 | A window or a side panel with `dirty` asks it on ✕, Escape and its «Չեղարկել»; an outside press does nothing while dirty. | — | = | B-DRAWER-5 | a save closes it without a question |
| B-GUARD-3 | A page's form (`useUnsavedGuard`) holds a link / visit that leaves the page while dirty, asks, and on «դուրս գալ» runs the same visit once more, unguarded. | — | = | nothing typed is lost to a stray press | its own submit, a partial reload and a same-page filter never ask |
| B-GUARD-4 | «Մնալ» closes the question and gives the focus back to where it was. | — | = | — | — |
| B-GUARD-5 | A reload, a tab close or a typed address asks the browser's own question while dirty (`beforeunload`). | — | = | — | — |
| B-GUARD-6 | A native Back is not stopped (no history entries of our own, B-BASE-13); with a `draftKey` the dirty values wait in this tab's sessionStorage and the page may offer them back once (`takeDraft`). | — | = | Back stays honest | never a guard entry pushed into the history |
| B-GUARD-7 | A save, an explicit discard or a return to the first values clears the dirty state and the kept draft (`release`). | — | = | — | — |
| B-GUARD-8 | A draft offered back (a stock change) is checked against the server's current numbers before it is sent; it is never sent by itself. | — | = | stock may have moved | never an automatic replay |
| B-GUARD-9 | The phone filter sheet's draft is not guarded (B-FILTER-24). | — | phone | filters are cheap | — |

## 10. Small controls — B-BUTTON, B-ICON, B-LINK

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-BUTTON-1 | Three looks: main (filled, strongest contrast, PX-24), secondary (bordered), danger (outlined in danger) — `TButton`'s `variant`. | — | = | G-UX-17 | no borderless text button |
| B-BUTTON-2 | Height. | 36 px desktop · 44 px phone (48 px for the warehouse's frequent actions on a tablet) | as said | G-UX-01 | never under 44 on touch |
| B-BUTTON-3 | Padding and the icon's gap. | ≥ 12 px sides (16 touch); 8 px icon gap | = | — | — |
| B-BUTTON-4 | Every state is drawn: rest, hover (desktop), pressed, focus, disabled, pending. | — | = | B-FOCUS-6 | — |
| B-BUTTON-5 | A button that navigates waits 150 ms for its press (B-PRESS-4); any other acts at once (B-PRESS-7). | — | = | — | — |
| B-BUTTON-6 | Pending keeps the button's width and place; a second press does nothing. | — | = | B-BASE-12 | — |
| B-BUTTON-7 | On touch a button acts on release (a click), never on pointer-down. | — | touch | a drag away cancels | — |
| B-ICON-1 | An icon-only button: a 18–20 px icon in a 36 px bordered square on a desktop, a 44 px target on touch (a small one keeps a 44 px invisible hit area). | 18–20 / 20–24 px icon | as said | G-UX-01, -16, -18 | the drawn size is never the hit size |
| B-ICON-2 | ✕, ⓘ, remove and «⋯» are always bordered. | — | = | G-UX-16, -18 | never bare |
| B-ICON-3 | Every icon-only control has an Armenian name (`aria-label` + `title`). | — | = | screen readers, tooltips | — |
| B-ICON-4 | ⓘ opens a small centred window when the explanation matters (G-UX-19); a description of a sentence or two is B-ICON-6's popover. *(amended AS-014)* | — | = | a touch has no hover | — |
| B-ICON-5 | An icon shown small is a plain shape (G-UX-15). | ≤ 24 px | = | — | — |
| B-ICON-6 | **An (i) for an option whose meaning is not obvious** (G-UX-25, `TInfo`): a bordered icon button beside the option, named by what it explains («Ի՞նչ է «հավաքածու»-ն»); a press, Enter or Space opens a short description under it, a second press, Escape, an outside press or the focus leaving close it and the focus comes back to the (i) (B-BASE-9, -10). It opens under the button, moved only as far as the edge of the box it scrolls in (a side panel's body, else the screen) less the gutter asks (`infoShift`), never cut on a phone; a screen reader hears the description as it opens (a live region always present). *(added AS-014, D-AS-26)* | `--motion-fast`, 4 px (`tb-pop`); ≤ 18 rem wide, never past the gutter; 44 px target on touch (`tb-hit`) | = | a touch has no hover; «հավաքածույի համար i-ինֆո button՝ դրա նկարագրությամբ» | never a bare ⓘ (B-NEVER-2), never a description only on hover |
| B-LINK-1 | A link navigates; a button acts or opens a layer. | — | = | semantics | a stock change or a deletion is never a link |
| B-LINK-2 | An inline link is underlined; a standalone navigating link has a border or a tint. | — | = | G-UX-03 | — |
| B-LINK-3 | A standalone link on a phone has a 44 px target; an inline link gets room around it. | 44 px | phone | — | — |
| B-LINK-4 | An internal page opens in the same tab; an external one says so. | — | = | — | — |
| B-LINK-5 | Ctrl / ⌘ / middle click and the context menu are kept (B-PRESS-10). | — | web | — | — |
| B-LINK-6 | An inline link changes its colour in `--motion-fast`; a tile-like link presses like a tile, a row-like one tints. | — | = | — | no transform on inline text |

## 11. Layers — B-LAYER, B-MODAL, B-DRAWER, B-CONFIRM, B-TOAST

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-LAYER-1 | The order from the page up: the page, a window (a modal, a side panel or the sheet — one at a time), a confirm, the toasts; a popover sits inside the layer it opened in; a window's layer is fixed over the viewport so it never drops under a bar while it moves. | z: page < 1050 a window's layer < 1070 a confirm's layer < 1090 toasts | = | G-UX-19 | — |
| B-LAYER-2 | Every layer is registered on the one overlay stack (`layers.ts`): Escape goes to the uppermost only, Tab stays in the uppermost window, the page's scroll is locked while a window is open. | — | = | B-BASE-9 | never a layer outside the stack |
| B-LAYER-3 | A popover (a dropdown, a menu, an autocomplete list) closes on an outside press only when it is the uppermost layer; its focus goes back to its trigger only when it was inside it. | — | = | a press elsewhere is not stolen | — |
| B-MODAL-1 | A small window (info, confirm, a short choice or form) opens in the centre at every width, above every bar (G-UX-19). | — | = | — | never a bottom sheet on a phone |
| B-MODAL-2 | Widths. **xl — a window with a table** (G-UX-28, D-AS-34): as wide as its table needs (`width: fit-content`), never narrower than lg, never wider than the screen less the page gutter on each side (B-LAYOUT-1); only the table sets it — the head, the foot and the blocks beside the table take the width they are given (`contain: inline-size`), and while the body shows no table (a form, a file step) the window is lg; the width follows the body at once, as its height does (B-MODAL-11). Used by a window whose table scrolled sideways at 1440 (the general «Մնացած», «Մուտքագրել ինվոյս», «Մատակարարներ»); a window whose table fits keeps its size. *(amended AS-019: xl; sm / md / lg written as Tabler draws them)* | sm 380 px (info / confirm) · md 540 px (short form) · lg 720 px · xl lg … 100% − 2 × `--page-gutter`; phone: the viewport − 32 px | xl: desktop and tablet as said; below 576 px every size is the phone's width — its table becomes record rows (B-TABLE-7) or scrolls inside | Tabler's sizes; G-UX-28: never a wide screen with an empty margin around a window whose table scrolls | never a horizontal scroll in a window on a screen that has room for its table |
| B-MODAL-3 | Height: the body scrolls inside, the head and the foot stay. | ≤ 85 dvh (90 dvh phone) | = | — | — |
| B-MODAL-4 | The head: the title and a bordered ✕; the foot: the actions. | — | = | G-UX-16 | — |
| B-MODAL-5 | The backdrop covers the whole app with its bars; the page under it does not scroll. | — | = | — | — |
| B-MODAL-6 | Open: the `[autofocus]` element takes the focus (a confirm's safe answer; a short form's first field on a desktop), else the window; Tab stays inside; close: the focus goes back (B-BASE-10). | — | touch: the window, not a field (B-FORM-3) | — | — |
| B-MODAL-7 | An info or a short choice closes on an outside press; a form and a confirm do not (`closeOnOutside`). | — | = | a stray touch never loses work | — |
| B-MODAL-8 | ✕, Escape and «Չեղարկել» go through the guard when the window is dirty (B-GUARD-2). | — | = | — | — |
| B-MODAL-9 | A save closes the window, returns the focus and updates the page without a full reload. | — | = | — | — |
| B-MODAL-10 | A window never opens another window: the only layer above it is a confirm (destructive or the guard); a picker inside a window replaces the window's body. | 1 window + 1 confirm | = | one thing at a time | never a modal over a modal |
| B-MODAL-11 | When its body is replaced the shell stays; its title, actions and focus change together; the new body fades in; the height changes at once. | `--motion-base` | = | B-MOTION-15 | — |
| B-MODAL-12 | Enter: the window and its backdrop fade in together, the window grows from 0.98. Leave: the reverse, quicker. | in `--motion-slow` · out `--motion-fast` · `--scale-modal` | = | B-MOTION-5, -6 | — |
| B-MODAL-13 | The trap, the scroll lock and the stack are on at once on open and released at once on close; the leaving window (≤ `--motion-fast`) still covers the page with its backdrop. | — | = | B-MOTION-19 | — |
| B-MODAL-14 | A confirm over a window does not move, blur or scale the window under it; only its own backdrop and itself appear. | — | = | B-MOTION-10 | — |
| B-MODAL-15 | **The ✕ at the right end of the head** *(added AS-013, D-AS-22)*: every window's head — a modal, a confirm, a side panel, the phone sheet — puts the title at the start and the ✕ at the end (`justify-content: space-between`, the kit's `tb-win-head`); a long title wraps in its own column and never moves the ✕; it is never cut, so a confirm keeps its object (B-CONFIRM-2). A page never draws a window head of its own. | gap `--space-2` | = | G-UX-24: the close is always found in the same place | never the ✕ right after the title; never a title that pushes the ✕ off its end; never a title cut with «…» |
| B-DRAWER-1 | A side panel for long context work (a long form, a record's history), never a preview between a row and its page. | — | = | PX-10 | never a preview panel |
| B-DRAWER-2 | Width. | 480–560 px desktop (32 rem default) · ≤ 640 px tablet, leaving ≥ 72 px of the page · full screen on a phone | as said | — | — |
| B-DRAWER-3 | Its head and foot stay; its body scrolls. | — | = | — | — |
| B-DRAWER-4 | It traps the focus and protects the page under it. | — | = | — | — |
| B-DRAWER-5 | A clean panel closes on an outside press; a dirty one only by ✕, Escape or «Չեղարկել», through the guard. | — | = | — | — |
| B-DRAWER-6 | The page under it keeps its scroll and its query. | — | = | — | — |
| B-DRAWER-7 | A completed task closes it and returns the focus to its opener. | — | = | — | — |
| B-DRAWER-8 | It comes 24 px from the end with a fade and its backdrop; it never pushes the page sideways. | in `--motion-slow` · out `--motion-fast` · 24 px | phone: full screen, from the end | B-MOTION-4 | never across the screen |
| B-CONFIRM-1 | A confirm only for a destructive, irreversible or risky step, and for unsaved-data loss. | — | = | confirms that come too often are not read | a routine add / move never asks twice |
| B-CONFIRM-2 | Its title names the action and its object: «Ջնջե՞լ «A-03-12» բջիջը», «Արխիվացնե՞լ «Առջևի արգելակման կոճղակներ»». Its body names the consequence; a bulk one the count. | — | = | the person checks what will go | never «Վստա՞հ եք» alone |
| B-CONFIRM-3 | Its buttons are verbs, not «Այո» / «Ոչ». | — | = | — | — |
| B-CONFIRM-4 | The destructive verb stays outlined in danger even as the committing action (the one exception to PX-24). | — | = | G-UX-17 | — |
| B-CONFIRM-5 | «Չեղարկել» takes the focus; Enter on open never destroys. | — | = | — | never focus on the destructive button |
| B-CONFIRM-6 | Escape, ✕ and Back mean «Չեղարկել»; an outside press does nothing. | — | = | — | — |
| B-CONFIRM-7 | While its action runs it cannot be dismissed; a failure gives its buttons back with the reason. | — | = | — | — |
| B-CONFIRM-8 | It appears like a window, quicker. | `--motion-slow` in · `--motion-fast` out | = | — | — |
| B-TOAST-1 | Place: bottom right; on a phone across the bottom. | 24 px from the edges (16 px phone) | as said | out of the work's way | never over the main action |
| B-TOAST-2 | Holds by kind; hover or focus pauses it. | success 4 s · info 5 s · warning / danger 8 s | = | read, then gone | — |
| B-TOAST-3 | A toast confirms; an error the person must act on stays on its field or in its window too. | — | = | G-UX-05 | a toast is never the only place of a failure |
| B-TOAST-4 | One toast per kind, three at most; a new one of the same kind replaces the old in its slot. | ≤ 3 | = | calm | never a stack of the same message |
| B-TOAST-5 | Its ✕ is bordered, 44 px on touch. | — | = | G-UX-16 | — |
| B-TOAST-6 | It never takes the focus; it is announced (`aria-live`: polite, assertive for danger). | — | = | — | — |
| B-TOAST-7 | One change, one toast, also when a page change follows it. | — | = | — | — |
| B-TOAST-8 | It rises 16 px with a fade; it leaves 8 px down; the others slide to their new place. | in `--motion-base` · out `--motion-fast` · 16 / 8 px | = | — | the stack's height never animates |
| B-TOAST-9 | A replaced toast keeps its slot; only its content fades in and its time restarts. | `--motion-base` | = | no second slide-in | — |
| B-TOAST-10 | **A toast's one action** *(added AS-023)*: a toast that confirms something just made may carry one action to open it («Բացել վաճառքը», «Բացել») — a small bordered button at its body's end (`useToasts().withAction`); pressing it runs the action and closes the toast. The toast keeps its kind's hold and never takes the focus (B-TOAST-6); the thing it opens is reachable elsewhere too (its list, its link). | one action | = | the next step after a save, without hunting for it | never two actions; never the only way to reach it |

## 12. States — B-STATE

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-STATE-1 | Five states are told apart: first empty, empty under a filter, loading, failed, no permission. | — | = | each has its next step | — |
| B-STATE-2 | First empty: no toolbar, no headings, no pagination — the empty state and its one action (G-UX-14); the header drops its duplicate «+». | — | = | — | — |
| B-STATE-3 | Empty under a filter: the bar and the chips stay, «Այս ֆիլտրով ոչինչ չի գտնվել» and «Մաքրել ֆիլտրերը». | — | = | the warehouse is not empty | — |
| B-STATE-4 | A first load shows a skeleton only after 200 ms; its shape is close to the content's. | `--delay-loading` | = | no flash, no jump | — |
| B-STATE-5 | The skeleton pulses slowly three times, then stands still; none under reduced motion. | opacity 1 → 0.55 → 1, `--motion-pulse` × 3 | = | alive but calm | never a shimmer, never endless |
| B-STATE-6 | A refresh of data already shown keeps it and shows a local loading sign. | — | = | the page never blanks | — |
| B-STATE-7 | A failed refresh keeps the last good data with a notice and «Կրկին փորձել». | — | = | — | — |
| B-STATE-8 | «Կրկին փորձել» repeats the same request; it keeps the search and the filters. | — | = | — | — |
| B-STATE-9 | A failure is never drawn as an empty warehouse. | — | = | stock is money | never |
| B-STATE-10 | The empty and the error states fade in and rise 4 px; they leave at once; no illustration animates. | `--motion-base` | = | some life on a still screen | no shake on an error |
| B-STATE-11 | The content fades in after its skeleton; the skeleton is removed at once (no overlap). | `--motion-base` | = | — | — |
| B-STATE-12 | A spinner turns only while its operation runs; under reduced motion it stands still with the pending text. | `--motion-spin`, linear | = | B-MOTION-13 | — |

## 13. Keyboard — B-KEY

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-KEY-1 | Tab / Shift+Tab move through the controls in reading order. | — | = | — | no positive `tabindex` |
| B-KEY-2 | Enter activates; Space toggles a checkbox or presses a button. | — | = | — | — |
| B-KEY-3 | Escape closes the uppermost layer (B-BASE-9). | — | = | — | — |
| B-KEY-4 | Arrows move inside a composite control (a tree, a menu, tabs, a segmented control, a listbox); Home / End to its ends. | — | = | the ARIA patterns | — |
| B-KEY-5 | `/` focuses the list's search; `Alt+N` creates in the current context; `Ctrl/⌘+S` saves the open form. | — | web | the administrator's speed | inactive inside a text field (except Ctrl/⌘+S in a form) |
| B-KEY-6 | While a window is open only its own shortcuts work. | — | = | — | — |
| B-KEY-7 | A shortcut is never the only way to an action. | — | = | touch | — |

## 14. HTML elements — B-HTML-*

The default contract of each element, for the kit's components and anything a page draws with Tabler's classes.

| Id | Element | Rule | Numbers | Limit |
|---|---|---|---|---|
| B-HTML-BUTTON-1 | `button` | Colour, background and border change in `--motion-fast`; a press scales (`v-press`) in `--motion-press`, releases in `--motion-fast`; `type` always set. | 80 / 120 ms | a disabled one never moves |
| B-HTML-BUTTON-2 | `button[disabled]`, `[aria-busy]` | No hover, no press; the state changes at once. | 0 ms | — |
| B-HTML-A-1 | `a` (inline) | Its colour changes in `--motion-fast`; the underline stays; no transform. | — | — |
| B-HTML-A-2 | `a` (tile / nav / row) | A tile presses like a button, a nav item or a row tints; it navigates after 150 ms (`pressNavigate`) and keeps the browser's own clicks. | B-PRESS-4 | never a mutation behind an `a` |
| B-HTML-INPUT-1 | `input` | Border and background in `--motion-fast`; the focus ring at once; its value never animates. | 16 px text on a phone | never `type=number` for a code |
| B-HTML-TEXTAREA-1 | `textarea` | As `input`; its resize is instant. | — | — |
| B-HTML-SELECT-1 | `select` | The native list stays the browser's; its border changes in `--motion-fast`. | ≤ 7 options | — |
| B-HTML-CHECKBOX-1 | `input[type=checkbox]` | Background and border in `--motion-fast`; the mark appears by opacity, never drawn stroke by stroke; the label is part of its target. | — | the whole control never scales |
| B-HTML-RADIO-1 | `input[type=radio]` | As a checkbox; the dot never bounces or grows. | — | — |
| B-HTML-SWITCH-1 | `.form-switch` | The thumb travels its own track in `--motion-base`; the track's colour with it. | — | — |
| B-HTML-TABLE-1 | `table` | No layout animation, ever. | — | B-MOTION-15 |
| B-HTML-TR-1 | `tr` | A hover tint (desktop) and a press tint in `--motion-fast`; a success light held 2 s then faded in `--motion-settle`; insert / remove fade only for the person's own change. | — | never scaled |
| B-HTML-DIALOG-1 | `[role=dialog]` | The window contract (B-MODAL-*), always through `TModal` / `TSidePanel` / `TConfirmDialog`. | — | never a hand-made dialog |
| B-HTML-DETAILS-1 | `details` / `summary` | The content fades in as one group; the summary tints on press and its chevron turns; no height animation. | `--motion-base` | — |
| B-HTML-LABEL-1 | `label` | No motion of its own; its control answers. | — | — |
| B-HTML-IMG-1 | `img` | No load fade by default; a part photo replacing its placeholder may fade in `--motion-fast` in a space already kept; a cached image or a logo never fades. | — | never a layout jump |
| B-HTML-PROGRESS-1 | `progress` | A known progress fills linearly in `--motion-base`; an unknown one is a still track with a spinner. | — | never a fake percentage, never a bar crawling to 99 % |

## 15. The sections' blocks — B-PLACES, B-PARTS, B-PARTFORM, B-PICKER, B-STOCK, B-PRICE, B-CODE, B-LOW, B-GENERATOR, B-IMPORT; B-ORDER, B-INVOICE, B-REMAIN, B-FILE; B-CLIENT, B-CAR, B-SERVICE, B-WORK; B-EXIT, B-SALE, B-RETURN, B-WRITEOFF

The scenarios are `trennity/analysis/autoservice-warehouse/scenarios.md` (A1–D5) and, for the entry and the sale price,
`program/analysis/warehouse/entry-and-price.md` (E1, E2, C3 / C4 changed — D-AS-3, D-AS-8), for a part's code
`program/analysis/warehouse/codes.md` (K1, C3 / C4 / E1 changed — D-AS-10, D-AS-11); the database `db.md` (no stock
documents or movements — D-PX-968), `part_price_changes` and `part_code_changes`. These rules build on the generic ones above.

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-PLACES-1 | The places are three levels exactly: շարք → դարակաշար → բջիջ. | 3 | = | KKTK's construction (D-PX-961) | no deeper nesting |
| B-PLACES-2 | A row's count is its racks, a rack's its cells, a cell's the parts lying in it — each with its word («8 դարակ», «12 բջիջ», «4 տեսակ», «Դատարկ»). | — | = | a bare number says nothing | never a number without its word |
| B-PLACES-3 | First visit: the rows closed; opened by a link to a place, its parents open by themselves. | — | = | — | — |
| B-PLACES-4 | The tree's first answer holds the rows, the racks and the cells with their counts (one warehouse of a few hundred cells — AS-002's `tree`); a lazy load per branch comes when a warehouse grows past that. *(amended AS-003)* | — | = | a large warehouse | — |
| B-PLACES-5 | The open branches are remembered per warehouse in this browser (`storageKey`); unknown ids are ignored. | — | = | the storekeeper returns to the same rack | — |
| B-PLACES-6 | A loaded branch is kept for the session and refreshed after a change of its places or its stock. | — | = | — | — |
| B-PLACES-7 | Managing: the chevron opens; the label opens the row / rack / cell page. Picking: the chevron opens; a cell's label picks it; a row's or a rack's label only opens it. | — | = | one tree, two modes, said by a prop | a row or a rack is never a stock place |
| B-PLACES-8 | A desktop and a tablet show the list (the tree, the found cells or the descriptions) and the chosen place side by side; a phone one column, the list first. *(amended AS-003: the approved design keeps the tablet side by side)* | 340 px / 290 px list | desktop · tablet 2 columns · phone 1 | — | — |
| B-PLACES-9 | Finding a cell by its code («A-03-12», typed in part, A8) opens its parents and brings it into view; that opening is temporary. | — | = | — | — |
| B-PLACES-10 | Back from a cell's page restores the open branches, the scroll and the focus. | — | = | B-ROW-6 | — |
| B-PLACES-11 | An empty cell reads «Դատարկ» in a neutral tone, never a red warning. | — | = | empty is normal | — |
| B-PLACES-12 | Deactivating a row / rack / cell that holds stock is refused with the reason and the count («Բջիջում կա 12 հատ — նախ տեղափոխեք»); the button says it before the press (A3, A4, A6). | — | = | G-UX-05 | never a refusal without its reason |
| B-PLACES-13 | Counts change at once after a change; only the node the person changed lights up (B-FEEDBACK-1). | — | = | B-NUMBER-1 | — |
| B-PARTS-1 | Desktop columns (the approved design): picture, name with its section › kind, the OEM code with «+N կոդ» and the matched other code, brand, fits, quantity with its unit and state, price. *(amended AS-003)* | — | desktop | — | — |
| B-PARTS-2 | The name and its main code share one cell, the code on a second line in mono. | — | = | — | — |
| B-PARTS-3 | «Fits» shows the first two models as chips and «+N»; the full list on the part's page. *(amended AS-003)* | 2 | = | PX-20's «+N» | — |
| B-PARTS-4 | *Withdrawn (AS-003): the approved design shows no place column; the places are on the part's page.* | — | — | — | — |
| B-PARTS-5 | A tablet hides «fits» first, then moves the brand under the name. | — | tablet | — | — |
| B-PARTS-6 | A phone row: the picture, the name, the code (+N), the models' chips, the total with its unit and state, the price; an archived row has «Վերականգնել». *(amended AS-003)* | — | phone | B-TABLE-7 | — |
| B-PARTS-7 | A row opens the part's page; the stock change is its own inline action, not a preview. | — | = | PX-10 | — |
| B-PARTS-8 | The total is the sum over cells and descriptions; low stock compares the total with the minimum. | — | = | D4, D5 | never a cell's quantity read as the total |
| B-PARTS-9 | Zero stock red, at or under the minimum amber, else plain — with the word (`TStockState`). | — | = | B-BADGE-2 | — |
| B-PARTS-10 | Archived parts are hidden unless the archive filter asks (C2, B-FILTER-10). | — | = | — | — |
| B-PARTS-11 | The list never animates on a search, a sort, a page or a filter; a part the person changed lights up. | — | = | B-ROW-9 | — |
| B-PARTS-12 | A part that lies anywhere, or that an order, a work order or an invoice names, is never deleted: «Ջնջել» opens no confirm but the refusal naming the places or the orders / work orders / invoices («… կա պատվերում, տեխսպասարկումում կամ ինվոյսում՝ P-0011, T-0004, ինվոյս 7781։») with the main «Արխիվացնել»; the server refuses the same. *(added AS-010 — AS-008's rule, D-AS-17; amended AS-020: the work orders; amended AS-021: the sales and the write-offs, «S-0002», «դուրսգրում #4»)* | 3 named, then «+N» | = | C5; the history of orders and invoices keeps its part | never a part deleted from under an order or an invoice |
| B-PARTS-13 | A car make is forgotten only by the command `as:forget-make <make>` (the owner's word, D-AS-28), never from a page: a dry run by default that lists the make, its models, the parts of its brand and the parts that fit only its models, with every row on them (codes, code and price history, model links, stock with each place's parts before -> after); `--apply` deletes it all in one transaction. It refuses, deleting nothing, while one of those parts is on an order's line, an invoice's row or among the damaged (B-PARTS-12), fits a model of another make too, or is of another brand and fits only the make's models; a part that only names the make (in its name, brand or a code) is listed, never deleted. The stock in places goes with the part: the one exception to B-PARTS-12's «lies anywhere», by the owner's word only. *(added AS-016, D-AS-17)* | — | server only | the owner forgets a make whole; the history of orders and invoices keeps its part | never a part on an order or an invoice deleted; never a part of another make lost |
| B-PARTFORM-1 | Four sections: naming (HY / EN names, OEM and other codes, brand), place in the library (section → kind, the models it fits), sale and stock: the unit, with the minimum typed inside the chosen unit — no field of its own (B-SEGFIELD-1, D-AS-26) — and an (i) beside «հավաքածու» (B-ICON-6). The price is not in the form: a new part starts at 0, an edit keeps it; it is set in the entry (B-STOCK-21) and the price window (B-PRICE-*). The main (OEM) code is required for a new part («Կոդը պարտադիր է» on its field); on an existing part it is shown read-only («Կոդ չկա» when it has none) with «Փոխել» («Տալ կոդ» — the other codes keep «Ավելացնել կոդ») that closes the panel — through the guard when dirty — and opens the code's window (B-CODE-1, B-MODAL-10). *(amended AS-006, D-AS-3; AS-007, D-AS-10; AS-014, D-AS-26)* | — | = | C3, C4 changed | editing a part never changes its price or its main code |
| B-PARTFORM-2 | Other codes are repeatable fields, each with a bordered remove, and «Ավելացնել կոդ»; they are edited freely, without a history (Q3 (a) of D-AS-11) — only the main code has one (B-CODE-*). *(amended AS-007)* | — | = | — | — |
| B-PARTFORM-3 | The section and its kind are dependent selects; the models a searchable multi-select grouped by make. | — | = | C1, C6 | — |
| B-PARTFORM-4 | A minimum is never negative, and whole for a unit counted whole (B-STOCK-25); a price (B-STOCK-21, B-PRICE-3) is whole drams, never negative. *(amended AS-006, AS-010)* | — | = | CLAUDE.md rule 4 | — |
| B-PARTFORM-5 | The stock is read-only in the form; it changes only through the stock window. | — | = | — | editing a part never changes a quantity |
| B-PARTFORM-6 | A code another part of the same brand holds is refused with that part's name and a link to it (C4). | — | = | G-UX-05 | — |
| B-PARTFORM-7 | The unit cannot be changed while the part lies anywhere. | — | = | quantities would change meaning | — |
| B-PARTFORM-8 | A part becomes «հատ» or «հավաքածու» only while none of its quantities (in stock, an order's line, an invoice's row, the damaged) holds a fraction; else the unit is refused on its field, naming why. *(added AS-010)* | — | = | D-AS-16 | never a fraction left behind in a whole unit |
| B-PICKER-1 | One picker, two modes as a segmented control: «Բջիջ» and «Նկարագրված տեղ» (a description). *(amended AS-003: the design's words)* | — | = | D1, B3 | — |
| B-PICKER-2 | «Բջիջ» by default, unless the current place is a description. | — | = | — | — |
| B-PICKER-3 | Opened alone it is a window (≤ 560 px desktop, ≤ 640 px tablet) or a full-height sheet on a phone; inside the stock window it replaces that window's body (B-MODAL-10, -11). | — | as said | one window | never a window over the stock window |
| B-PICKER-4 | Typing a code and picking in the tree choose the same cell. | — | = | — | — |
| B-PICKER-5 | A code is matched ignoring case and outer spaces (and dashes), 200 ms after the last key, at once on Enter; the canonical form is shown («A-03-12»). | 200 ms | = | A8 | — |
| B-PICKER-6 | A found code shows its whole path («Շարք A · Դարակ 03 · Բջիջ 12»); an unknown one «Այս կոդով բջիջ չի գտնվել» and «Ընտրել» stays off. | — | = | G-UX-05 | never an unknown code saved as a description |
| B-PICKER-7 | «Ընտրել ծառից» turns the picker's body into the tree; no third layer. | — | = | B-MODAL-10 | — |
| B-PICKER-8 | A picked cell is tinted with a check; the picker closes only on «Ընտրել». | — | = | — | — |
| B-PICKER-9 | «Այլ տեղ»: the description library's autocomplete, most used first (8 on an empty field); a new text joins the library only when the stock change is saved; the same text with other case / spaces is the existing one (B3). | 3–160 characters | = | — | — |
| B-PICKER-10 | Switching modes keeps each mode's input for this picking; only the confirmed mode is returned. | — | = | — | — |
| B-PICKER-11 | ✕, Escape and Back drop the picker's draft and keep the place chosen before. | — | = | — | — |
| B-PICKER-12 | On «Ընտրել» the focus goes back to the place field; Tab then reaches the window's next field (the entry's price — B-STOCK-19). *(amended AS-006)* | — | = | — | — |
| B-PICKER-13 | A replaced body fades in; the found path fades in once, later updates are instant. | `--motion-base` / `--motion-fast` | = | B-MODAL-11 | — |
| B-STOCK-1 | The stock window opens from a part row's stock action, the part's page or one place's row; from a place it starts there. | — | = | D1–D3 | — |
| B-STOCK-2 | Three windows, one per change: «Մուտքագրել» (the entry, E1 — the «Տեղադրել» window grown to four fields, B-STOCK-19; from Պահեստամասեր's main button, the part's page with the part fixed, a cell with the place fixed, the low-stock list through the part's page), «Փոխել» (set a place's new number, D2), «Տեղափոխել» (move between places, D3) — the last two from a place's row. *(amended AS-003, AS-006)* | — | = | the approved scope (no write-off now, D-PX-968); D-AS-3 | — |
| B-STOCK-3 | *Withdrawn (AS-003): each window is one mode (B-STOCK-2).* | — | — | — | — |
| B-STOCK-4 | A centred window (560 px «Տեղադրել» / «Տեղափոխել», 380–460 px «Փոխել»), on a phone a centred window while it fits, else full height. *(amended AS-003)* | — | as said | G-UX-19 | — |
| B-STOCK-5 | It shows the part, the place's quantity and the total apart. | — | = | B-PARTS-8 | — |
| B-STOCK-6 | *Withdrawn (AS-003): no mode switch inside a window (B-STOCK-2).* | — | — | — | — |
| B-STOCK-7 | The quantity stepper: − and + buttons and a field between them; one press = 1 of any unit; a fraction or a large number is typed. *(amended AS-003: 0.001 a press made the buttons useless for litres)* | 1 | = | gloves | no press-and-hold acceleration |
| B-STOCK-8 | «Տեղափոխել» offers «Ամբողջը · 12 հատ» (the whole quantity of the source). | — | = | the common case in one press | — |
| B-STOCK-9 | The unit stands beside the quantity all the time. | — | = | — | — |
| B-STOCK-10 | Valid: add > 0; set ≥ 0 (0 removes the part from the place); move > 0 and ≤ the source's quantity, the destination another place; the unit's precision kept — three decimals for լ, կգ, մ, a whole number for «հատ», «հավաքածու» (D-AS-16, B-STOCK-25). *(amended AS-010)* | — | = | never below 0 (B-NEVER-8) | the server checks again in one transaction |
| B-STOCK-11 | «Սահմանել» to the same number keeps its button off. | — | = | nothing to send | — |
| B-STOCK-12 | Before the save the window shows the result: the place's new quantity (and both places for a move); a move never changes the total. | — | = | the person checks | — |
| B-STOCK-13 | A wrong number stays in the field with its error under it («Հասանելի է միայն 12 հատ»); the save stays off. | — | = | G-UX-05 | — |
| B-STOCK-14 | The save is pending at once and cannot be sent twice; the quantity on the page changes only after the server's answer. | — | = | B-FEEDBACK-10 | never an optimistic stock |
| B-STOCK-15 | A saved change closes the window, lights up the changed rows (both places for a move) and shows one toast. | `--hold-highlight` | = | B-FEEDBACK-1, -3 | — |
| B-STOCK-16 | A saved add or move asks no second confirm (B-CONFIRM-1); setting a place to 0 asks once, naming the place and what stays elsewhere («Հանե՞լ A-03-12-ից» — the approved design). *(amended AS-003)* | — | = | removing a place is the one step that loses a row | — |
| B-STOCK-17 | Stepper presses change the number at once; a quick series never queues motion; the result line changes without highlights. | — | = | B-MOTION-20 | — |
| B-STOCK-18 | The window is dirty once a quantity or a place was changed: closing it asks the guard. | — | = | B-GUARD-2 | — |
| B-STOCK-19 | The entry has four fields and nothing else, in this order: the part (the library's autocomplete by name, any code, the model it fits; fixed when opened from the part), the quantity there is now (the stepper — added to what already lies in that place, Q2 (a)), the place (the picker; fixed when opened from a cell), the sale price. *(added AS-006)* | — | = | E1 (D-AS-3) | no other field |
| B-STOCK-20 | A part that is not in the library is added in the entry by the person who keeps the library: the part field's create row (B-AUTO-11) turns it into the name, the code (required — D-AS-10) and the section → kind, the typed text in the code when it looks like one (one word of 4–64 Latin letters, digits and «- . /» with a digit: `looksLikeCode`), else in the name; the part is made with those three, unit «հատ» — the rest later in the library's form. A code another part without a brand holds is refused on the code with that part's name and link (B-PARTFORM-6). Without that key there is no create row. *(added AS-006; amended AS-007)* | — | = | E1, Q1 (a); E1 changed (D-AS-10) | never a part made before the entry's save, never one without its code |
| B-STOCK-21 | The entry's price: whole drams, prefilled with the part's current price; empty and required for a new part or a price of 0; a different number is saved as a price change (B-PRICE-6) and the hint says so («10 000 ֏ → 12 000 ֏ · կգրանցվի գնի պատմության մեջ»). Without `warehouse.prices.manage` it is shown read-only and never sent changed. *(added AS-006)* | — | = | E1 | never a price change without its history row |
| B-STOCK-22 | One save for the entry: the new part, the price change and the stock in one transaction — a refusal stays on its field and leaves nothing behind; one toast names the part, the quantity and the place; the changed rows light up (B-STOCK-15). *(added AS-006)* | — | = | B-BASE-12, B-TOAST-7 | never a part without its stock from a refused entry |
| B-STOCK-23 | A part without its main code is not entered (Q1 (a) of D-AS-11): the entry's autocomplete shows it greyed with «Կոդ չկա» (B-AUTO-12) and, for the person who keeps the library, «Տալ կոդ →», which closes the entry (through the guard when dirty) and opens the part's page with the code's window (`?code=1`, used once); the server refuses such a part on the part's field. *(added AS-007)* | — | = | D-AS-10 | never a window over the entry (B-MODAL-10) |
| B-STOCK-24 | Stock with no place (what an invoice's «Ստացված» brought — O12, D-AS-6 (1)): Պահեստամասեր has «Չդասավորված», a toggle beside the bar with its count in an orange badge (pressed while on, `?place=none` in the URL, shown while there is something to sort or it is on); such a row reads «Առանց տեղի · N» (orange, in place of its stock state) and offers «Տեղադրել» — the move window from «Առանց տեղի · N», the whole quantity offered (B-STOCK-8) and the hint «… մնացածը կմնա առանց տեղի»; a part's page lists the row as «Առանց տեղի» · «Ստացված, դեռ չդասավորված». Nothing moves back to no place. *(added AS-009)* | — | = | the goods are counted before they are sorted | never stock lost between the invoice and a cell |
| B-STOCK-25 | A quantity of a part counted in whole units («հատ», «հավաքածու» — D-AS-16) is a whole number everywhere it is typed: the entry, «Փոխել», «Տեղափոխել», the part's minimum, an order's line, the general «Մնացած»'s new quantity, the damaged at «Ստացված». Its field takes digits only (B-FIELD-8, the numeric keyboard); a fraction that is there anyway (the part switched under a typed 1.5) says «Քանակը պետք է ամբողջ թիվ լինի (հատ)» under the field and keeps the save off; the server refuses the same on that field in the same words. լ, կգ, մ keep three decimals. *(added AS-010)* | 1 | = | a piece is never cut in half | never a fraction stored in «հատ» / «հավաքածու»; never stored data rounded by code |
| B-STOCK-26 | **The stepper is one row** *(added AS-019, D-AS-35: «սա էլ է ջարդված»)*: − · the number · the unit · +, at every width and in every place it is used (the entry, the stock window, the remaining windows, the order's form, the invoice); it never wraps and none of its parts shrinks (`QtyStepper`, `.tb-stepper` in `app.css`); a column or a box too narrow for it grows instead (B-TABLE-12); its error or hint stands under the row. | the field 96 px (6 rem) | = | the number, its unit and both buttons read as one control | never − and + stacked, never the unit under the number |
| B-STOCK-27 | **The free quantity** *(added AS-021, D-AS-24 (4))*: what a work order's request holds on a shelf (`stock_reservations`, B-EXIT-3) stays there and nobody else takes it — a place's free quantity is its quantity less its open reservations. Every place that offers or takes stock counts the free one: «Տեղափոխել» moves at most it, «Փոխել» never sets a place below what is held there (0 included), a write-off (B-WRITEOFF-2) and a direct sale (B-SALE-2) take at most it; the refusal names what is held («Այստեղ ազատ է միայն 2 հատ․ 3 հատ պահված է տեխսպասարկման համար»). The entry adds, so it is not limited. A part's page, a cell's or a description's contents and the stock window get `free` and each place its `reserved` and `free` («Չդասավորված» its `free`); the part search (S4, W3) its `free` and each place's `stock_id` and `free`. | — | = | the reserved parts stay true | never a held quantity moved, sold or written off by another |
| B-PRICE-1 | The sale price's window («Վաճառքի գին») opens from a part's row (its actions menu) and its page («Փոխել» beside the price) for `warehouse.prices.manage`; a person with only `warehouse.view` opens it from the part's page («Պատմություն») to read. A centred short-form window (B-MODAL-2 md). *(added AS-006)* | 540 px | = | E2 (D-AS-3) | never a side panel or a page for it |
| B-PRICE-2 | Top: the current price, the new price field, «Պահպանել»; below: the history. | — | = | E2 | — |
| B-PRICE-3 | The new price is whole drams ≥ 0; «Պահպանել» stays off while it is empty, not a whole number or equal to the current price (B-STOCK-11's pattern); a wrong number says why under the field. | — | = | the same price writes nothing | never a request for the same price |
| B-PRICE-4 | The history, newest first: date and time as the clock says (Asia/Yerevan), who, old → new («—» for the first price). Empty: «Գինը դեռ չի փոխվել». It is fetched when the window opens (a partial reload of the page, never the URL — B-BASE-13); while it comes, a loading line after `--delay-loading`. | — | = | Q3 (a): who and when, no reason | never a history row edited or deleted |
| B-PRICE-5 | A saved price keeps the window open: the field takes the new price as its first value, the new row lights at the top of the history (B-FEEDBACK-1), one toast; the page's price changes only after the server's answer. | `--hold-highlight` | = | B-FEEDBACK-8, B-TOAST-7 | never an optimistic price |
| B-PRICE-6 | Every change of a price — here or in the entry — writes one history row in the same transaction as the price, the part's row locked; the import that sets no price writes none. | — | = | D-AS-8 | — |
| B-PRICE-7 | Without `warehouse.prices.manage` the window shows the current price and the history only: no field, no save. | — | = | — | — |
| B-PRICE-8 | The window is dirty while the field holds a number other than the current price: closing it asks the guard (B-GUARD-2). | — | = | — | — |
| B-CODE-1 | A part's main code has its own window («Կոդ · …»), the price window's mechanism (B-PRICE-*) for the code — the same shape, its own rules where a code is not a price: it opens from a part's row (its actions menu, «Կոդ»), its page («Փոխել» beside the code, «Ավելացնել կոդ» when it has none), the library's form (B-PARTFORM-1) and the entry's «Տալ կոդ» (B-STOCK-23), for `warehouse.parts.manage`; a person with only `warehouse.view` opens it from the part's page («Պատմություն») to read. A centred short-form window. *(added AS-007)* | 540 px | = | K1 (D-AS-10) | never a side panel or a page for it |
| B-CODE-2 | Top: the current code in mono («Կոդ չկա» when none), the new code field (a text field — B-FIELD-5), «Պահպանել»; below: the history. | — | = | K1 | — |
| B-CODE-3 | «Պահպանել» stays off while the field is empty, has no letter or digit, is longer than 64 characters or equals the current code ignoring case, spaces and dashes («Կոդը նույնն է» under the field); the server says the same and writes nothing for the same code. | 64 | = | a code is compared without its separators (C2) | never a request for the same code |
| B-CODE-4 | A code another part of the same brand holds now is refused on the field with that part's name and a link to it (C4, B-PARTFORM-6); a code a part held once (its history) is free. | — | = | C4 holds against current codes only | — |
| B-CODE-5 | The history, newest first: date and time (Asia/Yerevan), who, old → new in mono («—» for the first code). Empty: «Կոդը դեռ չի փոխվել». It is fetched when the window opens (a partial reload, never the URL — B-BASE-13), a loading line after `--delay-loading`. | — | = | Q3 (a): only the main code has a history | never a history row edited or deleted |
| B-CODE-6 | A saved code keeps the window open: the field takes the new code as its first value, the new row lights at the top (B-FEEDBACK-1), one toast; the page's code changes only after the server's answer. | `--hold-highlight` | = | B-FEEDBACK-8, B-TOAST-7 | never an optimistic code |
| B-CODE-7 | Without `warehouse.parts.manage` the window shows the current code and the history only: no field, no save. The window is dirty while the field holds a code other than the current one (B-GUARD-2). | — | = | — | — |
| B-CODE-8 | A part without its main code is offered its other codes as one-press choices that fill the field, each with its type («Մատակարարի»); the person still saves it. | — | = | the first import's parts (Q1 (a)) | never a code chosen by itself |
| B-CODE-9 | Every change of the main code — only here — writes one history row in the same transaction as `parts.oem_code` and its `oem` code row, the part's row locked; the old main code leaves the part's codes. A part without its main code reads «Կոդ չկա» in the list (an orange badge with its word, B-BADGE-2) and the bar's filter «Կոդ» → «Կոդ չկա» lists them with its count under the other filters. | — | = | D-AS-10, Q1 (a) | never a main code changed by the form, the entry or the import |
| B-CODE-10 | The part search (the list, the entry's autocomplete, `lookup/parts`) finds a part by its old main codes too; a part found only so says «հին կոդ <old> → <current>» under its code. | — | = | an invoice may carry the old code | — |
| B-LOW-1 | The low-stock list is the parts table with its own fixed query: active parts whose total is below their positive minimum (AS-002's rule). *(amended AS-003)* | — | = | D5 | — |
| B-LOW-2 | Order: zero first, then the largest shortage by share, then the name; it shows the total, the minimum and the shortage. | — | = | what to buy first | — |
| B-LOW-3 | A stock change that lifts a part above its minimum takes it off the list with a toast that says so. | — | = | — | — |
| B-LOW-4 | Its empty state reads «Քիչ մնացորդով պահեստամասեր չկան», with no «create» action. | — | = | — | — |
| B-LOW-5 | Low stock is a state, not an error: amber with its word, never a pulse. | — | = | B-BADGE-5 | — |
| B-GENERATOR-1 | The bulk cell generator opens from a rack (its page or its «⋯») with the rack fixed and shown («A-03»). | — | = | A5 | — |
| B-GENERATOR-2 | «Սկսած» / «Մինչև» are whole positive numbers; default 1–12; at most 200 cells at once. | 1–12; ≤ 200 | = | — | — |
| B-GENERATOR-3 | Codes come from the one code formatter, the cell number with at least two digits (A-03-01). | — | = | — | — |
| B-GENERATOR-4 | The preview counts the new and the existing cells and names every existing code; it follows each key at once (a pure computation, no request). *(amended AS-003)* | — | = | the person sees before creating | — |
| B-GENERATOR-5 | The main button says the real number («Ստեղծել 9 բջիջ») and is off when nothing is new. | — | = | PX-24 | — |
| B-GENERATOR-6 | Existing cells are skipped and named, never changed; the server checks again and names any code skipped meanwhile. | — | = | A5 | never an existing cell or its stock touched |
| B-GENERATOR-7 | Done: the window closes, the rack opens in the tree, the new cells fade in as one group and light up. | `--motion-base` | = | B-TREE-11 | no staggered cells |
| B-IMPORT-1 | The CSV import is a wide window of three steps: the files, the dry run, the result (C7, the approved design). *(amended AS-003)* | 760 px | = | — | — |
| B-IMPORT-2 | The files are the person's: one `.csv` per kind — Պահեստամասեր, Նյութեր, Աքսեսուարներ — each its file field (`TFileDrop`, B-FILE-1: a drop on a desktop / tablet, the button everywhere); at least one to go on. The window refuses a file over 5 MB under its kind before sending it; the server refuses a file that is not `.csv`, over 5 MB (or over the server's own upload limit — the message names the real limit), empty, not UTF-8 (Excel's plain «CSV», whose Armenian is «?», counts as not UTF-8), without a row under its header or without the importer's columns, each under its kind, naming what to do (the missing columns by name). A file whose header is separated by «;» (Excel where the decimal point is a comma) is read as such. The server's folder is the command's only (`as:import-parts`), never offered in the window. *(amended AS-003, AS-017)* | ≤ 5 MB a file | = | G-UX-05, B-FILE-3 | never a file the importer would refuse whole taken to the dry run |
| B-IMPORT-3 | The dry run changes nothing and reports new, updated, skipped and errors; each error with its CSV row, column, value and what to fix, in Armenian. | — | = | G-UX-05 | — |
| B-IMPORT-4 | The rows with errors are never applied: they are named (file, row, what to fix) before the apply, and the apply takes only the others, each row whole (AS-002's importer, the approved design). *(amended AS-003)* | — | = | — | never a row imported in part, never a silent skip |
| B-IMPORT-5 | Applying runs only on the dry-run's file and choices; a change of either asks for a new dry run. The checked files stay on the server under the dry run's token, the person's own; the apply sends the token alone, never a file, and the files are deleted after it; «Հետ», leaving the window or a new dry run deletes them too, and a spent or unknown token is refused with «check again». *(amended AS-017)* | — | = | — | never an import of an unchecked file; never another person's checked files |
| B-IMPORT-6 | While it runs it shows the rows done of the total when known; a still bar with a spinner when not. | — | = | B-HTML-PROGRESS-1 | never a fake percentage |
| B-IMPORT-7 | Leaving a checked, not applied import asks the guard. | — | = | B-GUARD-3 | — |
| B-IMPORT-8 | The result shows the real counts; its step and content fade in. | `--motion-base` | = | — | — |
| B-IMPORT-9 | Beside each kind «Ներբեռնել նմուշ» downloads `<kind>-sample.csv`: the importer's columns as its header and two real-looking rows of the seeded makes (never BYD, D-AS-28), in UTF-8 with its byte-order mark so Excel opens it; the header is generated from the importer's columns, so the sample never drifts, and the sample uploaded back checks as new rows. *(added AS-017, D-AS-31)* | 2 rows | = | the person sees the shape before filling it | never a sample the importer would refuse |

### Պատվերներ — B-ORDER, B-INVOICE, B-REMAIN, B-FILE *(added AS-009)*

The scenarios are `program/analysis/orders/scenarios.md` (O1–O12, D-AS-13), the design D-AS-14 («Car service: Orders to
suppliers»), the database `program/analysis/orders/db.md` (D-AS-12). The section uses the generic blocks as they are:
B-HEADER, B-TOOLBAR, B-SEARCH, B-FILTER (three inline filters, B-FILTER-35 for the status), B-TABLE, B-ROW, B-PAG, B-BADGE,
B-FORM, B-FIELD, B-AUTO (B-AUTO-12, -13 for the part search), B-SELECT, B-MODAL, B-CONFIRM, B-GUARD, B-TOAST, B-STATE,
B-STOCK-7, -9 (the stepper) and B-STOCK-24 (no place); what the generic blocks lack is below.

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-ORDER-1 | An order's status is a badge with its word, one tone each: Սևագիր grey, Սպասման մեջ yellow, Ակտիվ blue, Pickup purple, Մաքսայինում cyan, Ստացված green, Չեղարկված red; an invoice's status the same three. | 7 tones | = | the way reads at a glance | a state, never pressable (B-BADGE-1) |
| B-ORDER-2 | An order's page offers only what its status allows, in the header: a draft — «Չեղարկել», «Խմբագրել», the main «Ուղարկել սպասման»; waiting — «Չեղարկել», «Խմբագրել», the main «Ակտիվացնել»; active — «Չեղարկել» only; pickup / at customs — «Չեղարկել» disabled (B-ORDER-6); received and cancelled — none; all for `orders.manage`. | 1 main at most | phone: the buttons share the row, then wrap | D-AS-4 | never an action the server would refuse |
| B-ORDER-3 | The steps line (`TSteps`): the six steps of the way, under each passed one who and when (Asia/Yerevan, tabular), the current one marked; a cancelled order stays on the step it was cancelled from, its reason in a danger alert above the page. | 6 / 3 (an invoice) | desktop · tablet across · phone down | the history in one look | never animated (B-NUMBER-1) |
| B-ORDER-4 | «Ակտիվացնել» is a centred short form: the supplier's order number (required, unique per supplier — the refusal names the other order and links it) and the PO contract's file, optional (B-FILE-*); it says that the order stops being editable. | 540 px | = | O4 | never active without the number |
| B-ORDER-5 | «Չեղարկել» is a danger confirm naming the order («Չեղարկե՞լ P-0011-ը»), its consequence and a required reason; «Փակել» focused, «Չեղարկել պատվերը» outlined in danger; an outside press does nothing. | — | = | O6, B-CONFIRM-2 | never without a reason |
| B-ORDER-6 | Once the order is in an invoice the cancel stays in view, disabled, and says why in a tooltip («Չեղարկել չի կարելի․ պատվերն արդեն … ինվոյսում է» — `TTooltip`: hover or focus on a desktop, a press on touch). | `--delay-tooltip` | desktop hover / focus · touch press | D-AS-13 Q1 | never a hidden reason |
| B-ORDER-7 | From «active» the order is read-only: its form's address sends back to its page; only its steps, its files and its cancel change it. | — | = | D-AS-4 | never an edit of a confirmed order |
| B-ORDER-8 | The order's form is a page (`/orders/new`, `/orders/{order}/edit` — dozens of lines, a draft's address): the supplier (empty allowed in a draft) and the scenario; «Ավելացնել պահեստամաս» (B-AUTO-12, -13: a part without its code and one already in the order stay greyed with their reason); the lines with the stepper (B-STOCK-7) and a bordered remove; the foot sticks (B-FORM-9) with the lines and units, «Պահպանել սևագիր» and the main «Ուղարկել սպասման» (a draft) or the main «Պահպանել փոփոխությունները» (waiting). Sending to waiting without the supplier or a line says so on their fields. | ≤ 1040 px | = | O2, O3 | never a line without a code |
| B-ORDER-9 | «Կցել պատվերին» *(added AS-021, D-AS-25 (6), -36 Q2 (a))*: parts are added to an existing order only while it is `draft` or `waiting` — a part's quantity is added to its line, else a new line; the order's row is locked; any other status is refused on `order_id` naming the order and its status («P-0007-ը «Ակտիվ» է․ կցել կարելի է միայն սևագիր կամ սպասման մեջ պատվերին»). The work order's missing (B-EXIT-11) and the general «Մնացած» (B-REMAIN-9) attach through it. | — | = | an active order is read-only (B-ORDER-7) | never a line added to a confirmed order |
| B-INVOICE-1 | «Մուտքագրել ինվոյս» is a wide centred window of two steps, «Ֆայլ» → «Նախադիտում»; the file is read the moment it is chosen; nothing is written until «Հաստատել». *(amended AS-019: xl)* | B-MODAL-2 xl: lg 720 px on «Ֆայլ», its table's width on «Նախադիտում» | = | O7 | never a write from the preview |
| B-INVOICE-2 | While the file is read its row turns a spinner and an unknown-progress bar runs with «Կարդում ենք ֆայլը…». | — | = | B-HTML-PROGRESS-1 | never a fake percentage |
| B-INVOICE-3 | The preview is grouped by the orders the file names (by ORDER NO): each group's number, its status → Pickup, its rows and amount; per row the code, the part, in the file, ordered, the difference (orange when not 0), the price, the amount. | — | phone: record rows | the person checks order by order | — |
| B-INVOICE-4 | Above the groups four tiles: the orders that move, the rows taken (green), the rows ignored, the amount; the main button names its effect («Հաստատել · 2 պատվեր → Pickup»). | 4 tiles (2 × 2 on a phone) | as said | PX-24 | — |
| B-INVOICE-5 | A row whose order is not ours or not active, or whose code is not a line of its order, or whose quantity has a fraction for a part counted whole (B-INVOICE-11), is shown muted with its reason (a ban sign) and counts nowhere: no amount, no total — in the preview and on the invoice's page, where such rows come last. | — | = | D-AS-12 *(amended AS-010)* | never a silent drop, never counted |
| B-INVOICE-6 | «Ստացված» stays on the invoice's page: every counted row gets a «Վթարված» stepper (empty = 0, at most the row's quantity, three decimals — a whole number for «հատ», «հավաքածու», B-STOCK-25) *(amended AS-010)*; a wrong number is said under it and the confirm stays off. | 0 … the row | = | the storekeeper walks the list on a tablet | never a damaged quantity above the row's |
| B-INVOICE-7 | A row holding a damaged quantity is tinted red, its «Պահեստ կմտնի» beside it; the sticky foot reads «Պահեստ կմտնի 187 · Վթարված 3» and changes at once. | — | = | the person sees the result before the save | B-NUMBER-1 |
| B-INVOICE-8 | One confirm names the orders that become «Ստացված» and the sum, then one request: the good quantity into the warehouse with no place (B-STOCK-24), the damaged into their own list; afterwards a success alert says what entered and offers «Դասավորել Պահեստում». | — | = | O8, D-AS-6 | never two requests, never stock before the confirm |
| B-INVOICE-9 | The invoice's steps move all its orders at once: Pickup → «Հասել է մաքսային» (`orders.manage`, a confirm naming the orders) → «Ստացված» (`orders.receive`); each step is offered only to its key. | 3 steps | = | D-AS-12 Q1, D-AS-13 Q4 | — |
| B-INVOICE-10 | The invoice's number is prefilled from the file's name and editable; a number already used for the supplier is said on its field before the send and keeps «Հաստատել» off; a refused file is said above everything in the server's words with «Այլ ֆայլ». | — | = | O7's refusals | never a refusal without its next step |
| B-INVOICE-11 | A row whose quantity has a fraction while its line's part is counted whole (D-AS-16) is ignored with that reason («Քանակը պետք է ամբողջ թիվ լինի (հատ) · անտեսվում է») — in the preview and on the invoice's page; it fills nothing, so its line stays remaining. *(added AS-010)* | — | = | the ignored rows' rule (D-AS-12) | never rounded, never counted |
| B-REMAIN-1 | «Մնացած» is outlined in orange with its count in a filled orange badge — «needs a look», never a main action (`TButton variant="attention"`). | — | = | as the warehouse's low-stock count | never filled |
| B-REMAIN-2 | One component in three places: the list's header (every order; disabled at 0), a row of the list and the order's page (that order's; hidden at 0). It counts only the lines of orders already in an invoice. | — | = | before the invoice everything would be «remaining» | — |
| B-REMAIN-3 | An order's «Մնացած» is a read-only window: the part and its code, ordered, in the invoice (green), remaining; reordering is the general list's. *(amended AS-019: its table fits lg)* | lg 720 px | phone: record rows | D-AS-4 | — |
| B-REMAIN-4 | The general «Մնացած» shows one supplier at a time: a select naming each supplier with its count, the first with lines chosen; the window is xl, so every column and «Նոր պատվերում» are seen whole on a screen that has room (B-MODAL-2, D-AS-34). *(amended AS-019)* | — | = | D-AS-13 Q2 (a) | never a new order of two suppliers |
| B-REMAIN-5 | A line is picked by its checkbox (the heading's picks all); a picked row is tinted; its stepper proposes the remaining quantity and is off while the line is not picked. | — | = | the common case in one press | — |
| B-REMAIN-6 | The foot reads «Նշված է 2 տող · 3 միավոր»; «Ստեղծել նոր պատվեր» stays off until a line is picked with a quantity above 0; a picked window is dirty (B-GUARD-2). | — | = | — | — |
| B-REMAIN-7 | «Ստեղծել նոր պատվեր» makes a draft of that supplier with the picked lines (one part once) and opens it; the picked lines leave the list; a refusal stays on its line. | — | = | O10 | — |
| B-REMAIN-8 | A carried line (its remaining taken into a new order) returns to «Մնացած» when its new order's line is removed or that order is cancelled; it is filled again only by what its own invoice confirmed. *(added AS-010 — AS-008's rule, D-AS-17)* | — | = | O10; nothing ordered is lost | never a line neither remaining nor carried |
| B-REMAIN-9 | The general «Մնացած» also offers **«Կցել պատվերին»** *(added AS-021, D-AS-25 (6))*: the picked lines of one supplier go into an order of that supplier in `draft` or `waiting` (B-ORDER-9; another supplier's order is refused naming it), each picked line filled with `carried_to_line_id` → the order's line, as a new order's are (B-REMAIN-7); B-REMAIN-8 applies to it. The order's page opens next. **The screen** *(amended AS-023)*: under the list a select «Պատվեր՝ կցելու համար» of that supplier's drafts and waiting orders («P-0009 · Սևագիր · 3 տող», B-EXIT-17; «… չկա» else) and, beside the main «Ստեղծել նոր պատվեր», a bordered «Կցել P-0009-ին» with the same picks. | — | = | O10 | never a remaining line in two orders |
| B-FILE-1 | A file's field (`TFileDrop`): a dashed area with its words and a bordered «Ընտրել ֆայլ»; a drop on a desktop or a tablet, the button everywhere. | — | = | no gesture is the only way (B-ROWACT-9) | — |
| B-FILE-2 | A chosen file becomes its row — the name (mono, wrapping), the size — and the page's end: a bordered ✕, «Այլ ֆայլ» or a spinner while it is read. | — | = | the person sees what will be sent | — |
| B-FILE-3 | The accepted types are a hint to the browser; the server checks the type and the size and its refusal stands under the field. | — | = | G-UX-05 | — |
| B-FILE-4 | `block`: the large centred area of a window whose first step is the file (the invoice); else one line (the PO contract). | — | = | — | — |
| B-FILE-5 | A file dragged over the area tints it in the primary colour. | `--motion-fast` | desktop · tablet | — | colour only |
| B-FILE-6 | The same file chosen again is a new choice (it is read again). | — | = | a fixed file keeps its name | — |
| B-FILE-7 | Where a window holds several file fields, each is named (`name`): its «Ընտրել ֆայլ» and ✕ say whose file to a screen reader, and its refusal is tied to them (`aria-describedby`). *(added AS-017)* | — | = | three identical «Ընտրել ֆայլ» say nothing | — |

### Հաճախորդներ / Տեխսպասարկում — B-CLIENT, B-CAR, B-SERVICE, B-WORK *(added AS-020)*

The scenarios are `program/analysis/clients-service/scenarios.md` (C1–C6, S1–S9, D-AS-36, -37), the database
`program/analysis/clients-service/db.md` (D-AS-30, -32), the design D-AS-41. AS-020 writes what is allowed, refused,
counted and kept (D-AS-17); the screens' own rules (the list, the panels, the steps line, the badges) came with AS-022
(B-CLIENT-11…13, B-CAR-9…11, B-SERVICE-5, B-WORK-17…22), the warehouse's answer, «Հանձնել» and the sale with AS-021. Every refusal stands on the field the person acted on, in words
they can act on (G-UX-05), HY and EN.

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-CLIENT-1 | A client is a person or a company (`kind`); a client may have no car — one who buys parts and never brought a car. | 2 kinds | = | D-AS-23, D-AS-30 | — |
| B-CLIENT-2 | The name is required and kept clean (outer spaces cut, inner runs made one); the e-mail is optional, checked and kept in lower case; the note is free text. | name ≤ 255, note ≤ 2000 | = | C2 | — |
| B-CLIENT-3 | The ՀՎՀՀ belongs to a company only: 8 digits, unique over the clients; a person's sent ՀՎՀՀ is dropped, never kept hidden. | 8 digits | = | C2 | never a person's tax number |
| B-CLIENT-4 | A client has 1–10 phones, the first the main one. A phone is stored as `+` and its digits: an Armenian number written with 0, 374, +374, 00374 or as its 8 digits is one number (`+37491234567`), shown `+374 91 23 45 67`; a foreign one is written with its `+` or 00 (8–15 digits). A text that is no phone, or one phone twice in the form, is refused on that phone's field; any 3 typed digits find it in a search («091» finds every +37491…; a leading 0, 374 or +374 is dropped before the match). | 1–10 phones | = | D-AS-30 Q4 | never two clients with one phone |
| B-CLIENT-5 | A value another record holds — a phone, a ՀՎՀՀ, a VIN — is refused on its field naming the holder; the page's `flash` carries the holder's link (`{type: 'refused', field, message, link: {kind: 'client' \| 'car', id, label}}`), drawn beside the words. | — | = | D-AS-30 | never a bare «already taken» |
| B-CLIENT-6 | Two people saving one phone, ՀՎՀՀ or VIN at once: the database's unique index refuses the second; the refusal names the holder (B-CLIENT-5) or says it was saved meanwhile. | — | = | the check and the write are apart | never a 500 |
| B-CLIENT-7 | A new client may bring its first car in the same form (C2, `car.*`), saved in one transaction; the answer's `flash` carries the new client's `id` and its car's `car_id`, so a form that opened it in place (S2) picks both. | — | = | C2, S2 | never a client without the car it was sent with |
| B-CLIENT-8 | A client is archived only while none of its work orders is open (the refusal names them) and restored at any time; an archived client is never offered in a picker (S2, C5) and refused as a work order's client, a car's new owner or a new car's owner. Never deleted. | — | = | C3, their history stays | — |
| B-CLIENT-9 | The list (C1): newest first, 25 a page; one search over the name, a phone (its digits), a plate or a VIN (letters and digits); filters person / company, with / without a car, archived (the archived alone; else hidden). A row: the main phone, the plates, the last visit (the last work order's date), the open work orders' count. | 25 | = | C1 | — |
| B-CLIENT-10 | The client's page (C3): the phones (`phone` stored — the `tel:` link — and `display`), the cars each with its last visit, every work order newest first with its status and total, the open count that decides the archive; «Գնումներ» (`purchases`): every sale and return of the client, newest first, with their numbers and totals (B-SALE-3). *(amended AS-021)* | — | = | C3 | — |
| B-CAR-1 | A car belongs to one client at a time, added only to a client that is not archived. | — | = | D-AS-23 | — |
| B-CAR-2 | The model is the warehouse's (make → model), required. The VIN is optional, 17 letters and digits without I, O, Q, kept in upper case without spaces or dashes; the plate is kept clean in upper case («35 OS 350») and searched by its letters and digits; the year from 1900 to this year (the refusal names this year); the mileage in whole km from 0. | VIN 17, year ≥ 1900 | = | C4 | never a year in the future |
| B-CAR-3 | The VIN is unique when given — refused naming the car's owner, with the car's link (B-CLIENT-5); cars without a VIN are many. | — | = | C4, an old car may have none | — |
| B-CAR-4 | The car's mileage is the last known: a work order's arrival raises it (B-WORK-3), nothing lowers it by itself. | — | = | db.md § 1 | — |
| B-CAR-5 | The car's edit may correct the mileage, never below the highest arrival mileage of its work orders not cancelled (the refusal names it). | — | = | the service book stays true | — |
| B-CAR-6 | «Փոխել տիրոջը» moves the car to another client that is not archived, refused while a work order of the car is open; it writes the history line (who, when, from → to), never edited; the car's work orders stay with the car and keep the client who brought it then. | — | = | C5 | never a car's history lost |
| B-CAR-7 | The car's page (C6): its owner, the past owners newest first, its work orders by date with the mileage and the total at each. The owner picker's options (`clientOptions`) are read on a partial reload with `?client_q=` — on C6 and on C3, whose car rows open C5 too *(amended AS-022)*: at most 10, the archived left out (B-CLIENT-8). | 10 | = | C6, no JSON API | — |
| B-CAR-8 | A make whose models a client's car has is never forgotten (`as:forget-make` refuses, B-PARTS-13); a part a work order asked for is never deleted, only archived (B-PARTS-12 names the work order). | — | = | the service book keeps its model and parts | — |
| B-SERVICE-1 | The services library: groups (names HY / EN, their order) and works (a group, names HY / EN, a default price in whole drams from 0); `db:seed` gives a start to an empty library only, so it never overwrites nor duplicates what the owner changed. | price ≥ 0 | = | S9, D-AS-24 (3) | — |
| B-SERVICE-2 | A group's Armenian name is unique ignoring case; a work's Armenian name is unique in its group ignoring case and spaces — an archived one is named with «restore it». | — | = | one work, one line | — |
| B-SERVICE-3 | A work order copies the work's name and price when the work is added: a later change of the library's price or name never changes a work order. An archived work is not offered in S3 and refused when sent; S9's window shows it marked; never deleted. | — | = | S9 | — |
| B-SERVICE-4 | Only `services.manage` changes the library; S3 adds a library's work with `service.manage`. | — | = | db.md § 6 | — |
| B-WORK-1 | A work order's number is `T-0001` …, given from a sequence in its create's transaction: never reused, distinct under parallel creates; a refused create takes none. | 4 digits and more | = | D-AS-30 Q1 | never a repeated number |
| B-WORK-2 | A new work order needs a client that is not archived and one of that client's cars; the complaint is optional free text; it starts `accepted` with its history line (— → Ընդունված, who, when). | complaint ≤ 2000 | = | S2 | — |
| B-WORK-3 | The arrival mileage is at least the car's last (the refusal names it: «… վերջին վազքից՝ 12 400 կմ»); the car's mileage becomes it in the same transaction. | whole km | = | S2 | never a mileage that goes back |
| B-WORK-4 | The statuses, in their words: Ընդունված (`accepted`), Աշխատանքում (`in_work`), Պատրաստ (`ready`), Հանձնված (`handed_over`), Չեղարկված (`cancelled`); the first three are open. | 5 | = | db.md § 3 | — |
| B-WORK-5 | A work from the library copies its Armenian name and its price (another price may be given at adding); a typed work needs its name and its price in whole drams. | price ≥ 0 | = | S3 | — |
| B-WORK-6 | A work's name, price and note change, and the work is removed, only while the order is open. | — | = | S3 | — |
| B-WORK-7 | A part of a work order is a request to the warehouse: a part of the library, not archived, with its main code (a part without one is refused naming it); a quantity above 0 with three decimals at most, whole for «հատ», «հավաքածու» (D-AS-16); the price prefilled from the part's sale price, editable; it stands `requested` («Սպասում է պահեստին»). The same part waiting twice in one order is refused («change that line's quantity»). | qty > 0 | = | S4, D-AS-24 | never a fraction of a whole unit |
| B-WORK-8 | A waiting request changes its quantity and price and may be removed; once the warehouse answered (AS-021) its quantity and its line stay — only its price changes while the order is open — and more of the part is a new request. | — | = | S4, the reserved parts stay true | — |
| B-WORK-9 | The steps go one at a time, `accepted` → `in_work` → `ready`, each a history line (who, when); a skip, a step back or a step to `handed_over` by this route is refused naming both statuses — «Հանձնել» is the sale's (B-EXIT-8). | — | = | S5 | — |
| B-WORK-10 | «Չեղարկել» from an open status only, the reason required and kept; its history line says from which status. | reason ≤ 1000 | = | S7 | never a cancel without its reason |
| B-WORK-11 | The total = Σ works' price + Σ parts' issued quantity × price, each part line rounded half up to a dram; a waiting request counts nothing. An answered line's missing = asked − issued, kept after the order closes with its order link (AS-021). | whole drams | = | db.md § 3, D-AS-25 (6) | never a float |
| B-WORK-12 | A work order `handed_over` or `cancelled` is read-only: a work, a part, a step or a cancel is refused on the field the person acted on, naming the order and its status («T-0004-ը «Չեղարկված» է․ այլևս չի փոխվում»); its page says `is_open: false`. | — | = | db.md § 3 | never an edit after closing |
| B-WORK-13 | Every write of a work order runs in one transaction with its row locked and its status read again under the lock. | — | = | two people on one order | — |
| B-WORK-14 | The list (S1): open ones first, then newest, 25 a page; filters status and the parts' state («Սպասում է պահեստին» — a request not answered, of an open order (one left at the handover is history, B-EXIT-10 — *amended AS-021*); «Պակաս կա» — a line answered with less than asked); one search over the number, the client's name, a phone (its digits), a plate or a VIN. A row: the client, the car (make, model, plate), the status, the total, the two parts' flags. | 25 | = | S1 | — |
| B-WORK-15 | S2's client picker (`clientOptions`, on `/service/new` — *amended AS-022*) is read on a partial reload with `?client_q=`: at most 10 clients, not archived, each with its main phone and its cars; «+ Նոր հաճախորդ» / «+ Նոր մեքենա» answer the new ids in `flash` (B-CLIENT-7). | 10 | = | S2, no JSON API | — |
| B-WORK-16 | A cancel fires `WorkOrderCancelled` inside its transaction: the warehouse's reservations of the order are released there by themselves (AS-021, D-AS-30 Q2 (a)); a failed release cancels nothing. | — | = | S7 | never a reservation left on a cancelled order |
| B-CLIENT-11 | **C1's screen** *(added AS-022, D-AS-41)*: «Նոր հաճախորդ» the main action; the search and two filters — the kind, the car — each option with its count (`counts`), in the URL (`useListQuery`); «Ակտիվ / Արխիվ N» a segmented choice beside them (active by default, no chip, `archived=1` in the URL — B-FILTER-10). A row: the name with a company's badge (its ՀՎՀՀ under it on a desktop), the main phone, the plates as chips (`TPlate`) or «Մեքենա չկա», the last visit, the open work orders' count — its own link to the client's «Տեխսպասարկում» tab (B-ROW-4). The search's hit is marked in the name, the phone and a plate. | desktop 5 columns · tablet 3 · phone record rows | as said | C1 | never the archived mixed with the active |
| B-CLIENT-12 | **C2's panel** *(added AS-022)*: a side panel (35 rem) — person / company a segmented choice, the name (its label and example follow the kind), a company's ՀՎՀՀ, the phones (the first marked «Հիմնական» once there are two, each with a bordered remove, «Ավելացնել հեռախոս» up to 10), e-mail, a note; a new client's first car behind a switch (on when S2 opened it). A refusal stands on its field; a value another client holds adds «Բացել →» to the holder under the field (B-CLIENT-5). «Խմբագրել» opens the same panel with the client's values (no car). A save closes it with its toast: from C1 the client's page opens; from S2 or C5 the new client comes back picked (C5's window closes before the panel opens and comes back after — B-MODAL-10). | 35 rem | phone full screen | C2 | never a window over a window |
| B-CLIENT-13 | **C3's screen** *(added AS-022)*: the header — the name with its badges, «Արխիվացնել» (disabled while a work order is open, its reason in the tooltip — on a phone a line under the header) or «Վերականգնել», «Խմբագրել», the main «Նոր տեխսպասարկում» (S2 with the client and its first car); a phone keeps the main one and folds the others into «⋯». Archiving asks a confirm that names the client and says what stays; restoring acts at once. Three tabs — Մեքենաներ · Տեխսպասարկում · Գնումներ — each with its count, the word and the count never touching (G-UX-30), in the URL (`?tab=`, B-TABS-3); a phone picks them in a select («Մեքենաներ · 3»). The cars: a row opens the car, «Փոխել տիրոջը» its one inline action (B-ROWACT-1). «Գնումներ»: the sales and returns newest first (S- / R-, a sale's work order or «Ուղղակի վաճառք», a return's sale, the amount — a return's with «−»), each number a link to its sale's window (a return's to its sale — B-EXIT-16, *amended AS-023*). The side card: the phones as `tel:` links, the e-mail, the ՀՎՀՀ, the open work orders as links, the note. | 3 tabs | desktop two columns, the side first below | C3 | never a tab's count against the next tab's word |
| B-CAR-9 | **C4's window** *(added AS-022)*: lg, the owner named over the fields; the make → its models (the warehouse's), the year, the plate and the VIN in the monospace face, the VIN's counter «12 / 17», the mileage with «կմ», a note; two columns, one on a phone (B-FORM-2). A VIN another car holds adds «Բացել →» to that car under the field (B-CAR-3). | lg | = | C4 | — |
| B-CAR-10 | **C5's window** *(added AS-022)*: md — the car with its plate and its owner now; the new owner searched by name, phone or plate (the owner now left out), picked in the list (a row tints, the chosen one shows its check), «+ Նոր հաճախորդ «…»» last (B-CLIENT-12); the main button names the new owner («Նոր տերը՝ …»), disabled until one is chosen; the note that the service book stays with the car. A refusal (an open work order, B-CAR-6) stands under the search. | md | = | C5 | — |
| B-CAR-11 | **C6's screen** *(added AS-022)*: the header — the make and model, the plate beside the title, the year and VIN under it; «Փոխել տիրոջը», «Խմբագրել», the main «Նոր տեխսպասարկում» (S2 with the owner and this car); a phone folds the two into «⋯». The service book: every work order with its date, mileage, works (a desktop column), status and total, «N այց» in its head; a row opens it. The side: the car's data, the owners — the owner now («Այժմյան տեր», since the last change) and the past ones with their periods — and the note that the history stays with the car. | — | desktop two columns, the side first below | C6 | — |
| B-SERVICE-5 | **S9's window** *(added AS-022, G-UX-28)*: xl (as wide as its table — B-MODAL-2); a search over the works and their groups (in the window), «Նոր խումբ» and «Նոր աշխատանք» (its row first, its group chosen in it). Each group a heading row with its count and a bordered «Վերանվանել»; each work its name, price, «Օգտագործված» (in how many work orders) and two actions — «Խմբագրել» (the row becomes the names HY / EN and the price in place) and «Արխիվացնել» / «Վերականգնել» (an archived row muted with its badge). One row is edited at a time; a refusal stands on its field; a saved row lights (B-FEEDBACK-1). A phone shows each group as a list. Opened from S1's header and S8's works (`services.manage`). | xl | phone: lists | S9 | never two rows edited at once |
| B-WORK-17 | **S1's screen** *(added AS-022)*: «Ծառայությունների ցանկ» (S9) and the main «Նոր տեխսպասարկում» (S2's page); a phone folds the first into «⋯». The status filter's options are its badges, the parts' filter «Սպասում է պահեստին» (yellow) and «Պակաս կա» (orange) — each with its count (`counts`, B-FILTER-35). A row: the number, the client, the car (model and plate), the status with the parts' flags beside it, the total («—» for a cancelled one), the date; the line under the bar says the order («Նախ բացերը, հետո՝ նորերը»). | desktop 6 columns · tablet 4 · phone record rows | as said | S1 | — |
| B-WORK-18 | **S2's page** *(added AS-022)*: `/service/new` (`service.manage`) — a page with its sticky foot; `?client=` (and `?car=`) pick them (from C3, C6, or after a client or a car made in place), an archived client never. The client searched by name, phone, plate or VIN in a list under the field (the hit marked, the cars' plates on the right), «+ Նոր հաճախորդ «…»» last; a picked client shows with «Փոխել». Its cars as tiles (one chosen; a client with one car has it chosen), «+ Նոր մեքենա» (C4 in place). The mileage with the last one under it; the complaint. «Ընդունել մեքենան» refuses on the field: no client, no car, no mileage (in the page), a mileage below the last (the server — B-WORK-3); the new work order's page opens with its toast. Leaving with something typed asks the guard (B-GUARD-3). | 3 tiles a row · 2 tablet · 1 phone | as said | S2 | Enter in the search never accepts the car (B-FIELD-6) |
| B-WORK-19 | **S8's screen** *(added AS-022)*: the header — the number, its status and the plate beside it, the client and the car under it; while open «Չեղարկել» (outlined in danger, S7), «Տպել» disabled «Շուտով» (D-AS-36 Q3) and one main step: «Սկսել աշխատանքը» → «Պատրաստ է» → «Հանձնել» (S5's window — B-WORK-23, *amended AS-023*); a phone keeps the main one and folds the others into «⋯». A cancelled order shows its reason, who and when, and whether parts went back; a handed-over one its sale (B-EXIT-8), its number a link to the sale's window (B-EXIT-16), or that nothing was issued. Then the data across the width, the steps with who and when (vertical on a phone), the works (B-WORK-20), the parts (B-WORK-21), the totals with up to three notes of what is left out of the bill (a waiting request, a line issued in part — B-WORK-11). Once closed nothing in it is editable (B-WORK-12). | — | = | S8 | never two main actions |
| B-WORK-20 | **S3's works** *(added AS-022)*: «Ավելացնել աշխատանք» searches the active works by name or group as the person types (the list under the field, grouped, each with its price; one already in the order greyed «արդեն կա»); the last row adds the typed text as a work of its own at 0 ֏, its price filled in the row. A line's price is edited in place: digits only (B-FIELD-8), it commits when the field is left or Enter is pressed and the value changed, never per key; the library's price stands under it when they differ; a bordered remove. The footer sums the works. | — | = | S3 | never a request per key |
| B-WORK-21 | **S4's parts** *(added AS-022)*: «Պահանջել պահեստամաս» is the orders' part search (`/warehouse/lookup/parts`, «Վերջինները» for an empty field — B-AUTO-2) with the parts that fit the car first; each row its code (or «Կոդ չկա»), old code, models, what is free (red at 0) and the price; a part without its code and one already waiting in the order are greyed with their reason (B-AUTO-12). A pick asks 1 at the sale price. A person without `warehouse.view` sees why the search is not there (AS-020 decision 10). A waiting line has the one-row stepper (B-STOCK-26) — its presses send the last value once, `SEARCH_DEBOUNCE` after the last — and a bordered remove; every line's price is edited in place while open (B-WORK-20). The columns: asked, issued, missing (orange), the state's badge — Սպասում է պահեստին (yellow), Տրված (green), Մասամբ տրված · պակաս N (orange), Չկա (red), Պատվիրված + the order's number (cyan, a link with `orders.view`), Չպատասխանված · դուրս մնաց and Վերադարձվեց դարակ (grey, the row muted) — price, amount (only the issued). «Պատվիրել պակասը» (outlined in orange, its count in a filled badge) stands for `orders.manage` when a line is missing and opens S6 (B-WORK-24, *amended AS-023*). | — | desktop a table · tablet / phone record rows | S4 | never more than one request in flight per line |
| B-WORK-22 | **S7's window** *(added AS-022)*: a destructive confirm (B-CONFIRM-2…7) — «Չեղարկե՞լ T-…», the client and the car, what comes back (the reserved parts to their shelves, the waiting requests withdrawn — B-EXIT-9), the reason required on its field; «Փակել» focused, «Չեղարկել T-…» outlined in danger. | md | = | S7 | never a cancel without its reason |
| B-WORK-23 | **S5's window** *(added AS-023)*: md, a risky step's confirm (no outside close; nothing closes it while it runs — B-CONFIRM-7): «Հանձնե՞լ T-0016-ը», «… մեքենան վերադարձվում է տիրոջը՝ …»; the bill — the works and each issued line with its amount, the total; a warning «Հաշվի մեջ չի մտնի» naming a request never answered (B-EXIT-10) and a missing part already ordered (with its order); what happens next (the issued parts become a sale, a return starts from it — or no sale when nothing was issued). «Փակել» focused, the main «Հանձնել · 34 000 ֏». Its toast names the sale with «Բացել վաճառքը» (B-TOAST-10, B-EXIT-16). | md | = | S5, D-AS-37 Q1 | never a handover that hides what is left out |
| B-WORK-24 | **S6's window** *(added AS-023)*: two steps on one window (`TSteps`, B-MODAL-11). 1 «Տողեր և քանակ» (lg): each missing line not ordered — its checkbox (picked at first), asked · issued · missing (orange), the stepper of how many to order (the missing at first; another number allowed — B-EXIT-11), a line not picked muted with its stepper off; the foot «Ընտրված է 1-ը 2-ից»; «Հաջորդը» off while none is picked or a quantity is wrong. 2 «Որտեղ պատվիրել» (md): what is ordered in one line; two tiles — «Կցել պատվերին» (the orders of B-EXIT-17, one picked, its check) or «Նոր սևագիր» (no supplier yet — chosen on the order's page; the design's supplier select left out: the server makes the draft without one, B-EXIT-12); «Հետ», the main «Ավելացնել P-0009-ին» / «Ստեղծել սևագիր». A refusal of a line goes back to step 1 on it. Its toast names the order with «Բացել». | lg → md | phone record rows | S6 | never one missing ordered twice |

### Պահեստ → «Ելք» — B-EXIT, B-SALE, B-RETURN, B-WRITEOFF *(added AS-021)*

The scenarios are `program/analysis/clients-service/scenarios.md` W1–W5, S5, S6, S7 (D-AS-24 (4), -25 (6)–(8), -30, -32,
-36, -37), the database `program/analysis/clients-service/db.md` § 4. AS-021 writes what is allowed, refused, counted and
kept (D-AS-17); the screens («Ելք»'s tabs and windows, «Հանձնել»'s confirm, «Պատվիրել պակասը») and their own rules come with
AS-023. Every refusal stands on the field the person acted on, in words they can act on (G-UX-05), HY and EN; every write
runs in one transaction with its rows locked.

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-EXIT-1 | «Ելք» is a block of the warehouse (`/warehouse/exit`, `warehouse.exit`) with three tabs (`?tab=`): Հարցումներ (`requests`), Վաճառք (`sales`: every sale and return in one list, newest first, a return written in its sale's second above it — the `feed` *(amended AS-023)*), Դուրսգրում (`write-offs`: the write-offs and the orders' damaged items still to write off). Each list is newest first (the requests oldest first), 25 a page. | 25 | = | W1 | — |
| B-EXIT-2 | The warehouse's nav item shows the count of open requests (B-EXIT-10) — the shared `exitRequests`, given only to a person holding `warehouse.exit` (else null); it falls as the requests are answered. | — | = | D-AS-37 Q4 | never a count to one who cannot answer |
| B-EXIT-3 | Accepting a request **reserves** what it gives (`stock_reservations`): the quantity stays on its shelf, the stock does not change, nobody else takes it (B-STOCK-27); a reservation is open while it exists — the handover turns it into a sale line (B-EXIT-8), a cancel releases it (B-EXIT-9). | — | = | D-AS-24 (1) | never the stock down before «Հանձնել» |
| B-EXIT-4 | An answer locks the work order, then its line, then the stock rows by id, and reads each place's free quantity under the lock: two answers racing for one place — the second waits and is refused naming what is free; never more held than lies there. | — | = | two people answering at once | never a reservation above the stock |
| B-EXIT-5 | A request in the list: its work order (number, client), the car (make, model, plate), the part, the quantity asked, the price, the part's free total and its places (`stock_id`, the place, the quantity, the free one) **the fullest first** — the answer is prefilled from the fullest. | — | = | W2 | — |
| B-EXIT-6 | The answer (W2): from one or more places, each above 0 (whole for «հատ», «հավաքածու» — D-AS-16), at most that place's free quantity («A-01-01-ում ազատ է միայն 1 հատ»), a place once; together at most the quantity asked; a place of another part refused. **In full or in part**; no place at all is «Չկա» — answered with 0. The line turns `answered` with `issued_quantity` the sum; its missing = asked − issued (B-WORK-11). | qty > 0 | = | D-AS-25 (6) | never more than asked |
| B-EXIT-7 | A request is answered once («Այս հարցմանն արդեն պատասխանել են»), and only while its work order is open («T-0004-ը «Չեղարկված» է․ նրա հարցումներին այլևս չի պատասխանվում»); more of the part is a new request (B-WORK-8). | — | = | — | — |
| B-EXIT-8 | «Հանձնել» (S5, `service.manage`) from `ready` only («… հանձնել կարելի է միայն «Պատրաստ»-ից»), in one transaction: every reservation of the order becomes a line of **one sale** of the order's client (`S-…`, B-SALE-1) at its line's price — the line's amount rounded once (B-WORK-11) and split over its places, so the sale equals the order to the dram; the stock goes down by it, the reservations close; a place brought to 0 is removed (B-STOCK-10 — the sale line then keeps no place); the order turns `handed_over` with its time and history line. Nothing issued — no sale. A refusal leaves nothing changed. The answer's `flash` carries `sale` (`{id, number, total}` or null) and `dropped`. | — | = | D-AS-24 (1) | never a sale without its stock down, never one twice |
| B-EXIT-9 | A cancel (S7) releases the order's reservations by themselves in its transaction (B-WORK-16): the parts are free on their shelves; the lines keep what was issued as history. | — | = | D-AS-30 Q2 (a) | — |
| B-EXIT-10 | A request the warehouse has not answered at «Հանձնել» is **named in the answer** («Հանձնված է առանց պահեստի պատասխանը չստացած մասերի՝ Լամպ») and left out of the sale; its line stays `requested` with 0 issued, as history — it is no longer a request: not in the list, not in the count, not in S1's «Սպասում է պահեստին». | — | = | D-AS-37 Q1 | never a closed order waiting for the warehouse |
| B-EXIT-11 | «Պատվիրել պակասը» (S6) makes or changes an order, so it is `orders.manage`'s: while the work order is open («… պակասն այլևս չի պատվիրվում» after); the person picks **which** lines (a line with missing above 0 — «… պակաս չկա» else) and **how many** (above 0, whole for «հատ», «հավաքածու»; it may differ from the missing); a line already ordered in an order not cancelled is refused naming it («… արդեն պատվիրված է՝ P-0007»). | — | = | D-AS-25 (6) | never one missing ordered twice |
| B-EXIT-12 | Without an order the picked lines make **a new draft** (O2: no supplier yet, a part once — two lines of one part added); with `order_id` they are **attached** to it (B-ORDER-9). Each picked line keeps its link (`order_line_id`), shown on S8 with the order's number; after «Հանձնել» the missing and their links stay. The answer's `flash` carries `order` (`{id, number}`). | — | = | S6 | — |
| B-EXIT-13 | S6 locks the work order, then the order it attaches to, then the lines — the order's cancel locks the order before the lines it frees, so the two never deadlock. | — | = | AS-020's lesson | never a deadlock as a 500 |
| B-EXIT-14 | An order cancelled gives its work-order lines back: their `order_line_id` cleared, their missing orderable again; a line removed from a draft does the same. | — | = | B-REMAIN-8's rule for the work orders | never a missing tied to a cancelled order |
| B-EXIT-15 | **The frame's tabs** *(added AS-023)*: «Ելք» is the fourth tab of the warehouse's frame (B-TABS-1), shown to `warehouse.exit` with the requests waiting in orange; the other three show to `warehouse.view` only, and the page sends `lowStockCount` only to them (null else). | — | = | W1, the design | never a tab to one without its key |
| B-EXIT-16 | **The sale's link** *(added AS-023)*: a sale is opened by `/warehouse/exit?tab=sales&sale={id}` — the page then gives `sale` on arrival and opens its window (B-EXIT-20). S8's sale, C3's «Գնումներ», a part's movements (B-EXIT-22) and the toasts after «Հանձնել» / a sale / a return link there, for one who holds `warehouse.exit` (else the number is plain text). | — | = | one window for a sale, every way leads to it | never a second sale window of a page's own |
| B-EXIT-17 | **The orders to attach to** *(added AS-023, B-ORDER-9)*: S8 reads them on a partial reload (`openOrders`); the general «Մնացած»'s answer carries them (`remaining.orders`) — `draft` or `waiting`, newest first, at most 50, each with its status, supplier and lines' count. | 50 | = | S6, O10 | — |
| B-EXIT-18 | **W1's screen** *(added AS-023, D-AS-41)*: the warehouse's header with «Դուրս գրել» and the main «Նոր վաճառք» (a phone folds the first into «⋯»); three tabs in the URL — Հարցումներ (its count in a filled orange badge, apart from its word — G-UX-30) · Վաճառք · Դուրսգրում (`TTabs`; a select on a phone). Հարցումներ: «Հինը՝ վերևում…»; a row — the work order with when it asked (the plate under it below a desktop), the car (a desktop column), the part with its code, asked, the free total (orange when short, red at 0), «Պատասխանել» (W2); none — «Չպատասխանված հարցում չկա». Վաճառք: a row — the number with its date, the client, the source (the work order · plate, «Ուղղակի վաճառք», «Վերադարձ S-…»), the amount (a return's «−…» in orange), the state (Վաճառք green, Վերադարձ կա / Վերադարձ orange); a row opens its sale's window (a return its sale's). Դուրսգրում: «Վնասված՝ ինվոյսից» with its count, each item with what is left and «Դուրս գրել» (W5 fixed on it); then the write-offs — the number (`D-` and the id), the part, the place, the quantity, the reason as a badge (Վնասված red, Կորած orange, Ներքին օգտագործում blue, Այլ grey) with its note. | desktop tables · phone record rows | as said | W1 | never a request's count against its tab's word |
| B-EXIT-19 | **W3's window** *(added AS-023)*: xl (its table — B-MODAL-2), a form. The client first, required (D-AS-30): `TAutocomplete` over `clientOptions` (B-WORK-15), «+ Նոր հաճախորդ «…»» last for `clients.manage` — the window closes, C2 opens, the window comes back with what it held and the new client picked (B-MODAL-10; a panel closed without a save brings it back as it was); a picked client is a bordered row with «Փոխել». «Ավելացնել պահեստամաս»: the warehouse's search (a part with nothing free greyed «ազատ չկա» — B-AUTO-12); a pick reads its places (`partPlaces`) and adds a line from the fullest free place not in the sale yet. A line: its place (a select «A-01-03 · ազատ 2 հատ»), the stepper, the price (the sale price prefilled, digits only), the amount, a bordered remove. «Վաճառել» says on their fields what is missing (no client, no line, a place's free quantity, a part with no price) and else replaces the body with the confirm (B-MODAL-11): the client and the lines, «Պահեստամասերը հենց հիմա դուրս են գալիս…», the total; «Հետ», the main «Վաճառել · 46 000 ֏». The server's refusal brings the form back with it on its field. The answer's toast «S-0043-ը պահպանվեց» opens the sale (B-TOAST-10). | xl · phone record rows | as said | W3 | never a sale sent without its confirm |
| B-EXIT-20 | **The sale's window and W4** *(added AS-023)*: lg. The sale: client, source, date, who; its lines (quantity, price, amount, what came back — orange), the total; its returns (number, date, note, «−…»). An outside press closes it. «Վերադարձնել» (`warehouse.exit`; off with «Այս վաճառքից ամեն ինչ վերադարձված է» when nothing may come back) replaces the body with the return (B-MODAL-11), a form: each line «Վաճառվել է 3 հատ · վերադարձվել 1 · 10 000 ֏», its stepper from 0 (at most what may still come back — said on the line), once above 0 «Սարքին / Փչացած» (`TSegmented`) with where it goes («Չդասավորված» or written off — B-RETURN-4, -5); a note; the foot «Վերադարձվում է՝ …»; «Հետ», the main «Ձևակերպել վերադարձը» (off while nothing is picked). Its toast names the return and the sum to give back, with «Բացել վաճառքը». | lg · phone record rows | as said | W4, D-AS-32 | never more back than may come back |
| B-EXIT-21 | **W5's window** *(added AS-023)*: md, `status="danger"` (the stock goes down at once): the part (searched, a part with nothing free greyed; or fixed with «Վնասված է հասել՝ ինվոյս …» from an order's damaged item, its place «Վնասված ժամանածներ»), the place (its free quantity, the fullest first), the quantity (at most the place's free one or what is left of the item — said under the stepper), the reason — four in a `TSegmented` (a select on a phone, where four Armenian words do not fit one track) — and the note (required and said for «Այլ»). «Դուրս գրել · 2 հատ» outlined in danger (B-CONFIRM-4): the window is its own confirm. Its toast names the part and the quantity; the new row lights on «Դուրսգրում» (B-FEEDBACK-1). | md | = | W5 | never a write-off without its reason |
| B-EXIT-22 | **A part's movements** *(added AS-023, W6, B-028)*: the part's page lists its sales, returns and write-offs, newest first, the last 30 (`movements`): the kind as a badge (Վաճառք green, Վերադարձ orange — «· փչացած» when broken, Դուրսգրում red), the number (a sale's, a return's or the write-off's `D-…`) linked to its sale's window or the «Դուրսգրում» tab (B-EXIT-16), the client or the reason, the quantity («−2 հատ», a good return «+1»), who and when. | 30 | desktop a table · phone record rows | the part's history in one place | — |
| B-EXIT-23 | **W2's window** *(added AS-023)*: md, a form: the part with its code; three tiles — the work order with its car, asked, the free total (orange when short); «Որտեղից» — every place holding the part with its free quantity and a stepper from 0, prefilled from the fullest (B-EXIT-5); a place above its free quantity is said under its stepper («A-02-01-ում ազատ է 3 լ․ գրեք 0-ից 3»); the line under them «Տրվում է 3 լ-ը 5 լ-ից · Պակաս՝ 2 լ» (or «Տրվում է ամբողջը»); no place — a warning that «Չկա» leaves all of it missing. «Չկա» (bordered) answers with nothing; the main «Տալ 3 լ» names what it gives, off at 0 or while a place is wrong. Its toast names the work order, the part and what was given; the request leaves the list and the counts fall (B-EXIT-2). | md | = | W2, D-AS-25 (6) | never more than a place's free quantity sent |
| B-SALE-1 | Every sale has a client (D-AS-30) and a number `S-0001` … from a sequence: never reused, distinct under parallel sales; every line is checked before the number is taken, so a refused sale takes none. A work order is sold once. Never edited — a return is its own row. | 4 digits and more | = | D-AS-30 Q1 | never a sale without a client |
| B-SALE-2 | A direct sale (W3): a client not archived (no car needed); 1–100 lines, each a place (a stock row, once), a quantity above 0 (whole for «հատ», «հավաքածու») at most that place's free quantity (B-STOCK-27), a price in whole drams from 0 — empty is the part's sale price, and a part priced 0 needs one typed (0 typed is allowed — «… վաճառքի գին չունի․ գրեք գինը»); amount = quantity × price rounded half up; total = Σ. The stock goes down at once, in one transaction with the rows locked by id; a place brought to 0 is removed. The answer's `flash` carries the sale's `number`. | ≤ 100 lines | = | D-AS-25 (7) | never stock below 0 (B-NEVER-8) |
| B-SALE-3 | A sale's row: its number, the client, its work order (when it has one), the total, who and when; the client's «Գնումներ» (B-CLIENT-10) and the «Վաճառք» tab list them; a part sold or written off is never deleted (B-PARTS-12). | — | = | W6 | — |
| B-RETURN-1 | A return (W4) is of one sale: its lines (a line once), each above 0 (whole for «հատ», «հավաքածու») and at most what was sold less what came back before («Վերադարձնել կարելի է առավելագույնը 1 հատ …»); a line of another sale is refused naming the sale. | — | = | D-AS-32 | never more back than sold |
| B-RETURN-2 | `R-0001` … from a sequence (a refused return takes none), the sale's client, an optional note; each line's amount at the sale line's price, what came back of a line rounded as a whole — its refunds never add up above its amount. Never edited. | — | = | D-AS-32 | — |
| B-RETURN-3 | The sale's row is locked for the return: two returns of one sale never give back more than it sold. | — | = | two people at once | — |
| B-RETURN-4 | A good part goes back to stock **with no place** («Չդասավորված», B-STOCK-24) and is placed from there by a move. | — | = | D-AS-32 | — |
| B-RETURN-5 | A broken part never enters the stock: it is written off at once (`damaged`, no place, its note the return's number) and its return line carries the write-off. | — | = | D-AS-32 | — |
| B-RETURN-6 | The page reads one sale on a partial reload (`?sale=`): its lines with the place, the price, what came back and what may still come back, and its returns. | — | = | W4, no JSON API | — |
| B-WRITEOFF-1 | The reason is one of the fixed list — Վնասված (`damaged`), Կորած (`lost`), Ներքին օգտագործում (`internal_use`), Այլ (`other`); «Այլ» needs a note («… գրեք նշում»). | 4 reasons | = | D-AS-25 (8) | never a free-text reason alone |
| B-WRITEOFF-2 | From a place: a quantity above 0 (whole for «հատ», «հավաքածու») at most its free quantity (B-STOCK-27); the stock goes down at once; a place brought to 0 is removed. | — | = | W5 | never stock below 0 |
| B-WRITEOFF-3 | One source — a place or a damaged item, both refused («Ընտրեք կամ տեղը, կամ …»). An order's damaged item (D-AS-6 (2)) is written off by reference: it never lay in stock, so no stock moves; at most what of it is not written off yet («… մնացել միայն 1 հատ»). The «Դուրսգրում» tab lists the items with something left, each with its invoice — the first 50 and their count (`damagedCount`, «Ցույց է տրված 50-ը 63-ից») *(amended AS-023, B-029)*. | — | = | W5 | — |
| B-WRITEOFF-4 | A write-off's row: the part, the place (none for a damaged item or a broken return, or once its place was emptied), the quantity, the reason, the note, who and when. Never edited. | — | = | W6 | — |

## 16. Architecture — B-ARCH

| Id | Rule | Why | Limit |
|---|---|---|---|
| B-ARCH-1 | A page composes the kit's components and gives them data and states (pending, selected, invalid, dirty, `flash`); the kit owns every behaviour and motion of § 2–14. | one law, carried once | a page never re-implements a kit behaviour |
| B-ARCH-2 | Tabler's own JS and transitions never run beside ours on the same element; the conflicting Tabler transitions are overridden in `motion.css`. | one motion per element | no Bootstrap JS |
| B-ARCH-3 | Who owns which state: the search / filters / sort / page — the URL (`useListQuery`); records and quantities — the server; a form's values — its `useForm`; the phone filter draft — `TFilterBar`; the tree's open branches — the browser (`storageKey`); the layers — `layers.ts`; toasts — `useToasts`; the unsaved question — `useGuard`. | one owner per state | — |
| B-ARCH-4 | Motion is CSS transitions and Vue's `<Transition>` / `<TransitionGroup>`; no animation library. | small, the tokens apply | a new dependency is a STOP |
| B-ARCH-5 | A business state never depends on an animation's state. | B-MOTION-21 | — |
| B-ARCH-6 | A rule changes only by an amendment to this file in the ticket that needs it, named in its report; a new rule takes the next free number of its block, a removed one stays as «withdrawn». | ids stay stable | never renumber |

## 17. The kit map — who carries what

| Kit piece (`resources/js/ui/`) | Carries |
|---|---|
| `motion.css`, `motion.ts` | § 0's tokens; reduced motion (B-MOTION-12); the press, hover and focus looks (B-PRESS-1…3, B-HOVER-1…3, B-FOCUS-1); every `<Transition>` class: `tb-pop`, `tb-modal`, `tb-side`, `tb-sheet`, `tb-toast`, `tb-swap`, `tb-chip`, `tb-row`, `tb-bar`, `tb-branch`, `tb-page-enter`; the success light `tb-flash`; the skeleton pulse |
| `press.ts` — `v-press`, `v-press.tint` | B-PRESS-1…8; registered for pages by the `kit` plugin |
| `digits.ts` — `v-digits` *(added AS-010)* | B-FIELD-8; `QtyStepper`, `QtyModal`, `TSegmentedField`'s input (`PartForm`'s minimum) for a unit counted whole (B-STOCK-25) |
| `navigate.ts` — `pressNavigate`, `afterPress` | B-PRESS-4, -10, B-BASE-5, B-NAV-2 |
| `layers.ts`, `useLayer`, `useOutside` | B-LAYER-1…3, B-BASE-9, -10, B-MODAL-6, -10 (a window over a window is reported in development), B-DRAWER-4 |
| `TModal`, `TConfirmDialog`, `TSidePanel` | B-MODAL-1…14 (B-MODAL-2's sizes in `modalSize.ts`; xl's `tb-modal-fit` and a table's `tb-cell-text` in `app.css` — B-TABLE-12 *(AS-019)*), B-CONFIRM-1…8, B-DRAWER-1…8, B-GUARD-2 (`dirty`); the window head `tb-win-head` in `app.css`, also on `TFilterBar`'s phone sheet — B-MODAL-15 *(AS-013)* |
| `TGuardHost`, `useGuard`, `useUnsavedGuard`, `logic/dirty.ts` | B-GUARD-1…8, B-FORM-8 |
| `TFilterBar`, `useListQuery`, `logic/query.ts` | B-FILTER-1…13, -15…24, -26…30, -32…34, the focus half of B-FILTER-25, B-SEARCH-3…6, -9, -10, B-TOOLBAR-1, -2, -4, -5, B-PAGE-4 |
| `TFilterDropdown`, `TMenu`, `TAutocomplete`, `TMultiSelect` | B-FILTER-4, -5, -11…13, B-ROWACT-6…8, -10, the empty field's heading and «Ոչինչ չի գտնվել» of B-AUTO-2 (`emptyHeading`) *(AS-015)*, B-AUTO-3, -6, -7, -10, the create row's name of B-AUTO-11 (`createLabel`), the item that cannot be picked of B-AUTO-12 (`disabled`, `action`), B-MULTI-3, -5 |
| `TDataTable`, `useFlash` | B-TABLE-3, -5, -9, -11, B-ROW-1, -2, -4, -7…9 (with the page's `motionKeys`), B-STATE-2…4, -6, -7, -11, B-SEARCH-4, -6, -9, B-FEEDBACK-1, -2 |
| `TTree` | B-TREE-1…13, B-PLACES-5 |
| `TTabs`, `TSegmented` | B-TABS-2, -6, -7, -8 |
| `TSegmentedField`, `TInfo` (`logic/info.ts` — `infoShift`) *(added AS-014)* | B-SEGFIELD-1…6, B-ICON-6; `PartForm`'s unit with its minimum and «հավաքածու»'s (i) (B-PARTFORM-1) |
| `TToastHost`, `useToasts` | B-TOAST-1…9 |
| `TSkeleton`, `TEmptyState`, `TErrorState` | B-STATE-4, -5, -10, -11 |
| `TButton`, `TIconButton` | B-BUTTON-1…7, B-ICON-1…3 |
| `AppLayout`, `AccountMenu`, `PageHeader` | B-PAGE-7, -8, B-NAV-1…6; the shell's edge line, bars and popover (B-LAYOUT-1, -2, -4…8, -10, -11) *(AS-012)* |
| `app.css`'s `--space-1…8`, `--page-gutter`; `fit.ts` — `popoverRoom`, `pageGutter`, `backCrumb`, `crumbsFit`; the classes `tb-bar-control`, `tb-bar-panel`, `tb-under-avatar(-sm)`, `tb-crumbs` *(added AS-012)* | B-LAYOUT-1, -3, -6, -9, -11, -12 |
| The warehouse's windows (`resources/js/warehouse/`, built from the kit) | `EntryModal` — B-STOCK-1, -2, -4, -5, -7, -9, -12…15, -17…23, B-AUTO-11, -12, B-PICKER-*; `PriceModal` — B-PRICE-1…8; `CodeModal` — B-CODE-1…8 (`codes.ts` its logic); `QtyModal` — B-STOCK-10, -11, -16; `MoveModal` — B-STOCK-8, -10, -12, -24 *(added AS-006; AS-007: the code; AS-009: from no place)* |
| `TSteps`, `TFileDrop`, `TTooltip`; `TButton variant="attention"`; `TBadge tone="cyan"`; a filter option's `tone`; `TAutocomplete`'s `item` slot *(added AS-009)* | B-ORDER-3, B-INVOICE-9 (the steps line); B-FILE-1…7; B-HOVER-4, B-ORDER-6 (the tooltip); B-REMAIN-1; B-ORDER-1; B-FILTER-35; B-AUTO-13 |
| The orders' section (`resources/js/orders/`, built from the kit; `logic.ts` its logic) *(added AS-009)* | `ImportModal` — B-INVOICE-1…5, -10; `ActivateModal` — B-ORDER-4; `CancelModal` — B-ORDER-5; `RemainingModal` — B-REMAIN-3; `RemainingAllModal` — B-REMAIN-4…7; `RemainingButton` — B-REMAIN-1, -2; `SuppliersModal` — O11 (B-MODAL-10, -11); `StatusBadge` — B-ORDER-1; the pages `Orders/{Index,Form,Show,Invoice}` — B-ORDER-2, -3, -6…8, B-INVOICE-6…9 |
| `TPlate`; `TDataTable`'s `header` slot; `AUTOCOMPLETE_DEBOUNCE`, `SEARCH_DEBOUNCE` from `@/ui`; `TInput`'s `inputmode="tel"` *(added AS-022)* | a car's plate with a search's hit (B-CLIENT-11, B-WORK-17); a titled table card, never a card in a card (B-CARD-5 — C3's cars, the service book) |
| The clients' and the service's section (`resources/js/clients/`, `resources/js/service/`, built from the kit; `clients/logic.ts` its logic) *(added AS-022)* | `ClientPanel` — B-CLIENT-12; `CarFields`, `CarModal` — B-CAR-9; `OwnerModal` — B-CAR-10; `useClientOptions` — B-WORK-15, B-CAR-7 (debounced, the URL kept, latest only — B-AUTO-3, B-BASE-13, B-SEARCH-10); `WorkOrdersTable` — B-CLIENT-13, B-CAR-11; `StatusBadge` — B-WORK-4; `LibraryModal` — B-SERVICE-5; `WorksCard`, `PriceInput` — B-WORK-20; `PartsCard` — B-WORK-21; `CancelModal` — B-WORK-22; the pages `Clients/{Index,Show}`, `Cars/Show`, `Service/{Index,New,Show}` — B-CLIENT-11, -13, B-CAR-11, B-WORK-17…19 |
| `useToasts().withAction` and `TToastHost`'s action button; `TTabs`' `alert` count; `AppLayout`'s nav count (`nav.ts` — `navBadge`) *(added AS-023)* | B-TOAST-10; B-EXIT-18 (G-UX-30); B-NAV-7 |
| The «Ելք» section (`resources/js/exit/`, built from the kit; `logic.ts` its logic, `reload.ts` a prop read on a partial reload) and the work order's windows *(added AS-023)* | `AnswerModal` — B-EXIT-23, -5, -6; `SaleModal` — B-EXIT-19; `SaleViewModal` — B-EXIT-20; `WriteOffModal` — B-EXIT-21; `service/HandOverModal` — B-WORK-23; `service/MissingModal` — B-WORK-24; the pages `Warehouse/Exit` — B-EXIT-15, -16, -18; `Warehouse/Part`'s movements — B-EXIT-22; `orders/RemainingAllModal`'s attach — B-REMAIN-9 |
| **The page's own job** | its route, its props, its data states; naming the objects in confirms (B-CONFIRM-2); `flash` / `motionKeys` after a confirmed change; `dirty` on its windows; `useUnsavedGuard` on its forms (and `release()` after a save); dependent filters (B-FILTER-14); bringing the list's top into view after a filter, a sheet's apply or a page change (B-FILTER-25, -31, B-PAG-3); the focus on a new page and back on its row (B-PAGE-3, B-ROW-6); the bulk bar (B-BULK-*); the sections' blocks (§ 15) built from the kit |

The `/ui` page shows each of these live with its rule ids beside it; no page links to it — it is opened by its address (D-AS-2).

## 18. Layout — B-LAYOUT *(added AS-012)*

Where a block stands and how far apart: the layout audit of 2026-12-12 (`program/design/audits/layout-2026-12-12.md`,
L1–L11, laws 1–11; D-AS-19) made law. Design rule G-UX-26 (`trennity/design/rules.md`) is its one-line form. The values are
§ 0's spacing tokens only.

| Id | Rule | Numbers | Web · tablet · phone | Why | Limit |
|---|---|---|---|---|---|
| B-LAYOUT-1 | **One edge line.** Each width has one page gutter; the top bar's first and last controls, the page header, the page body, the footer, the sidebar's brand and items and the phone / tablet menu's content all start and end on it. Only a tint box or a divider reaches past it, and only out to the screen's (or the sidebar's) edge. | `--page-gutter` 16 / 24 px | phone and tablet 16 · desktop 24; the sidebar keeps its own line at the same gutter | header, body and menu read as one column | never two start lines in one column |
| B-LAYOUT-2 | **Content on the line, tint outside it.** A row with a hover or active tint (a nav item, a menu item, a list row) puts its icon or first text on the edge line; its tint box grows outward by the row's own padding (a negative margin of the same size). | padding = negative margin = `--space-3` | = | the text never jumps between a tinted and a plain row | the tint never pushes the content off the line |
| B-LAYOUT-3 | **One inset per surface.** A block inside a block does not add its own inset again: a field in a panel sits at the panel's inset; a card inside a panel drops its border and padding (PX-18). A panel that only holds a list's bar (its search, filters, a segmented choice) is flat on a phone (`tb-bar-panel`): its controls stand on the edge line. At most two surfaces deep. | — | the bar's panel: a card from 600 px, flat below | the search never starts 30 px in on a 390 px screen | never two insets in a row |
| B-LAYOUT-4 | **One inset per popover.** Every row of a dropdown, menu or popover shares one horizontal inset: its header, its sections, its items, its CTA. | `--space-4` 16 px | = | one popover, one left line | never a row at 12 beside rows at 16 |
| B-LAYOUT-5 | **A popover lines up with its trigger:** end to end (or start to start), never offset. | 0 px | = | it reads as the trigger's own | never a few pixels off |
| B-LAYOUT-6 | **A popover never clips.** Its height is at most the viewport below its top, less the gutter; a taller content scrolls inside a body with a visible edge, and its last action (the account menu's «Ելք») stays as a sticky foot (`popoverRoom`). | ≤ viewport − top − `--page-gutter` | = | the way out is never hidden | never a fixed max height that cuts the last row |
| B-LAYOUT-7 | **One control height per bar.** Every control of a bar (the top bar, a toolbar, a window's foot) has one height; an icon button is square; the brand's link takes the same height. | touch 46 px (B-BASE-2, so a press keeps 44) · fine pointer 40 px | = | a bar reads as one line | never three heights in one bar |
| B-LAYOUT-8 | **The same block at every width.** A block keeps its parts across breakpoints (a nav item keeps its icon); only its arrangement changes. | — | = | the person recognises it | never a part dropped at one width |
| B-LAYOUT-9 | **A spacing scale.** Padding, margin, gap and an inset take only § 0's `--space-1…8`, `--page-gutter`, Tabler's spacing utilities 0–5 and Tabler's own variables; a `calc()` of them where a text lines up under an icon; a 1–2 px hairline (a border's compensation) is not spacing. No inline `px` spacing in a `.vue` file. `law.test.ts` fails on a value off the scale in `app.css` or a `.vue` file's `style`. | 4 · 8 · 12 · 16 · 20 · 24 · 32 · 40 px | = | near values never drift (5 / 6, 10 / 12, 20 / 22 / 24) | never another value |
| B-LAYOUT-10 | **Symmetric bars.** The first and last controls of a bar stand the same distance from their edges (the gutter), and a centred brand is centred on the screen, not between unequal neighbours. | `--page-gutter` | tablet · phone (the top bar) | the bar is balanced | never a brand pushed off centre by a wider neighbour |
| B-LAYOUT-11 | **A breadcrumb never wraps.** It is one line; when even the header's whole row is too short for it, it shows only its parent as a back link («‹ Պահեստ», `backCrumb`). The page header's actions wrap under the title before they squeeze the title's column (the title's column takes its content's width first). | — | = | a path split from its separator reads as two things | never a crumb on two lines; never a title column squeezed by buttons |
| B-LAYOUT-12 | **A text under an avatar or an icon lines up with the text beside it:** its indent is the avatar's size plus the row's gap, written as a `calc()` of the tokens (`tb-under-avatar`, `tb-under-avatar-sm`, a section's kinds). | 40 + 16 · 32 + 8 px | = | one text column per row | never a hand-measured 52 px |
