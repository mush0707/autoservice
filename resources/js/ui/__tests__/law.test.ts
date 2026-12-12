/**
 * The law in step with the code (program/design/behaviours.md, CLAUDE.md rule 9): every rule id cited in the kit, the
 * layout or the CSS exists in the law; the law's ids are unique; the motion tokens of the law's § 0, motion.css and
 * motion.ts are the same numbers; no component writes a literal duration; the spacing tokens of § 0 and app.css are the
 * same, and no padding, margin, gap or inset leaves the scale (B-LAYOUT-9, AS-012).
 */
/// <reference types="node" />
import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import law from '../../../../program/design/behaviours.md?raw'
import {
  AUTOCOMPLETE_DEBOUNCE,
  COPIED_HOLD,
  COUNT_DEBOUNCE,
  HIGHLIGHT_HOLD,
  MOTION,
  PRESS_BEFORE_NAVIGATE,
  SEARCH_DEBOUNCE,
  SKELETON_DELAY,
  TOAST_HOLD,
  TOAST_RESUME_MIN,
} from '../motion'

// Vitest stubs CSS imports (even `?raw`), so the two style sheets are read from the disk.
const css = (name: string) => readFileSync(`${process.cwd()}/resources/css/${name}`, 'utf8')
const motionCss = css('motion.css')
const appCss = css('app.css')
const siteCss = css('site.css')

const sources = {
  ...import.meta.glob<string>(['../*.ts', '../*.vue', '../logic/*.ts', '../../Layouts/*.vue', '../../stores/*.ts', '../../kit/*.vue', '../../Pages/*.vue', '../../Pages/Warehouse/*.vue', '../../warehouse/*.vue', '../../warehouse/*.ts', '../../Pages/Orders/*.vue', '../../orders/*.vue', '../../orders/*.ts', '../../Pages/Clients/*.vue', '../../Pages/Cars/*.vue', '../../Pages/Service/*.vue', '../../clients/*.vue'], { query: '?raw', import: 'default', eager: true }),
  // the public site (AS-024, B-SITE-*): its components, pages, client layer and look
  ...import.meta.glob<string>(['../../site/*.ts', '../../site/**/*.vue', '../../site/api/*.ts', '../../site/api/mock/*.ts', '../../site/chat/*.ts', '../../Pages/Site/*.vue'], { query: '?raw', import: 'default', eager: true }),
  'motion.css': motionCss,
  'app.css': appCss,
  'site.css': siteCss,
}

// every .vue of the application, for the inline spacing check (B-LAYOUT-9)
const allVue = import.meta.glob<string>(['../../**/*.vue'], { query: '?raw', import: 'default', eager: true })

