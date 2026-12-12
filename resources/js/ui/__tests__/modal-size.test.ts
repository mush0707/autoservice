/**
 * B-MODAL-2 xl (G-UX-28, D-AS-34, AS-019): a window with a table grows to show its table whole — as wide as the table
 * needs, from lg's width up to the screen less the page gutters (B-LAYOUT-1); without a table it stays lg; on a phone
 * every window keeps one width and the table scrolls inside. The layout itself is measured in the ticket's
 * `data/widths.txt` (jsdom lays nothing out); this file holds the classes, the CSS and the windows that use it.
 */
/// <reference types="node" />
import { readFileSync } from 'node:fs'
import { afterEach, describe, expect, it } from 'vitest'
import { h, nextTick } from 'vue'
import TModal from '../TModal.vue'
import { modalSizeClass } from '../modalSize'
import { resetLayers } from '../layers'
import { mountKit } from '@/test/helpers'

const root = process.cwd()
const appCss = readFileSync(`${root}/resources/css/app.css`, 'utf8')
const src = (p: string) => readFileSync(`${root}/resources/js/${p}`, 'utf8')

afterEach(() => {
  resetLayers()
  document.body.innerHTML = ''
})

describe('the window sizes (B-MODAL-2)', () => {
  it('maps each size to its classes; xl is lg plus the fit', () => {
    expect(modalSizeClass('sm')).toEqual(['modal-sm'])
    expect(modalSizeClass('md')).toEqual([])
    expect(modalSizeClass('lg')).toEqual(['modal-lg'])
    expect(modalSizeClass('xl')).toEqual(['modal-lg', 'tb-modal-fit'])
  })

  it('TModal puts the classes on its dialog', async () => {
    for (const [size, has, hasNot] of [['xl', ['modal-lg', 'tb-modal-fit'], ['modal-sm']], ['lg', ['modal-lg'], ['tb-modal-fit']], ['md', [], ['modal-lg', 'modal-sm', 'tb-modal-fit']]] as const) {
      const w = mountKit({ render: () => h(TModal, { title: 'x', size, open: true }, () => 'body') })
      await nextTick()
      const d = document.body.querySelector('.modal-dialog')!
      for (const c of has) expect(d.classList.contains(c), `${size} ${c}`).toBe(true)
      for (const c of hasNot) expect(d.classList.contains(c), `${size} not ${c}`).toBe(false)
      w.unmount()
      resetLayers()
    }
  })

  it('app.css: the fit grows to the table, between lg and the screen less the gutters, above the phone only', () => {
    // the media block that holds the fit's selector, found by the selector, not by a comment
    const sel = appCss.indexOf('.modal-dialog.tb-modal-fit:has(.table-responsive) {')
    expect(sel).toBeGreaterThanOrEqual(0)
    const media = appCss.lastIndexOf('@media', sel)
    expect(appCss.slice(media, appCss.indexOf('{', media))).toMatch(/min-width:\s*576px/) // the phone unchanged
    const block = appCss.slice(media, appCss.indexOf('\n}\n', media))
    // only xl's windows: every rule of the block is scoped to tb-modal-fit
    for (const m of block.matchAll(/^\s*([^{}@/*][^{}]*)\{/gm)) expect(m[1], m[1]).toMatch(/tb-modal-fit/)
    const fit = block.slice(block.indexOf('.modal-dialog.tb-modal-fit:has(.table-responsive) {'), block.indexOf('}', block.indexOf('.modal-dialog.tb-modal-fit:has')))
    expect(fit).toMatch(/width:\s*fit-content/)
    expect(fit).toMatch(/min-width:\s*var\(--tblr-modal-width\)/)
    expect(fit).toMatch(/max-width:\s*calc\(100% - 2 \* var\(--page-gutter\)\)/) // B-LAYOUT-1's edge line on both sides
    // the head, the foot and the blocks beside the table never widen the window
    expect(block).toMatch(/\.tb-modal-fit :is\(\.modal-header, \.modal-footer\)/)
    expect(block).toMatch(/contain:\s*inline-size/)
    // a name in such a table wraps past one measure instead of widening the window; numbers stay on one line
    const cell = appCss.slice(appCss.indexOf('\n.tb-cell-text {'), appCss.indexOf('}', appCss.indexOf('\n.tb-cell-text {')))
    expect(cell).toMatch(/max-width:\s*22rem/)
    expect(cell).toMatch(/overflow-wrap:\s*anywhere/)
  })

  it('the windows whose table scrolled sideways at 1440 are xl, their columns sized by their content', () => {
    for (const file of ['orders/RemainingAllModal.vue', 'orders/ImportModal.vue', 'orders/SuppliersModal.vue']) {
      const text = src(file)
      expect(text, file).toMatch(/<TModal[^>]*\ssize="xl"/)
      const table = text.slice(text.indexOf('<table'), text.indexOf('</table>'))
      expect(table, `${file}: a fixed percentage starves the columns`).not.toMatch(/<th[^>]*width:\s*\d+%/)
      expect(table, `${file}: the name wraps`).toMatch(/tb-cell-text/)
    }
  })

  it('the windows whose table fits keep their size', () => {
    expect(src('orders/RemainingModal.vue')).toMatch(/<TModal[^>]*\ssize="lg"/)
    expect(src('warehouse/MakesModal.vue')).toMatch(/<TModal[^>]*\ssize="lg"/)
    expect(src('warehouse/ImportModal.vue')).toMatch(/<TModal[^>]*\ssize="lg"/)
    expect(src('warehouse/PriceModal.vue')).not.toMatch(/<TModal[^>]*\ssize=/)
    expect(src('warehouse/CodeModal.vue')).not.toMatch(/<TModal[^>]*\ssize=/)
  })
})
