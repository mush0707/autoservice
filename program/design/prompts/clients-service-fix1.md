# Correction 1 to the design «Car service: Clients, work orders and Ելք» (D-AS-39, G-UX-30) — sent into the same thread

The design: https://claude.ai/artifact/ERFUxMZXHrN19RaDdwmJLt. The owner, 2026-12-12, on the client page's tabs
(#page-5071603a2351), where «Մեքենաներ Տեխսպասարկում 4Գնումներ 3» run together: «ուշադիր կլինես որ ինտերֆեյսի
ջարդվածներ չլինեն». Rule G-UX-30.

Copy everything below the line.

---

Correction 1 — nothing may look broken. Rework:

**1. The client page's tabs.** «Մեքենաներ · Տեխսպասարկումներ 4 · Գնումներ 3» run together: the count of one tab touches
the next tab's word. Each tab: its word, a gap, its count as a small badge, then a clear gap before the next tab; the
active tab's surface wraps its word and count whole. When the tabs do not fit the width (a phone), the row scrolls
sideways with a fade at its edge — or becomes a select — never squeezed. Apply the same to every tab row, segmented
control and chip row with counts in the artifact (the «Ելք» tabs, the filters).

**2. Audit every frame for breakage before returning it**, at 1440, 768 and 390, light and dark, Armenian and the long
English labels: no text touching or overlapping another, no word or number cut, no control wrapping inside itself (a
stepper, a button, a badge, a tab), no sideways scroll in a window while the screen has room, the head / body / foot on
one edge line. List what you found and fixed in a short table (frame — what was broken — what it is now).
