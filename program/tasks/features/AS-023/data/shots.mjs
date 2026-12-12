// AS-023: every «Ելք» view measured at 1440 / 768 / 390 × light / dark × HY / EN (D-AS-39, G-UX-30); shots in HY.
import { createRequire } from 'module'
import fs from 'fs'
const require = createRequire(import.meta.url)
const { chromium } = require('/home/mush/projects/.work/AS-002/node_modules/playwright-core')
const BASE = 'http://127.0.0.1:8023'
const OUT = '/home/mush/projects/.work/as-023/wt/program/tasks/features/AS-023/data'
const IDS = JSON.parse(process.argv[2])
fs.mkdirSync(OUT, { recursive: true })

const byText = (page, sel, re) => page.locator(sel).filter({ hasText: re }).first()
const VIEWS = [
  { name: 'out', url: '/warehouse/exit' },
  { name: 'out-sales', url: '/warehouse/exit?tab=sales' },
  { name: 'out-wf', url: '/warehouse/exit?tab=write-offs' },
  { name: 'accept', url: '/warehouse/exit', act: async (p) => { await byText(p, 'button', /Պատասխանել|Answer/).click(); } },
  { name: 'sale-new', url: '/warehouse/exit?tab=sales', act: async (p) => { await byText(p, '.page-header button', /Նոր վաճառք|New sale/).click(); } },
  { name: 'sale-refused', url: '/warehouse/exit?tab=sales', act: async (p) => { await byText(p, '.page-header button', /Նոր վաճառք|New sale/).click(); await p.waitForTimeout(400); await byText(p, '.modal-footer button', /^\s*(Վաճառել|Sell)\s*$/).click(); } },
  { name: 'sale-filled', url: '/warehouse/exit?tab=sales', act: async (p) => {
      await byText(p, '.page-header button', /Նոր վաճառք|New sale/).click(); await p.waitForTimeout(400)
      const inputs = p.locator('.modal input[type="text"], .modal input:not([type])')
      await inputs.nth(0).fill('Տիգ'); await p.locator('.modal [role="option"]').first().click({ timeout: 5000 })
      await p.waitForTimeout(300)
      const part = p.locator('.modal input').filter({ hasNot: p.locator('[inputmode]') })
      await p.locator('.modal input[role="combobox"]').last().click(); await p.locator('.modal [role="option"]:not([aria-disabled="true"])').first().click({ timeout: 5000 })
      await p.waitForTimeout(1200)
    } },
  { name: 'sale-confirm', url: '/warehouse/exit?tab=sales', after: 'sale-filled', act: async (p) => { await byText(p, '.modal-footer button', /^\s*(Վաճառել|Sell)\s*$/).click() } },
  { name: 'sale-view', url: `/warehouse/exit?tab=sales&sale=${IDS.sale}` },
  { name: 'return', url: `/warehouse/exit?tab=sales&sale=${IDS.sale}`, act: async (p) => { await byText(p, '.modal-footer button', /Վերադարձնել|^\s*Return\s*$/).click(); await p.waitForTimeout(300); await p.locator('.modal .tb-stepper button').nth(1).click() } },
  { name: 'writeoff', url: '/warehouse/exit?tab=write-offs', act: async (p) => { await byText(p, '.list-group-item button', /Դուրս գրել|Write off/).click() } },
  { name: 'writeoff-other', url: '/warehouse/exit?tab=write-offs', act: async (p) => { await byText(p, '.list-group-item button', /Դուրս գրել|Write off/).click(); await p.waitForTimeout(300); if (await p.locator('.modal select').count() >= 1) await p.locator('.modal select').last().selectOption('other'); else await byText(p, '.modal .nav-link', /^\s*(Այլ|Other)\s*$/).click(); await byText(p, '.modal-footer button', /Դուրս գրել|Write off/).click() } },
  { name: 'wo-handover', url: `/service/${IDS.b}`, act: async (p) => { await byText(p, '.page-header button', /Հանձնել|Hand over/).click() } },
  { name: 'wo-missing', url: `/service/${IDS.b}`, act: async (p) => { await byText(p, 'button', /Պատվիրել պակասը|Order the missing/).click() } },
  { name: 'wo-missing-attach', url: `/service/${IDS.b}`, act: async (p) => { await byText(p, 'button', /Պատվիրել պակասը|Order the missing/).click(); await p.waitForTimeout(500); await byText(p, '.modal-footer button', /Հաջորդը|Next/).click(); await p.waitForTimeout(500) } },
  { name: 'wo-done', url: `/service/${IDS.c}` },
  { name: 'part', url: `/warehouse/parts/${IDS.part}`, full: true },
  { name: 'remaining', url: '/orders/remaining' },
  { name: 'client-buys', url: `/clients/${IDS.tigran}?tab=buys` },
]

