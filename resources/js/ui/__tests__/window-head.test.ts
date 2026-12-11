/**
 * B-MODAL-15 (G-UX-24, D-AS-22, AS-013): every window's head puts the title at the start and the ✕ at the right end,
 * at every width — the kit's `tb-win-head` (`justify-content: space-between`, the title cut before it moves the ✕).
 */
/// <reference types="node" />
import { readFileSync } from 'node:fs'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { h, nextTick } from 'vue'
import TModal from '../TModal.vue'
import TConfirmDialog from '../TConfirmDialog.vue'
import TSidePanel from '../TSidePanel.vue'
import TFilterBar from '../TFilterBar.vue'
import { resetLayers } from '../layers'
import { mountKit } from '@/test/helpers'

const appCss = readFileSync(`${process.cwd()}/resources/css/app.css`, 'utf8')
/** The declarations of one exact selector in app.css. */
function rule(selector: string): string {
  const at = appCss.indexOf(`\n${selector} {`)
  expect(at, selector).toBeGreaterThanOrEqual(0)
  return appCss.slice(at, appCss.indexOf('}', at))
}

afterEach(() => {
  vi.unstubAllGlobals()
  resetLayers()
  document.body.innerHTML = ''
})

/** The head: the window's title its first child, the ✕ its last, the kit's layout class on it. */
function expectHead(head: Element | null, title: string) {
  expect(head).not.toBeNull()
  expect(head!.classList.contains('tb-win-head')).toBe(true)
  const first = head!.firstElementChild!
  const last = head!.lastElementChild!
  expect(first.textContent!.trim()).toBe(title)
  expect(last.tagName).toBe('BUTTON')
  expect(last.getAttribute('aria-label')).toBe('Փակել')
  expect(last.classList.contains('ms-auto')).toBe(false) // the layout is the head's, not a margin of the button's
}

describe('a window head (B-MODAL-15, G-UX-24)', () => {
  it('app.css lays it out start to end and cuts the title before it pushes the ✕', () => {
    const head = rule('.tb-win-head')
    expect(head).toMatch(/display:\s*flex/)
    expect(head).toMatch(/justify-content:\s*space-between/)
    expect(head).toMatch(/align-items:\s*center/)
    const title = rule('.tb-win-head > :first-child')
    expect(title).toMatch(/min-width:\s*0/)
    expect(title).toMatch(/text-overflow:\s*ellipsis/)
    expect(title).toMatch(/white-space:\s*nowrap/)
    expect(rule('.tb-win-head > :last-child')).toMatch(/flex:\s*0 0 auto/)
    // Tabler's modal head keeps 3.5rem at its end for an absolute .btn-close; ours is in the flow, so the end inset is the start one
    expect(rule('.modal-header.tb-win-head')).toMatch(/padding-inline-end:\s*var\(--tblr-modal-padding\)/)
  })

  it('TModal: the title, then the ✕ at the end; the title carries its full text as a tooltip', async () => {
    const long = 'Մուտքագրել «Առջևի արգելակման կոճղակներ BYD Song Plus DM-i 2023» պահեստամասը'
    const w = mountKit({ render: () => h(TModal, { title: long, open: true }, () => 'body') })
    await nextTick()
    const head = document.body.querySelector('.modal-header')
    expectHead(head, long)
    expect(head!.firstElementChild!.getAttribute('title')).toBe(long)
    w.unmount()
  })

  it('TConfirmDialog: the same head (it is a TModal)', async () => {
    const w = mountKit({ render: () => h(TConfirmDialog, { title: 'Ջնջե՞լ «A-03-12» բջիջը', confirmLabel: 'Ջնջել', open: true }) })
    await nextTick()
    expectHead(document.body.querySelector('.modal-header'), 'Ջնջե՞լ «A-03-12» բջիջը')
    w.unmount()
  })

  it('TSidePanel: the title, then the ✕ at the end', async () => {
    const w = mountKit({ render: () => h(TSidePanel, { title: 'Նոր պահեստամաս', open: true }, () => 'body') })
    await nextTick()
    const head = document.body.querySelector('.offcanvas-header')
    expectHead(head, 'Նոր պահեստամաս')
    expect(head!.firstElementChild!.getAttribute('title')).toBe('Նոր պահեստամաս')
    w.unmount()
  })

  it('the phone filter sheet: the same head', async () => {
    vi.stubGlobal('matchMedia', (q: string) => ({ matches: q.includes('max-width: 599.98px'), media: q, addEventListener: () => {}, removeEventListener: () => {} }))
    const w = mountKit(TFilterBar, { props: { filters: [{ key: 'model', label: 'Մոդել', options: [{ value: '1', label: 'BYD Seal' }] }], label: 'x', values: {} } })
    await w.get('.tb-filter').trigger('click')
    expectHead(document.body.querySelector('.tb-sheet-head'), 'Ֆիլտրեր')
    w.unmount()
  })

  it('no .vue draws a window head without the kit\'s layout', () => {
    const vue = import.meta.glob<string>(['../../**/*.vue'], { query: '?raw', import: 'default', eager: true })
    const offenders: string[] = []
    for (const [file, text] of Object.entries(vue)) {
      for (const m of text.matchAll(/class="([^"]*\b(?:modal-header|offcanvas-header|tb-sheet-head)\b[^"]*)"/g)) {
        if (!/\btb-win-head\b/.test(m[1]!)) offenders.push(`${file}: ${m[1]}`)
      }
    }
    expect(offenders).toEqual([])
  })
})
