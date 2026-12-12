import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { reactive } from 'vue'

const page = reactive<{ props: Record<string, unknown> }>({ props: {} })
const visits: { url: string; opts: { onSuccess?: () => void; onFinish?: () => void } }[] = []
vi.mock('@inertiajs/vue3', () => ({
  usePage: () => page,
  router: { visit: (url: string, opts: (typeof visits)[number]['opts']) => visits.push({ url, opts }) },
}))
vi.mock('vue', async (orig) => ({ ...(await orig<typeof import('vue')>()), onBeforeUnmount: () => {} }))

describe('the client picker (B-WORK-15, B-SEARCH-10 — AS-022)', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    visits.length = 0
    page.props = {}
  })
  afterEach(() => vi.useRealTimers())

  it('asks once after the wait, keeps the URL, and offers only the answer to the text in the field', async () => {
    const { useClientOptions } = await import('../useClientOptions')
    const p = useClientOptions()
    p.ask('Ա')
    p.ask('Արամ')
    vi.advanceTimersByTime(250)
    expect(visits).toHaveLength(1)
    expect(visits[0]!.url).toContain('client_q=%D4%B1%D6%80%D5%A1%D5%B4')
    page.props = { clientOptions: [{ id: 1, name: 'Արամ' }] }
    visits[0]!.opts.onSuccess?.()
    expect(p.options.value.map((c) => c.id)).toEqual([1])
    // a new text: the old rows are gone at once, never picked for it
    p.ask('Գոռ')
    expect(p.options.value).toEqual([])
    vi.advanceTimersByTime(250)
    // the field cleared while «Գոռ» is on its way: its late answer is dropped
    p.clear()
    visits[1]!.opts.onSuccess?.()
    expect(p.answered.value).toBe(null)
    expect(p.options.value).toEqual([])
  })
})