const MEASURE = () => {
  const out = []
  const vis = (el) => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none' }
  const name = (el) => (el.className && typeof el.className === 'string' ? el.tagName.toLowerCase() + '.' + el.className.trim().split(/\s+/).slice(0, 3).join('.') : el.tagName.toLowerCase()) + ' «' + (el.textContent || '').trim().slice(0, 40) + '»'
  const de = document.documentElement
  if (de.scrollWidth > de.clientWidth + 1) out.push(`page scrolls sideways ${de.scrollWidth} > ${de.clientWidth}`)
  // lines of the element's own text: a rect starting below the current line's bottom opens a new line (a badge beside a word is one line)
  const lines = (el) => {
    const w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT)
    const rs = []
    for (let n = w.nextNode(); n; n = w.nextNode()) { if (!n.textContent.trim()) continue; const r = document.createRange(); r.selectNodeContents(n); rs.push(...[...r.getClientRects()].filter((x) => x.width > 1)) }
    rs.sort((a, b) => a.top - b.top)
    let n = 0, bottom = -1e9
    for (const r of rs) { if (r.top >= bottom - 1) { n++; bottom = r.bottom } else bottom = Math.max(bottom, r.bottom) }
    return n
  }
  for (const el of document.querySelectorAll('.btn, .badge, .nav-link, .page-title, .breadcrumb-item, .tb-plate, .modal-title, .dropdown-item, th')) {
    if (!vis(el)) continue
    if (el.closest('.tb-cell-text, .tb-account, .visually-hidden-focusable')) continue
    if (el.matches('.modal-title, .page-title') ? false : lines(el) > 1) out.push(`wraps inside itself: ${name(el)}`)
  }
  for (const el of document.querySelectorAll('body *')) {
    if (!vis(el) || el.closest('.text-truncate') || el.matches('.text-truncate, input, textarea, select, svg *, .visually-hidden, .visually-hidden-focusable, .tb-toasts *')) continue
    const s = getComputedStyle(el)
    if ((s.overflowX === 'hidden' || s.overflow === 'hidden' || s.textOverflow === 'ellipsis') && el.scrollWidth > el.clientWidth + 2 && el.children.length === 0) out.push(`text cut: ${name(el)}`)
  }
  for (const el of document.querySelectorAll('.btn .badge, .nav-link .badge')) {
    if (!vis(el)) continue
    const prev = el.previousSibling
    if (!prev) continue
    let r
    if (prev.nodeType === 3) { const rg = document.createRange(); rg.selectNodeContents(prev); const rs = [...rg.getClientRects()]; r = rs[rs.length - 1] } else r = prev.getBoundingClientRect()
    if (r && el.getBoundingClientRect().left - r.right < 4) out.push(`word touches its count: ${name(el.parentElement)}`)
  }
  // a text that sticks out of its row or window (overflow left visible)
  for (const el of document.querySelectorAll('.modal-body *, .list-group-item *, .card-body *')) {
    if (!vis(el) || el.children.length || !(el.textContent || '').trim() || el.closest('.table-responsive, .tb-toasts')) continue
    const box = el.closest('.list-group-item, .modal-body, .card-body')
    const r = el.getBoundingClientRect(), b = box.getBoundingClientRect()
    if (r.right > b.right + 1 || r.left < b.left - 1) out.push(`sticks out: ${name(el)}`)
  }
  for (const box of document.querySelectorAll('.modal-body, .modal-body .table-responsive, .card .table-responsive')) {
    if (!vis(box)) continue
    if (box.scrollWidth > box.clientWidth + 2 && innerWidth >= 600) out.push(`sideways scroll inside: ${name(box)} ${box.scrollWidth}>${box.clientWidth}`)
  }
  for (const row of document.querySelectorAll('.d-flex, .btn-list, .modal-footer, .card-header, .input-group')) {
    if (!vis(row)) continue
    const kids = [...row.children].filter(vis).map((k) => [k, k.getBoundingClientRect()])
    for (let i = 0; i < kids.length; i++) for (let j = i + 1; j < kids.length; j++) {
      const [a, ra] = kids[i], [b, rb] = kids[j]
      const ix = Math.min(ra.right, rb.right) - Math.max(ra.left, rb.left), iy = Math.min(ra.bottom, rb.bottom) - Math.max(ra.top, rb.top)
      if (ix > 2 && iy > 2 && !(getComputedStyle(a).position === 'absolute' || getComputedStyle(b).position === 'absolute')) out.push(`overlap: ${name(a)} × ${name(b)}`)
    }
  }
  return [...new Set(out)]
}

