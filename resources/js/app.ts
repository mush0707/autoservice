import { createApp, h, type DefineComponent } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { createPinia } from 'pinia'
import '@tabler/core/dist/css/tabler.min.css'
import '../css/motion.css'
import '../css/app.css'
import { i18n, syncLocaleCookie } from './i18n'
import AppLayout from './Layouts/AppLayout.vue'
import { usePrefs } from './stores/prefs'
import { TGuardHost, TToastHost, kit } from './ui'

const pages = import.meta.glob<{ default: DefineComponent }>('./Pages/**/*.vue')

/** Every page is answered by a Laravel controller through Inertia (D-PX-973); the shell is the default layout,
 *  the pages under Auth/ stand alone. */
void createInertiaApp({
  title: (title) => (title ? `${title} · ${i18n.global.t('app.name')}` : i18n.global.t('app.name')),
  resolve: async (name) => {
    const page = pages[`./Pages/${name}.vue`]
    if (!page) throw new Error(`No page resources/js/Pages/${name}.vue`)
    return (await page()).default
  },
  layout: (name) => (name.startsWith('Auth/') ? null : AppLayout),
  setup({ el, App, props, plugin }) {
    syncLocaleCookie()
    const app = createApp({ render: () => [h(App, props), h(TToastHost), h(TGuardHost)] })
    app.use(plugin).use(createPinia()).use(i18n).use(kit)
    usePrefs()
    app.mount(el)
  },
  progress: { color: '#066fd1' },
})
