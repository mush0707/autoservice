import { describe, expect, it, vi } from 'vitest'
import { nextTick } from 'vue'
import { TTabs, TToastHost, useToasts } from '@/ui'
import { mountKit } from '@/test/helpers'

describe('the kit for «Ելք» (AS-023)', () => {
  it('a toast carries one action: a bordered button that runs it and closes the toast (B-TOAST-10)', async () => {
    const w = mountKit(TToastHost)
    const toasts = useToasts()
    const run = vi.fn()
    toasts.withAction('success', 'S-0042-ը պահպանվեց', { label: 'Բացել', run })
    await nextTick()
    const btn = w.findAll('.toast-body .btn').find((b) => b.text() === 'Բացել')!
    expect(btn.classes()).toContain('btn-sm')
    await btn.trigger('click')
    expect(run).toHaveBeenCalledOnce()
    expect(toasts.items).toHaveLength(0)
    // a toast without one draws no button
    toasts.show('info', 'Միայն տեքստ')
    await nextTick()
    expect(w.findAll('.toast-body .btn')).toHaveLength(0)
  })

  it('a tab\'s count that needs a look is a filled orange badge, apart from its word (B-EXIT-18, G-UX-30)', () => {
    const w = mountKit(TTabs, {
      props: { modelValue: 'requests', label: 'Ելք', tabs: [{ key: 'requests', label: 'Հարցումներ', count: 3, alert: true }, { key: 'sales', label: 'Վաճառք', count: 0 }] },
    })
    const [a, b] = w.findAll('.nav-link .badge')
    expect(a!.classes()).toEqual(expect.arrayContaining(['bg-orange', 'text-orange-fg', 'ms-2']))
    expect(b!.classes()).toContain('bg-secondary-lt')
  })
})
