import { createApp, h, type DefineComponent } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import '../css/motion.css'
import '../css/site.css'
import { siteI18n } from './site/i18n'
import SiteLayout from './site/components/SiteLayout.vue'
import { vPress } from './ui/press'

const pages = import.meta.glob<{ default: DefineComponent }>('./Pages/Site/**/*.vue')

/**
 * The public site's bundle (AS-024, B-SITE-3): its own Inertia app, look and i18n (HY + RU), no Tabler; the persistent
 * layout keeps the assistant's chat across the site's pages (B-SITE-25). The management's bundle is `app.ts`.
 */
void createInertiaApp({
  title: (title) => (title ? `${title} · XYZ Motors` : 'XYZ Motors'),
  resolve: async (name) => {
    const page = pages[`./Pages/${name}.vue`]
    if (!page) throw new Error(`No page resources/js/Pages/${name}.vue`)
    const c = (await page()).default
    c.layout ??= SiteLayout
    return c
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) }).use(plugin).use(siteI18n).directive('press', vPress).mount(el)
  },
  progress: { color: '#dd0b14' },
})
