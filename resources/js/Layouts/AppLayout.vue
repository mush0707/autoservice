<script setup lang="ts">
/** The shell — the default layout of every page but the login (resources/js/app.ts). Tabler's vertical layout: the
 *  sidebar (collapses under its bar below 992 px, as Tabler does), the top bar with the account on a desktop, the page.
 *  A new page's content fades in 4 px (--motion-base) while the shell stays still; a partial reload or a filter change
 *  of the same page never replays it (B-PAGE-7, -8). The menu closes on a route change (B-NAV-4); its items press with
 *  a tint (B-PRESS-2). */
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, usePage } from '@inertiajs/vue3'
import { IconMenu2, IconX, IconComponents } from '@tabler/icons-vue'
import { KIT, NAV, isActive } from './nav'
import AccountMenu from './AccountMenu.vue'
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
const items = computed(() => NAV.filter((n) => can(n.permission)))
const active = (to: string, exact?: boolean) => isActive(page.url, to, exact)
</script>

<template>
  <div class="page">
    <a class="visually-hidden-focusable position-absolute m-2 btn" href="#main">{{ t('app.skip') }}</a>
    <aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
      <div ref="menuRoot" class="container-fluid">
        <button
          class="navbar-toggler btn btn-icon border"
          type="button"
          :aria-expanded="menuOpen"
          aria-controls="sidebar-menu"
          :aria-label="t('nav.menu')"
          @click="menuOpen = !menuOpen"
        >
          <IconX v-if="menuOpen" :size="20" />
          <IconMenu2 v-else :size="20" />
        </button>
        <div class="navbar-brand navbar-brand-autodark">
          <Link href="/" class="d-flex align-items-center gap-2 text-reset text-decoration-none">
            <svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true">
              <rect width="28" height="28" rx="7" fill="currentColor" opacity=".16" />
              <path d="M7 17.5h14M9 17.5l1.6-4.6a2 2 0 0 1 1.9-1.4h3a2 2 0 0 1 1.9 1.4l1.6 4.6v2.5H9z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
            </svg>
            <span>{{ t('app.name') }}</span>
          </Link>
        </div>
        <div class="navbar-nav flex-row d-lg-none">
          <AccountMenu compact />
        </div>
        <div id="sidebar-menu" class="collapse navbar-collapse" :class="{ show: menuOpen }">
          <ul class="navbar-nav pt-lg-3">
            <li v-for="n in items" :key="n.to" class="nav-item" :class="{ active: active(n.to, 'exact' in n && n.exact) }">
              <a v-press.tint class="nav-link" :href="n.to" :aria-current="active(n.to, 'exact' in n && n.exact) ? 'page' : undefined" @click="pressNavigate($event, n.to)">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><component :is="n.icon" :size="20" stroke-width="1.75" /></span>
                <span class="nav-link-title">{{ t(n.key) }}</span>
              </a>
            </li>
          </ul>
          <ul v-if="can(KIT.permission)" class="navbar-nav mt-lg-auto pb-lg-3">
            <li class="nav-item" :class="{ active: active(KIT.to) }">
              <a v-press.tint class="nav-link" :href="KIT.to" :aria-current="active(KIT.to) ? 'page' : undefined" @click="pressNavigate($event, KIT.to)">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><IconComponents :size="20" stroke-width="1.75" /></span>
                <span class="nav-link-title">{{ t(KIT.key) }}</span>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </aside>
    <header class="navbar navbar-expand-md d-none d-lg-flex d-print-none">
      <div class="container-xl">
        <div class="navbar-nav flex-row order-md-last ms-auto">
          <AccountMenu />
        </div>
      </div>
    </header>
    <div id="main" :key="page.component" class="page-wrapper" :class="{ 'tb-page-enter': enters }" tabindex="-1">
      <slot />
    </div>
  </div>
</template>
