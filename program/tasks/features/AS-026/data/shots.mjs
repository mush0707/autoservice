// AS-026: the header's demo button and its confirm measured at 1440 / 768 / 390 × light / dark × HY / EN (G-UX-30); shots in HY.
// Run against a copy of the dev database with the demo loaded (`autoservice_as026`, `php artisan serve --port=8026`).
import { createRequire } from 'module'
import fs from 'fs'
const require = createRequire(import.meta.url)
const { chromium } = require('/home/mush/projects/.work/AS-002/node_modules/playwright-core')
const BASE = 'http://127.0.0.1:8026'
const OUT = new URL('.', import.meta.url).pathname
const MODE = process.argv[2] ?? 'views' // views | refused | purge

const MEASURE = () => {
  const out = []
  const vis = (el) => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none' }
  const de = document.documentElement
  if (de.scrollWidth > de.clientWidth + 1) out.push(`page scrolls sideways ${de.scrollWidth} > ${de.clientWidth}`)
  // the top bar's controls: none overlaps another, none wraps, each at least 44 px on touch
  const bar = [...document.querySelectorAll('.tb-sidebar .navbar-toggler, .tb-sidebar .navbar-brand > a, .tb-topbar-end > *, header.navbar .navbar-nav > *')].filter(vis)
  for (let i = 0; i < bar.length; i++) for (let j = i + 1; j < bar.length; j++) {
    const a = bar[i].getBoundingClientRect(), b = bar[j].getBoundingClientRect()
    if (a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1) out.push(`overlap: ${bar[i].className} × ${bar[j].className}`)
  }
  // the skip link is off screen until focused; a small icon button keeps its 44 px by an invisible extension (.tb-hit, B-BASE-2)
  for (const el of document.querySelectorAll('.btn:not(.visually-hidden-focusable)')) {
    if (!vis(el)) continue
    const r = el.getBoundingClientRect()
    const lh = parseFloat(getComputedStyle(el).lineHeight) || 20
    if (el.textContent.trim() && r.height > lh * 2 + 20) out.push(`button wraps: «${el.textContent.trim().slice(0, 40)}» ${Math.round(r.height)}px`)
    if (matchMedia('(pointer: coarse)').matches && !el.classList.contains('tb-hit') && (r.height < 44 || r.width < 44)) out.push(`small target: «${el.textContent.trim().slice(0, 30) || el.getAttribute('aria-label')}» ${Math.round(r.width)}×${Math.round(r.height)}`)
    if (el.textContent.trim() && el.scrollWidth > el.clientWidth + 1) out.push(`button text cut: «${el.textContent.trim().slice(0, 40)}»`)
  }
  const m = document.querySelector('.modal-dialog')
  if (m && vis(m)) { const r = m.getBoundingClientRect(); if (r.right > innerWidth || r.left < 0) out.push('confirm off the screen') }
  for (const el of document.querySelectorAll('.modal-body')) if (vis(el) && el.scrollWidth > el.clientWidth + 1) out.push('confirm scrolls sideways')
  return out
}

const browser = await chromium.launch({ executablePath: '/usr/bin/google-chrome' })
const results = []
const combos = MODE === 'views' ? ['hy', 'en'].flatMap((l) => ['light', 'dark'].flatMap((t) => [1440, 768, 390].map((w) => [l, t, w]))) : [['hy', 'light', 1440], ['hy', 'light', 390]]
for (const [lang, theme, width] of combos) {
  const ctx = await browser.newContext({ viewport: { width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 }, deviceScaleFactor: 1, hasTouch: width < 1100, isMobile: width === 390 })
  await ctx.addInitScript(([l, t]) => { localStorage.setItem('tb.locale', l); localStorage.setItem('tb.theme', t) }, [lang, theme])
  await ctx.addCookies([{ name: 'locale', value: lang, url: BASE }])
  const p = await ctx.newPage()
  await p.goto(BASE + '/login')
  await p.fill('input[type="email"]', 'sos.harutyunyan@hotmail.com')
  await p.fill('input[type="password"]', 'password')
  await Promise.all([p.waitForURL((u) => !u.pathname.startsWith('/login')), p.locator('form button[type="submit"]').click()])
  await p.goto(BASE + '/orders', { waitUntil: 'networkidle' })
  await p.waitForTimeout(300)
  const shot = async (name) => {
    const found = await p.evaluate(MEASURE)
    results.push({ name, lang, theme, width, found })
    if (lang === 'hy' && (theme === 'light' || width !== 768)) await p.screenshot({ path: `${OUT}/${name}-${width}-${theme}.png` })
  }
  const button = p.locator(width < 992 ? '.tb-topbar-end button.btn-outline-danger' : 'header.navbar button.btn-outline-danger')
  if (MODE === 'views') await shot('header')
  await button.click()
  await p.waitForTimeout(400)
  if (MODE === 'views') await shot('confirm')
  if (MODE !== 'views') {
    await p.locator('.modal-footer button.btn-outline-danger').click()
    await p.waitForTimeout(1500)
    console.log(MODE, width, JSON.stringify(await p.evaluate(() => [document.querySelector('.modal [role="alert"]')?.textContent ?? null, document.querySelector('.toast, [role="status"]')?.textContent?.trim() ?? null, !!document.querySelector('button.btn-outline-danger.tb-bar-control')])))
    await shot(MODE === 'refused' ? 'refused' : 'purged')
  }
  await ctx.close()
  if (MODE === 'purge') break
}
await browser.close()
fs.writeFileSync(`${OUT}/measure-${MODE}.json`, JSON.stringify(results, null, 1))
const bad = results.filter((r) => r.found.length)
console.log(`${results.length} measured, ${bad.length} with findings`)
for (const r of bad) console.log(r.name, r.lang, r.theme, r.width, r.found.join(' | '))