const SCALE = new Set([4, 8, 12, 16, 20, 24, 32, 40])
/** Removes each balanced `calc(…)` group that names a token or a Tabler variable, and nothing around it. */
function stripTokenCalcs(value: string): string {
  let out = ''
  let i = 0
  while (i < value.length) {
    const at = value.indexOf('calc(', i)
    if (at < 0) return out + value.slice(i)
    let depth = 0
    let end = at + 4
    for (; end < value.length; end++) {
      if (value[end] === '(') depth++
      else if (value[end] === ')' && --depth === 0) break
    }
    const group = value.slice(at, end + 1)
    out += value.slice(i, at) + (/var\(--(?:space|tblr|page)/.test(group) ? '' : group)
    i = end + 1
  }
  return out
}

const ROW_ID = /^\| (B-[A-Z]+(?:-[A-Z]+)?-\d+) \|/gm
const lawIds = [...law.matchAll(ROW_ID)].map((m) => m[1]!)

describe('the behaviours law', () => {
  it('holds at least 120 rules, each id once', () => {
    expect(lawIds.length).toBeGreaterThanOrEqual(120)
    expect(new Set(lawIds).size).toBe(lawIds.length)
  })

  it('every rule id cited in the code exists in the law', () => {
    const known = new Set(lawIds)
    const missing: string[] = []
    for (const [file, text] of Object.entries(sources)) {
      for (const m of text.matchAll(/\bB-[A-Z]+(?:-[A-Z]+)?-\d+\b/g)) if (!known.has(m[0])) missing.push(`${file}: ${m[0]}`)
    }
    expect(missing).toEqual([])
  })

  it('§ 0, motion.css and motion.ts give the same durations', () => {
    const tok = (name: string, text: string) => text.match(new RegExp(`--${name}\\s*:\\s*(\\d+)ms`))?.[1]
    const lawTok = (name: string) => law.match(new RegExp(`\\| \`--${name}\` \\| (\\d+)ms`))?.[1]
    for (const [k, v] of Object.entries(MOTION)) {
      expect(tok(`motion-${k}`, motionCss), k).toBe(String(v))
      expect(lawTok(`motion-${k}`), k).toBe(String(v))
    }
    expect(tok('delay-navigation', motionCss)).toBe(String(PRESS_BEFORE_NAVIGATE))
    expect(tok('delay-loading', motionCss)).toBe(String(SKELETON_DELAY))
    expect(tok('hold-highlight', motionCss)).toBe(String(HIGHLIGHT_HOLD))
    expect(lawTok('delay-navigation')).toBe(String(PRESS_BEFORE_NAVIGATE))
    expect(lawTok('hold-highlight')).toBe(String(HIGHLIGHT_HOLD))
    expect(law).toContain(`success ${TOAST_HOLD.success}ms · info ${TOAST_HOLD.info}ms · warning / danger ${TOAST_HOLD.danger}ms`)
    expect(law).toContain(
      `search ${SEARCH_DEBOUNCE}ms · autocomplete ${AUTOCOMPLETE_DEBOUNCE}ms · sheet count ${COUNT_DEBOUNCE}ms · toast resume ≥ ${TOAST_RESUME_MIN}ms · «Պատճենված է» ${COPIED_HOLD}ms`,
    )
  })

  it('B-SITE-8: the site\'s own tokens are the law\'s, and zero under reduced motion', () => {
    for (const name of ['site-entrance', 'site-glide', 'site-breath']) {
      const lawV = law.match(new RegExp(`\\| \`--${name}\` \\| (\\d+)ms \\| 0ms \\|`))?.[1]
      expect(lawV, name).toBeDefined()
      expect(siteCss).toMatch(new RegExp(`--${name}: ${lawV}ms`))
      const reduced = siteCss.slice(siteCss.indexOf('@media (prefers-reduced-motion: reduce)'))
      expect(reduced).toMatch(new RegExp(`--${name}: 0ms`))
    }
  })

  it('reduced motion zeroes every duration token but the instant one', () => {
    const reduced = motionCss.slice(motionCss.indexOf('@media (prefers-reduced-motion: reduce)'))
    for (const k of Object.keys(MOTION).filter((k) => k !== 'instant')) expect(reduced).toMatch(new RegExp(`--motion-${k}:\\s*0ms`))
    expect(reduced).toMatch(/--delay-navigation:\s*0ms/)
    expect(reduced).toMatch(/--scale-press:\s*1;/)
  })

  it('B-MOTION-2, -17: no literal duration, wait or `transition: all` in the kit, the layout or app.css', () => {
    const offenders: string[] = []
    for (const [file, text] of Object.entries(sources)) {
      if (file === 'motion.css' || file.endsWith('motion.ts')) continue
      if (/transition:\s*all\b/.test(text)) offenders.push(`${file}: transition: all`)
      for (const m of text.matchAll(/(?:transition|animation)[^;{}\n]*?\b\d+m?s\b/g)) offenders.push(`${file}: ${m[0]}`)
      // a script wait must be a motion.ts constant (the /ui page's simulated server is exempt)
      if (!file.includes('/kit/') && !file.endsWith('UiKit.vue')) for (const m of text.matchAll(/setTimeout\([^;]*?,\s*\d{2,}\s*\)/g)) offenders.push(`${file}: ${m[0]}`)
    }
    expect(offenders).toEqual([])
  })

  it('§ 0 and app.css give the same spacing scale and gutter (B-LAYOUT-1, -9)', () => {
    const root = appCss.slice(0, appCss.indexOf('/* ── Buttons'))
    for (let n = 1; n <= 8; n++) {
      const v = root.match(new RegExp(`--space-${n}:\\s*(\\d+)px`))?.[1]
      expect(v, `--space-${n}`).toBeDefined()
      expect(law, `--space-${n}`).toContain(`| \`--space-${n}\` | ${v}px |`)
    }
    expect([1, 2, 3, 4, 5, 6, 7, 8].map((n) => Number(root.match(new RegExp(`--space-${n}:\\s*(\\d+)px`))?.[1]))).toEqual([4, 8, 12, 16, 20, 24, 32, 40])
    expect(root).toMatch(/--page-gutter:\s*var\(--space-4\)/)
    expect(root).toMatch(/@media \(min-width: 1100px\)\s*\{\s*:root\s*\{\s*--page-gutter:\s*var\(--space-6\)/)
    expect(law).toContain('| `--page-gutter` | 16px phone and tablet (< 1100 px) · 24px desktop (≥ 1100 px) |')
  })

  it('B-LAYOUT-9: no padding, margin, gap or inset off the scale in app.css', () => {
    const offenders: string[] = []
    const decl = /(?:^|[;{\s])((?:padding|margin|gap|row-gap|column-gap|inset|top|right|bottom|left)(?:-[a-z]+)*)\s*:\s*([^;}]*)/g
    for (const [file, text] of [['app.css', appCss], ['motion.css', motionCss]] as const) {
      for (const m of text.replace(/\/\*[\s\S]*?\*\//g, '').matchAll(decl)) {
        // a calc() of tokens or of Tabler's variables may name an element's size (B-LAYOUT-12): only that group is exempt
        const value = stripTokenCalcs(m[2]!)
        for (const v of value.matchAll(/-?(\d*\.?\d+)(px|rem|em)\b/g)) {
          const px = Number(v[1]) * (v[2] === 'px' ? 1 : 16)
          if (px > 2 && !SCALE.has(px)) offenders.push(`${file}: ${m[1]}: ${m[2]}`)
          else if (v[2] === 'px' && px > 2) offenders.push(`${file}: ${m[1]}: ${m[2]} (a literal on the scale — write its token)`)
        }
      }
    }
    expect(offenders).toEqual([])
  })

  it('B-LAYOUT-9: no inline px spacing and no Tabler spacing utility above 5 in a .vue file', () => {
    const offenders: string[] = []
    for (const [file, text] of Object.entries(allVue)) {
      for (const m of text.matchAll(/\bstyle="([^"]*)"/g)) {
        for (const d of m[1]!.matchAll(/(?:^|;)\s*((?:padding|margin|gap|row-gap|column-gap|inset|top|right|bottom|left)[a-z-]*)\s*:\s*([^;]*\d+px[^;]*)/g)) offenders.push(`${file}: ${d[1]}: ${d[2]}`)
      }
      for (const m of text.matchAll(/\bclass="([^"]*)"/g)) {
        for (const u of m[1]!.matchAll(/(?:^|\s)((?:p|m|px|py|pt|pb|ps|pe|mx|my|mt|mb|ms|me|gap|g|gx|gy)-(?:[6-9]|\d{2,}))(?=\s|$)/g)) offenders.push(`${file}: ${u[1]}`)
      }
    }
    expect(offenders).toEqual([])
  })
})
