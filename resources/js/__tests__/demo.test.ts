import { afterEach, describe, expect, it, vi } from 'vitest'
import { flushPromises } from '@vue/test-utils'
import { reactive } from 'vue'
import { mountKit } from '@/test/helpers'
import { demoLines, demoShown } from '@/Layouts/demo'
import { useToasts } from '@/ui'

// The header's «Հեռացնել փորձնական տվյալները» (AS-026, B-DEMO-6, -7): Inertia's page and form stand in for the server.
const page = reactive({ url: '/', component: 'Home', props: { auth: { user: null }, locale: 'hy', errors: {}, demoRows: null as unknown, flash: null as unknown } })
const sent = vi.hoisted(() => ({ deletes: [] as string[], answer: null as null | ((o: { onSuccess?: () => void }) => void) }))
vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const real = await importOriginal<typeof import('@inertiajs/vue3')>()
  const { reactive: r } = await import('vue')
  return {
    ...real,
    usePage: () => page,
    useForm: () => {
      const form = r({
        processing: false,
        errors: {} as Record<string, string>,
        clearErrors: () => (form.errors = {}),
        delete: (url: string, o: { onSuccess?: () => void }) => {
          sent.deletes.push(url)
          sent.answer?.(o)
        },
      })
      return form
    },
  }
})

afterEach(() => {
  sent.deletes.length = 0
  sent.answer = null
  page.props.demoRows = null
  page.props.flash = null
  document.body.innerHTML = ''
})

describe('the demo logic', () => {
  it('is shown only while a count above 0 is shared', () => {
    expect(demoShown(null)).toBe(false)
    expect(demoShown(undefined)).toBe(false)
    expect(demoShown({})).toBe(false)
    expect(demoShown({ orders: 0 })).toBe(false)
    expect(demoShown({ clients: 2 })).toBe(true)
  })

  it('lists the kinds in the server order, those above 0 only', () => {
    expect(demoLines({ work_orders: 4, suppliers: 3, sales: 0, orders: 8 }, (k, n) => `${n} ${k}`)).toEqual(['3 suppliers', '8 orders', '4 work_orders'])
  })
})

describe('DemoButton', () => {
  it('is absent without the shared counts (no key, or nothing left)', async () => {
    const DemoButton = (await import('@/Layouts/DemoButton.vue')).default
    const w = mountKit(DemoButton)
    expect(w.find('button').exists()).toBe(false)
    w.unmount()
  })

  it('on a desktop shows its text; in the top bar its icon named by the label', async () => {
    page.props.demoRows = { orders: 8, clients: 4 }
    const DemoButton = (await import('@/Layouts/DemoButton.vue')).default
    let w = mountKit(DemoButton)
    expect(w.get('button').text()).toBe('Հեռացնել փորձնական տվյալները')
    expect(w.get('button').classes()).toContain('btn-outline-danger')
    w.unmount()
    w = mountKit(DemoButton, { props: { compact: true }, locale: 'en' })
    expect(w.get('button').text()).toBe('')
    expect(w.get('button').attributes('aria-label')).toBe('Remove the demo data')
    w.unmount()
  })

  it('confirms with the counts, sends one delete and toasts the answer', async () => {
    page.props.demoRows = { suppliers: 3, orders: 8, clients: 1 }
    sent.answer = (o) => {
      page.props.flash = { type: 'success', message: 'Փորձնական տվյալները հեռացված են՝ 3 մատակարար։' }
      page.props.demoRows = null
      o.onSuccess?.()
    }
    const DemoButton = (await import('@/Layouts/DemoButton.vue')).default
    const w = mountKit(DemoButton, { locale: 'en' })
    await w.get('button').trigger('click')
    await flushPromises()
    const dialog = document.body.querySelector('[role="dialog"]')!
    expect(dialog.textContent).toContain('Remove the demo data?')
    expect([...dialog.querySelectorAll('li')].map((li) => li.textContent)).toEqual(['3 suppliers', '8 orders', '1 client'])
    expect(document.activeElement?.textContent).toContain('Cancel') // B-CONFIRM-5
    const remove = [...dialog.querySelectorAll('button')].find((b) => b.textContent?.trim() === 'Remove')!
    remove.click()
    await flushPromises()
    expect(sent.deletes).toEqual(['/demo-data'])
    expect(useToasts().items.map((x) => [x.kind, x.title])).toEqual([['success', 'Փորձնական տվյալները հեռացված են՝ 3 մատակարար։']])
    expect(w.find('button').exists()).toBe(false) // the demo is gone, the button with it
    w.unmount()
  })
})
