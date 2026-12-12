/**
 * B-STOCK-26 (D-AS-35, AS-019): the quantity stepper is one row — − · number · unit · + — at every width and in every
 * place it is used; it never wraps and its parts never shrink, so a column too narrow for it grows instead.
 * jsdom lays nothing out: this holds the classes, the order and the CSS; the ticket's shots show the row.
 */
/// <reference types="node" />
import { readFileSync } from 'node:fs'
import { describe, expect, it, vi } from 'vitest'
import { reactive } from 'vue'
import { mountKit } from '@/test/helpers'
import QtyStepper from '../QtyStepper.vue'

const page = reactive({ props: { auth: { user: { permissions: [] as string[] } }, flash: null } })
vi.mock('@inertiajs/vue3', async (orig) => ({ ...(await orig<typeof import('@inertiajs/vue3')>()), usePage: () => page }))

const appCss = readFileSync(`${process.cwd()}/resources/css/app.css`, 'utf8')
function rule(selector: string): string {
  const at = appCss.indexOf(`\n${selector} {`)
  expect(at, selector).toBeGreaterThanOrEqual(0)
  return appCss.slice(at, appCss.indexOf('}', at))
}

describe('the stepper is one row (B-STOCK-26, D-AS-35)', () => {
  it('− · number · unit · + in one input group that does not wrap', () => {
    for (const unit of ['հատ', 'հավաքածու', 'լ']) {
      const w = mountKit(QtyStepper, { props: { modelValue: '10', unit, label: 'Նոր պատվերում', hideLabel: true, error: 'Քանակը՝ 1-ից մինչև 10։' } })
      const row = w.find('.tb-stepper')
      expect(row.classes()).toContain('input-group')
      expect(row.classes()).toContain('flex-nowrap')
      expect(row.attributes('style') ?? '').not.toMatch(/width/) // no inline width that could squeeze it
      const parts = [...row.element.children]
      expect(parts.map((p) => p.tagName)).toEqual(['BUTTON', 'INPUT', 'SPAN', 'BUTTON'])
      expect(parts[0]!.getAttribute('aria-label')).toBe('Պակասեցնել')
      expect(parts[2]!.classList.contains('input-group-text')).toBe(true)
      expect(parts[3]!.getAttribute('aria-label')).toBe('Ավելացնել')
      // the error stands under the row, never inside it
      expect(row.find('.invalid-feedback').exists()).toBe(false)
      expect(w.find('.invalid-feedback').exists()).toBe(true)
      w.unmount()
    }
  })

  it('app.css: no wrap, its own width, no part shrinks, the field keeps its measure', () => {
    const group = rule('.input-group.tb-stepper')
    expect(group).toMatch(/flex-wrap:\s*nowrap/)
    expect(group).toMatch(/width:\s*max-content/)
    expect(group).not.toMatch(/max-width/) // a cap would squeeze it again; the column grows instead
    expect(rule('.tb-stepper > *')).toMatch(/flex-shrink:\s*0/)
    const field = rule('.tb-stepper > .form-control')
    expect(field).toMatch(/min-width:\s*6rem/)
  })

  it('every window and page that uses it gives no column a width that squeezes it', () => {
    const vue = import.meta.glob<string>(['../../**/*.vue'], { query: '?raw', import: 'default', eager: true })
    const users = Object.entries(vue).filter(([, text]) => /<QtyStepper\b/.test(text))
    expect(users.length).toBeGreaterThanOrEqual(5) // the entry, the stock window, the remaining window, the order's form, the invoice
    for (const [file, text] of users) {
      for (const m of text.matchAll(/<td[^>]*>\s*<QtyStepper/g)) expect(m[0], file).not.toMatch(/width/)
    }
  })
})
