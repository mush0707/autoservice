import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { defineComponent, h, reactive } from 'vue'
import { makeI18n } from '@/test/helpers'
import type { SharedProps } from '@/types'

// Inertia's page and router stand in for the server: the tests see what Laravel shares (HandleInertiaRequests.php).
const page = reactive({ url: '/', component: 'Home', props: {} as SharedProps & { errors: Record<string, string> } })
const visits = vi.hoisted(() => ({ post: [] as { url: string; data?: unknown }[], visit: [] as string[] }))

vi.mock('@inertiajs/vue3', async (importOriginal) => {
  const real = await importOriginal<typeof import('@inertiajs/vue3')>()
  const { defineComponent: dc, h: hh } = await import('vue')
  return {
    ...real,
    usePage: () => page,
    Head: dc({ render: () => null }),
    Link: dc({ props: { href: String }, setup: (p, { slots, attrs }) => () => hh('a', { ...attrs, href: p.href }, slots.default?.()) }),
    router: {
      post: (url: string, data?: unknown) => visits.post.push({ url, data }),
      visit: (url: string) => visits.visit.push(url),
      get: (url: string) => visits.visit.push(url),
      on: () => () => {},
    },
  }
})

const ADMIN = {
  id: 1,
  name: 'Սոս Հարությունյան',
  email: 'sos.harutyunyan@hotmail.com',
  roles: [{ key: 'admin', name_hy: 'Ադմինիստրատոր' }],
  permissions: ['clients.view', 'home.view', 'orders.view', 'service.view', 'ui.view', 'warehouse.view'],
}

function signIn(url: string, user: SharedProps['auth']['user'] = ADMIN) {
  page.url = url
  page.props = { auth: { user }, locale: 'hy', errors: {} }
}

async function render(component: unknown, locale: 'hy' | 'en' = 'hy', props: Record<string, unknown> = {}) {
  const pinia = createPinia()
  setActivePinia(pinia)
  const Root = defineComponent({ render: () => h(component as never, props) })
  const w = mount(Root, { global: { plugins: [pinia, makeI18n(locale)] }, attachTo: document.body })
  await flushPromises()
  return w
}

beforeEach(() => {
  visits.post.length = 0
  visits.visit.length = 0
})

describe('the kit page /ui', () => {
  for (const locale of ['hy', 'en'] as const) {
    it(`renders every section in ${locale.toUpperCase()}`, async () => {
      signIn('/ui')
      const UiKit = (await import('@/Pages/UiKit.vue')).default
      const w = await render(UiKit, locale)
      for (const id of ['behaviours', 'buttons', 'fields', 'autocomplete', 'segmented', 'filters', 'table', 'tree', 'badges', 'tabs', 'windows', 'toasts', 'states', 'codes'])
        expect(w.find(`#${id}`).exists(), id).toBe(true)
      expect(w.find('table').exists()).toBe(true)
      expect(w.findAll('.btn-main').length).toBeGreaterThan(0)
      // AS-001: the behaviours live, each card with its rule ids; the filter bar of the law
      expect(w.findAll('.tb-rule').length).toBeGreaterThan(40)
      expect(w.find('#behaviours [role="search"]').exists()).toBe(true)
      expect(w.text()).toContain(locale === 'hy' ? 'Պահեստամասի անունը' : 'Part name')
      w.unmount()
    })
  }
})

