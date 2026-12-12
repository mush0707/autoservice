<script setup lang="ts">
/** The shell — the default layout of every page but the login (resources/js/app.ts). Tabler's vertical layout as the
 *  approved design draws it (AS-003): a light sidebar with the logo's and the service's name placeholders, the current
 *  section tinted. The sidebar (collapses under its bar below 992 px, as Tabler does), the top bar with the account on a desktop, the page.
 *  A new page's content fades in 4 px (--motion-base) while the shell stays still; a partial reload or a filter change
 *  of the same page never replays it (B-PAGE-7, -8). The menu closes on a route change (B-NAV-4); its items press with
 *  a tint (B-PRESS-2).
 *  Layout (AS-012): below 992 px the top bar is a three-column grid — the toggler on the start gutter, the brand centred
 *  on the screen, the account on the end gutter (B-LAYOUT-1, -10); its three controls share one height (B-LAYOUT-7); the
 *  menu's items keep their icons at every width (B-LAYOUT-8) and stand on the gutter with their tint outside it
 *  (B-LAYOUT-2); the sidebar's brand and items share one line on a desktop.
 *  The demo's removal (AS-026, B-DEMO-6) stands before the account in both top bars, only while there is a demo. */
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, usePage } from '@inertiajs/vue3'
import { IconMenu2, IconX } from '@tabler/icons-vue'
import { NAV, isActive, navBadge } from './nav'
import AccountMenu from './AccountMenu.vue'
import DemoButton from './DemoButton.vue'
import { vPress } from '@/ui/press'
import { pressNavigate } from '@/ui/navigate'
import { useOutside } from '@/ui/useOutside'

const { t } = useI18n()
const page = usePage()
const menuOpen = ref(false)
const menuRoot = ref<HTMLElement | null>(null)
watch(() => page.url, () => (menuOpen.value = false))
// B-NAV-4: the phone menu is a popover — a choice, Escape, an outside press or a route change close it
useOutside(menuRoot, menuOpen, () => (menuOpen.value = false))

/* B-PAGE-7, -8, B-MOTION-23: a new page's content enters once; Back / Forward (a history move) never replays it */
const enters = ref(true)
let fromHistory = false
const onPop = () => (fromHistory = true)
window.addEventListener('popstate', onPop)
onBeforeUnmount(() => window.removeEventListener('popstate', onPop))
watch(
  () => page.component,
  () => {
    enters.value = !fromHistory
    fromHistory = false
  },
  { flush: 'sync' },
)
const can = (key: string) => page.props.auth.user?.permissions.includes(key) ?? false
const items = computed(() =>
  NAV.flatMap((n) => {
    const alt = 'alt' in n ? n.alt : null
    const to = can(n.permission) ? n.to : alt && can(alt.permission) ? alt.to : null
    return to ? [{ ...n, to, count: navBadge(page.props, 'badge' in n ? n.badge : undefined) }] : []
  }),
)
const active = (to: string, exact?: boolean) => isActive(page.url, to, exact)
</script>

<template>
  <div class="page">
    <a class="visually-hidden-focusable position-absolute m-2 btn" href="#main">{{ t('app.skip') }}</a>
    <aside class="navbar navbar-vertical navbar-expand-lg tb-sidebar">
      <div ref="menuRoot" class="container-fluid">
        <button
          class="navbar-toggler btn btn-icon border tb-bar-control"
          type="button"
          :aria-expanded="menuOpen"
          aria-controls="sidebar-menu"
          :aria-label="t('nav.menu')"
          @click="menuOpen = !menuOpen"
        >
          <IconX v-if="menuOpen" :size="20" />
          <IconMenu2 v-else :size="20" />
        </button>
        <div class="navbar-brand">
          <Link href="/admin" class="d-flex align-items-center gap-2 text-reset text-decoration-none tb-bar-control">
            <span class="tb-logo-slot" aria-hidden="true">{{ t('brand.logo') }}</span>
            <span class="tb-brand-name">{{ t('brand.name') }}</span>
          </Link>
        </div>
        <div class="navbar-nav flex-row gap-2 d-lg-none tb-topbar-end">
          <DemoButton compact />
          <AccountMenu compact />
        </div>
        <div id="sidebar-menu" class="collapse navbar-collapse" :class="{ show: menuOpen }">
          <ul class="navbar-nav pt-lg-3">
            <li v-for="n in items" :key="n.to" class="nav-item" :class="{ active: active(n.to, 'exact' in n && n.exact) }">
              <a v-press.tint class="nav-link" :href="n.to" :aria-current="active(n.to, 'exact' in n && n.exact) ? 'page' : undefined" @click="pressNavigate($event, n.to)">
                <span class="nav-link-icon"><component :is="n.icon" :size="20" stroke-width="1.75" /></span>
                <span class="nav-link-title">{{ t(n.key) }}</span>
                <template v-if="n.count">
                  <span class="badge bg-orange text-orange-fg tb-num ms-auto tb-nav-badge" :title="t('ex.nav.badge', { n: n.count })" aria-hidden="true">{{ n.count }}</span>
                  <span class="visually-hidden">{{ t('ex.nav.badge', { n: n.count }) }}</span>
                </template>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </aside>
    <header class="navbar navbar-expand-md d-none d-lg-flex d-print-none">
      <div class="container-xl">
        <div class="navbar-nav flex-row align-items-center gap-2 order-md-last ms-auto">
          <DemoButton />
          <AccountMenu />
        </div>
      </div>
    </header>
    <div id="main" :key="page.component" class="page-wrapper" :class="{ 'tb-page-enter': enters }" tabindex="-1">
      <slot />
    </div>
  </div>
</template>
