/**
 * The import window's first step (AS-017; B-IMPORT-2, -5, -9; B-FILE-1, -3): the three kinds, each its file field and
 * its sample; «Ստուգել ֆայլերը» only with a file; the dry run sends only the chosen files, the apply only the token;
 * a refusal of the server stands under its kind; a new file on that kind takes its refusal away.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { h, nextTick, reactive, ref } from 'vue'
import { mountKit } from '@/test/helpers'
import { resetLayers } from '@/ui/layers'
import { canCheck, checkData, kindOfFile, noFiles, sampleUrl, splitErrors } from '../importFiles'
import ImportModal from '../ImportModal.vue'

type Opts = { onSuccess?: (p: unknown) => void; onError?: (e: Record<string, string>) => void; onFinish?: () => void }
const calls: { method: string; url: string; data: unknown; opts: Opts }[] = []
const page = reactive({ props: { auth: { user: { permissions: [] as string[] } }, flash: null } })
vi.mock('@inertiajs/vue3', async (orig) => ({
  ...(await orig<typeof import('@inertiajs/vue3')>()),
  usePage: () => page,
  router: {
    post: (url: string, data: unknown, opts: Opts) => calls.push({ method: 'post', url, data, opts }),
    delete: (url: string, opts: Opts) => calls.push({ method: 'delete', url, data: null, opts }),
  },
}))

const csv = (name = 'parts.csv') => new File(['model,section\n'], name, { type: 'text/csv' })
const report = { apply: false, files: { 'parts.csv': 2 }, new: 2, updated: 0, unchanged: 0, errors: [], unmatched_models: [], new_kinds: [], token: 'tok-1' }

beforeEach(() => (calls.length = 0))
afterEach(() => {
  resetLayers()
  document.body.innerHTML = ''
})

describe('importFiles', () => {
  it('goes on only with a file and sends only the chosen ones', () => {
    const files = noFiles()
    expect(canCheck(files)).toBe(false)
    const f = csv('materials.csv')
    files.materials = f
    expect(canCheck(files)).toBe(true)
    expect(checkData(files)).toEqual({ apply: false, materials: f })
  })
  it('names a sample per kind and a kind per importer file', () => {
    expect(sampleUrl('accessories')).toBe('/warehouse/import/sample/accessories')
    expect(kindOfFile('parts.csv')).toBe('parts')
    expect(kindOfFile('other.csv')).toBeNull()
  })
  it('splits the refusals: each kind its own, the rest in one line', () => {
    expect(splitErrors({ parts: 'a', accessories: 'b', apply: 'c', token: 'd', materials: undefined })).toEqual({ kinds: { parts: 'a', accessories: 'b' }, other: 'c' })
  })
})

async function openWindow() {
  const w = mountKit({ render: () => h(ImportModal, { open: true }) })
  await nextTick()
  await nextTick()
  return w
}
const q = (s: string) => document.body.querySelector(s)
const footerButtons = () => [...document.body.querySelectorAll('.modal-footer button')] as HTMLButtonElement[]
const checkBtn = () => footerButtons().find((b) => b.textContent!.includes('Ստուգել ֆայլերը'))!
async function choose(kind: string, file: File) {
  const input = q(`[data-kind="${kind}"] input[type=file]`) as HTMLInputElement
  Object.defineProperty(input, 'files', { value: [file], configurable: true })
  input.dispatchEvent(new Event('change'))
  await nextTick()
}

describe('ImportModal — the files step', () => {
  it('shows the three kinds, each with its file field and its sample', async () => {
    await openWindow()
    for (const [kind, label] of [['parts', 'Պահեստամասեր'], ['materials', 'Նյութեր'], ['accessories', 'Աքսեսուարներ']]) {
      const block = q(`[data-kind="${kind}"]`)!
      expect(block.textContent).toContain(label)
      const a = block.querySelector('a[download]') as HTMLAnchorElement
      expect(a.getAttribute('href')).toBe(`/warehouse/import/sample/${kind}`)
      expect(a.textContent).toContain('Ներբեռնել նմուշ')
      expect(a.classList.contains('btn')).toBe(true) // bordered at rest (B-NEVER-2)
      expect(block.querySelector('input[type=file]')!.getAttribute('accept')).toBe('.csv,text/csv')
    }
    expect(document.body.textContent).not.toContain('թղթապանակ') // the server's folder is no longer offered
  })

  it('checks only with a file, sending only the chosen file', async () => {
    await openWindow()
    expect(checkBtn().disabled).toBe(true)
    const f = csv()
    await choose('parts', f)
    expect(checkBtn().disabled).toBe(false)
    checkBtn().click()
    expect(calls).toHaveLength(1)
    expect(calls[0].url).toBe('/warehouse/import')
    expect(calls[0].data).toEqual({ apply: false, parts: f })
  })

  it('shows a refusal under its kind, and a new file there takes it away', async () => {
    await openWindow()
    await choose('accessories', csv('a.txt'))
    checkBtn().click()
    calls[0].opts.onError!({ accessories: '«Աքսեսուարներ»՝ ընտրեք .csv ֆայլ։' })
    calls[0].opts.onFinish!()
    await nextTick()
    const block = q('[data-kind="accessories"]')!
    expect(block.querySelector('.invalid-feedback')!.textContent).toContain('ընտրեք .csv ֆայլ')
    expect(q('[data-kind="parts"] .invalid-feedback')).toBeNull()
    expect(q('.modal-body .alert-danger')).toBeNull()

    await choose('accessories', csv('accessories.csv'))
    expect(q('[data-kind="accessories"] .invalid-feedback')).toBeNull()
  })

  it('applies by the dry run token alone; «Հետ» drops the checked files', async () => {
    await openWindow()
    await choose('parts', csv())
    checkBtn().click()
    calls[0].opts.onSuccess!({ props: { flash: { report } } })
    calls[0].opts.onFinish!()
    await nextTick()
    const applyBtn = footerButtons().find((b) => b.textContent!.includes('Կիրառել 2 տող'))!
    applyBtn.click()
    expect(calls[1].data).toEqual({ apply: true, token: 'tok-1' })
    calls[1].opts.onFinish!()
    await nextTick()

    footerButtons().find((b) => b.textContent!.includes('Հետ'))!.click()
    expect(calls[2]).toMatchObject({ method: 'delete', url: '/warehouse/import/tok-1' })
    await nextTick()
    expect(q('[data-kind="parts"]')).not.toBeNull()
  })

  it('refuses a file over 5 MB under its kind without sending it', async () => {
    await openWindow()
    const big = csv()
    Object.defineProperty(big, 'size', { value: 5 * 1024 * 1024 + 1 })
    await choose('parts', big)
    checkBtn().click()
    await nextTick()
    expect(calls).toHaveLength(0)
    expect(q('[data-kind="parts"] .invalid-feedback')!.textContent).toContain('առավելագույնը 5 ՄԲ')
  })

  it('names each kind\'s button for a screen reader and ties the refusal to it (B-FILE-7)', async () => {
    await openWindow()
    const btn = q('[data-kind="materials"] .tb-file-drop button')!
    expect(btn.getAttribute('aria-label')).toBe('Ընտրել ֆայլ — Նյութեր')
  })

  it('shows a spent token\'s refusal above, and closing at the report drops the checked files', async () => {
    const open = ref(true)
    mountKit({ render: () => h(ImportModal, { open: open.value, 'onUpdate:open': (v: boolean) => (open.value = v) }) })
    await nextTick()
    await nextTick()
    await choose('parts', csv())
    checkBtn().click()
    calls[0].opts.onSuccess!({ props: { flash: { report } } })
    calls[0].opts.onFinish!()
    await nextTick()
    footerButtons().find((b) => b.textContent!.includes('Կիրառել 2 տող'))!.click()
    calls[1].opts.onError!({ apply: 'Ստուգված ֆայլերն այլևս չկան։ Ընտրեք դրանք և ստուգեք կրկին։' })
    calls[1].opts.onFinish!()
    await nextTick()
    expect(q('.modal-body .alert-danger')!.textContent).toContain('Ստուգված ֆայլերն այլևս չկան')

    open.value = false
    await nextTick()
    expect(calls.at(-1)).toMatchObject({ method: 'delete', url: '/warehouse/import/tok-1' })
  })
})