describe('the shell (the default layout)', () => {
  it('draws the five sidebar items (no kit link, D-AS-2), the account menu, in Armenian', async () => {
    signIn('/warehouse')
    const AppLayout = (await import('@/Layouts/AppLayout.vue')).default
    const w = await render(AppLayout)
    const items = w.findAll('#sidebar-menu .nav-link-title').map((x) => x.text())
    expect(items).toEqual(['Գլխավոր', 'Պահեստ', 'Պատվերներ', 'Տեխսպասարկում', 'Հաճախորդներ'])
    expect(w.find('a[href="/ui"]').exists()).toBe(false)
    expect(w.find('#sidebar-menu .nav-item.active a').attributes('href')).toBe('/warehouse')
    // on a phone the sidebar is collapsed until the toggler opens it
    expect(w.get('#sidebar-menu').classes()).not.toContain('show')
    await w.get('.navbar-toggler').trigger('click')
    expect(w.get('#sidebar-menu').classes()).toContain('show')
    expect(w.findAll('[aria-label="Հաշվի ընտրացանկ"]').length).toBe(2)
    w.unmount()
  })

  it('shows only the items the person may open', async () => {
    signIn('/admin', { ...ADMIN, permissions: ['home.view', 'orders.view'] })
    const AppLayout = (await import('@/Layouts/AppLayout.vue')).default
    const w = await render(AppLayout)
    expect(w.findAll('#sidebar-menu .nav-link-title').map((x) => x.text())).toEqual(['Գլխավոր', 'Պատվերներ'])
    w.unmount()
  })

  it('logs out through the server', async () => {
    signIn('/admin')
    const AccountMenu = (await import('@/Layouts/AccountMenu.vue')).default
    const w = await render(AccountMenu)
    await w.get('button[aria-haspopup="menu"]').trigger('click')
    expect(w.text()).toContain('sos.harutyunyan@hotmail.com')
    expect(w.text()).toContain('Ադմինիստրատոր')
    await w.get('[role="menuitem"]').trigger('click')
    expect(visits.post).toEqual([{ url: '/logout', data: undefined }])
    w.unmount()
  })

  it('the warehouse item carries the requests waiting for «Ելք»; one who only answers them reaches «Ելք» (B-NAV-7)', async () => {
    signIn('/service', { ...ADMIN, permissions: [...ADMIN.permissions, 'warehouse.exit'] })
    page.props.exitRequests = 3
    const AppLayout = (await import('@/Layouts/AppLayout.vue')).default
    let w = await render(AppLayout)
    const badge = w.find('#sidebar-menu a[href="/warehouse"] .badge')
    expect(badge.text()).toBe('3')
    expect(badge.attributes('aria-hidden')).toBe('true')
    expect(w.find('#sidebar-menu a[href="/warehouse"] .visually-hidden').text()).toBe('Չպատասխանված հարցումներ՝ 3')
    w.unmount()
    page.props.exitRequests = 0
    w = await render(AppLayout)
    expect(w.find('#sidebar-menu a[href="/warehouse"] .badge').exists()).toBe(false)
    w.unmount()
    signIn('/service', { ...ADMIN, permissions: ['service.view', 'warehouse.exit'] })
    page.props.exitRequests = 1
    w = await render(AppLayout)
    expect(w.find('#sidebar-menu a[href="/warehouse/exit"] .badge').text()).toBe('1')
    w.unmount()
    delete page.props.exitRequests
  })

  it('on /ui itself (reached by its address) no sidebar item is lit', async () => {
    signIn('/ui')
    const AppLayout = (await import('@/Layouts/AppLayout.vue')).default
    const w = await render(AppLayout)
    expect(w.find('#sidebar-menu .nav-item.active').exists()).toBe(false)
    expect(w.find('[aria-current="page"]').exists()).toBe(false)
    w.unmount()
  })

  for (const locale of ['hy', 'en'] as const) {
    // «Ելք» is drawn (AS-023): a tab of the warehouse, its three tabs, a request with «Պատասխանել»
    it(`«Ելք» stands in the warehouse's frame with its tabs and a request (B-EXIT-18), ${locale.toUpperCase()}`, async () => {
      signIn('/warehouse/exit', { ...ADMIN, permissions: [...ADMIN.permissions, 'warehouse.exit'] })
      page.props.exitRequests = 1
      const Page = (await import('@/Pages/Warehouse/Exit.vue')).default
      const req = {
        id: 5, at: '12.12.2026 10:00', work_order: { id: 1, number: 'T-0016', status: 'in_work', client: { id: 1, name: 'Տիգրան' } },
        car: { id: 1, plate: '35 OO 350', make: 'Changan', model: 'CS55' }, part: { id: 9, name_hy: 'Յուղ', name_en: 'Oil', oem_code: 'X-1', unit: 'լ' },
        quantity: '5', price: 4000, free: '3', places: [{ stock_id: 2, place: 'A-02-01', unplaced: false, quantity: '3', free: '3' }],
      }
      const w = await render(Page, locale, {
        tab: 'requests', counts: { requests: 1 }, requests: { data: [req], current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
        feed: null, writeOffs: null, damaged: null, damagedCount: null, reasons: ['damaged', 'lost', 'internal_use', 'other'], lowStockCount: 2,
      })
      // the design: the warehouse's title, «Ելք» chosen in its segmented track with the requests' count
      expect(w.find('.page-title').text()).toBe(locale === 'hy' ? 'Պահեստ' : 'Warehouse')
      expect(w.find('.tb-wh-tabs .active').text()).toBe(locale === 'hy' ? 'Ելք1' : 'Exit1')
      const tabs = w.findAll('[role="tab"]').map((x) => x.text())
      expect(tabs).toEqual(locale === 'hy' ? ['Հարցումներ 1', 'Վաճառք', 'Դուրսգրում'] : ['Requests 1', 'Sales', 'Write-offs'])
      expect(w.text()).toContain('T-0016')
      expect(w.text()).toContain(locale === 'hy' ? 'Պատասխանել' : 'Answer')
      expect(w.text()).toContain(locale === 'hy' ? 'Նոր վաճառք' : 'New sale')
      expect(visits.visit).toEqual([])
      w.unmount()
      delete page.props.exitRequests
    })

    it(`Home keeps its card text and has no kit button (D-AS-2), ${locale.toUpperCase()}`, async () => {
      signIn('/admin')
      const Home = (await import('@/Pages/Home.vue')).default
      const w = await render(Home, locale)
      expect(w.text()).toContain(locale === 'hy' ? 'Համակարգի կմախքը պատրաստ է' : 'The shell is ready')
      expect(w.find('.btn').exists()).toBe(false)
      expect(w.text()).not.toMatch(/UI kit/i)
      expect(visits.visit).toEqual([])
      w.unmount()
    })
  }
})

describe('the login page', () => {
  it('names an empty field in words before sending anything', async () => {
    page.url = '/login'
    page.props = { auth: { user: null }, locale: 'hy', errors: {} }
    const Login = (await import('@/Pages/Auth/Login.vue')).default
    const w = await render(Login)
    await w.get('form').trigger('submit')
    expect(w.text()).toContain('Գրեք էլ. փոստը')
    expect(w.text()).toContain('Գրեք գաղտնաբառը')
    expect(w.find('input[type="email"]').attributes('aria-invalid')).toBe('true')
    w.unmount()
  })

  it('the password eye shows the state: crossed while hidden, open while visible (B-FIELD-9, G-UX-23)', async () => {
    page.url = '/login'
    page.props = { auth: { user: null }, locale: 'hy', errors: {} }
    const Login = (await import('@/Pages/Auth/Login.vue')).default
    const w = await render(Login)
    const pw = () => w.get('input[autocomplete="current-password"]')
    const eye = () => w.get('button[aria-label="Ցույց տալ գաղտնաբառը"], button[aria-label="Թաքցնել գաղտնաբառը"]')
    expect(pw().attributes('type')).toBe('password')
    expect(eye().find('.tabler-icon-eye-off').exists()).toBe(true)
    expect(eye().find('.tabler-icon-eye').exists()).toBe(false)
    expect(eye().attributes('aria-label')).toBe('Ցույց տալ գաղտնաբառը')
    await eye().trigger('click')
    expect(pw().attributes('type')).toBe('text')
    expect(eye().find('.tabler-icon-eye').exists()).toBe(true)
    expect(eye().find('.tabler-icon-eye-off').exists()).toBe(false)
    expect(eye().attributes('aria-label')).toBe('Թաքցնել գաղտնաբառը')
    expect(eye().attributes('title')).toBe('Թաքցնել գաղտնաբառը')
    w.unmount()
  })

  it('shows the error the server sent with the redirect (a switched-off account)', async () => {
    page.url = '/login'
    page.props = { auth: { user: null }, locale: 'hy', errors: { email: 'Այս հաշիվն անջատված է։ Դիմեք ադմինիստրատորին։' } }
    const Login = (await import('@/Pages/Auth/Login.vue')).default
    const w = await render(Login)
    expect(w.text()).toContain('Այս հաշիվն անջատված է')
    w.unmount()
  })
})