const browser = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] })
const results = []
const only = process.argv[3] ? process.argv[3].split(',') : null
for (const lang of ['hy', 'en']) for (const theme of ['light', 'dark']) for (const width of [1440, 768, 390]) {
  const ctx = await browser.newContext({ viewport: { width, height: width === 390 ? 844 : width === 768 ? 1024 : 900 }, deviceScaleFactor: 1, hasTouch: width < 1100, isMobile: width === 390 })
  await ctx.addInitScript(([l, t]) => { localStorage.setItem('tb.locale', l); localStorage.setItem('tb.theme', t) }, [lang, theme])
  await ctx.addCookies([{ name: 'locale', value: lang, url: BASE }])
  const p = await ctx.newPage()
  await p.goto(BASE + '/login')
  await p.fill('input[type="email"]', 'sos.harutyunyan@hotmail.com')
  await p.fill('input[type="password"]', 'password')
  await Promise.all([p.waitForURL((u) => !u.pathname.startsWith('/login')), p.locator('form button[type="submit"]').click()])
  for (const v of VIEWS) {
    if (only && !only.includes(v.name)) continue
    try {
      await p.goto(BASE + v.url, { waitUntil: 'networkidle' })
      await p.waitForTimeout(300)
      if (v.after) await VIEWS.find((x) => x.name === v.after).act(p)
      if (v.act) await v.act(p)
      await p.waitForTimeout(700)
      const f = await p.evaluate(MEASURE)
      results.push({ view: v.name, lang, theme, width, findings: f })
      if (lang === 'hy' && (theme === 'light' || width !== 768)) await p.screenshot({ path: `${OUT}/${v.name}-${width}-${theme}.png`, fullPage: !!v.full })
    } catch (e) {
      results.push({ view: v.name, lang, theme, width, error: String(e).slice(0, 300) })
    }
  }
  await ctx.close()
}
await browser.close()
fs.writeFileSync('/home/mush/projects/.work/as-023/tools/measure.json', JSON.stringify(results, null, 1))
const bad = results.filter((r) => r.error || r.findings.length)
console.log(`views ${results.length}, with findings ${bad.length}`)
for (const r of bad.slice(0, 60)) console.log(r.view, r.lang, r.theme, r.width, r.error ?? r.findings.slice(0, 4).join(' | '))
