/**
 * The law in step with the code (program/design/behaviours.md, CLAUDE.md rule 9): every rule id cited in the kit, the
 * layout or the CSS exists in the law; the law's ids are unique; the motion tokens of the law's § 0, motion.css and
 * motion.ts are the same numbers; no component writes a literal duration.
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

const sources = {
  ...import.meta.glob<string>(['../*.ts', '../*.vue', '../logic/*.ts', '../../Layouts/*.vue', '../../stores/*.ts', '../../kit/*.vue', '../../Pages/*.vue', '../../Pages/Warehouse/*.vue', '../../warehouse/*.vue', '../../warehouse/*.ts', '../../Pages/Orders/*.vue', '../../orders/*.vue', '../../orders/*.ts'], { query: '?raw', import: 'default', eager: true }),
  'motion.css': motionCss,
  'app.css': appCss,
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
})
