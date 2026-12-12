<script setup lang="ts">
import { IconArrowUp, IconBrandFacebook, IconBrandInstagram, IconMenu2, IconPhone, IconX } from '@tabler/icons-vue'
import { usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useLayer } from '@/ui/useLayer'
import { vPress } from '@/ui/press'
import { setApiLocale } from '../api'
import type { SiteLocale } from '../api/types'
import { switchLocalePath, telHref } from '../format'
import { setSiteLocale } from '../i18n'
import { onceThisVisit, useEnvironment, useSettings, useSite } from '../useSite'
import ChatPanel from '../chat/ChatPanel.vue'
import { chat, openChat } from '../chat/store'
import SiteLink from './SiteLink.vue'
import Spark from './Spark.vue'

/**
 * The public site's frame (AS-024; the design's header, footer, phone menu, «Վերև», the assistant): persistent across the
 * site's pages, so the chat keeps its conversation (B-SITE-25). The theme and the device follow the visitor's system
 * (B-SITE-6); the language is the address's (B-SITE-1). On the home page the assistant glides block by block with the
 * scroll and says one line per block, hidden while a form is filled (B-SITE-12); elsewhere it rests in the corner.
 */
const page = usePage()
const { t, locale } = useSite()
const settings = useSettings()
const { device, dark, reduced } = useEnvironment()
watch(locale, (l) => {
  setSiteLocale(l)
  setApiLocale(l)
}, { immediate: true })

const NAV = [
  { to: '/', key: 'home', exact: true },
  { to: '/cars', key: 'cars' },
  { to: '/parts', key: 'parts' },
  { to: '/accessories', key: 'acc' },
  { to: '/services', key: 'services' },
  { to: '/about', key: 'about' },
  { to: '/contacts', key: 'contacts' },
]
const path = computed(() => (page.url.split('?')[0] ?? '/').replace(/^\/ru(?=\/|$)/, '') || '/')
const isOn = (n: { to: string; exact?: boolean }) => (n.exact ? path.value === n.to : path.value === n.to || path.value.startsWith(`${n.to}/`))
const isHome = computed(() => page.component === 'Site/Home')

// the phone menu (the design's dark full-screen menu)
const menu = ref(false)
const menuPanel = ref<HTMLElement | null>(null)
useLayer(menu, menuPanel, () => (menu.value = false), () => true, 'sheet')
watch(() => page.url, () => (menu.value = false))

// the assistant's guide on the home page (B-SITE-12)
const block = ref('hero')
const gy = ref(200)
const typing = ref(false)
const scrolled = ref(false)
const LINES: Record<string, string> = { cars: 'site.guide.cars', about: 'site.guide.about', tiles: 'site.guide.tiles', map: 'site.guide.map' }
let raf = 0
function measure() {
  raf = 0
  scrolled.value = window.scrollY > 600
  if (!isHome.value) return
  const mid = window.innerHeight * 0.45
  let current = 'hero'
  let el: Element | null = null
  for (const b of document.querySelectorAll<HTMLElement>('[data-b]')) {
    if (b.getBoundingClientRect().top <= mid) {
      current = b.dataset.b ?? current
      el = b
    }
  }
  if (current !== block.value && el) {
    block.value = current
    const top = el.getBoundingClientRect().top + 24
    const hdr = device.value === 'm' ? 110 : 130
    gy.value = Math.round(Math.min(Math.max(top, hdr), window.innerHeight - 160))
  }
}
const onScroll = () => {
  if (!raf) raf = requestAnimationFrame(measure)
}
const isField = (e: Event) => {
  const el = e.target as HTMLElement | null
  return !!el?.matches?.('input, select, textarea') && !el.closest('.cp')
}
const onFocusIn = (e: FocusEvent) => (typing.value = isField(e))
const onFocusOut = () => (typing.value = false)
onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true })
  document.addEventListener('focusin', onFocusIn)
  document.addEventListener('focusout', onFocusOut)
  measure()
  // P1m (D-AS-38): a phone opens the home page as the chat, once a visit (B-SITE-27)
  if (isHome.value && device.value === 'm' && onceThisVisit('site.phoneChat')) {
    chat.intro = true
    openChat()
  }
})
onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
  document.removeEventListener('focusin', onFocusIn)
  document.removeEventListener('focusout', onFocusOut)
  if (raf) cancelAnimationFrame(raf)
})
watch(() => page.url, () => {
  block.value = 'hero'
  requestAnimationFrame(measure)
})

const guideShown = computed(() => isHome.value && block.value !== 'hero' && !chat.open && !menu.value)
const launcherShown = computed(() => !chat.open && !menu.value && !isHome.value)
const otherLocale = computed<SiteLocale>(() => (locale.value === 'ru' ? 'hy' : 'ru'))
const toTop = () => window.scrollTo({ top: 0, behavior: reduced.value ? 'auto' : 'smooth' })
</script>

<template>
  <div class="st" :class="[`dv-${device}`, { dk: dark }]">
    <a class="vh" href="#site-main">{{ t('site.nav.home') }}</a>
    <header class="hdr">
      <div class="tb"><div class="wrap">
        <span class="dl">{{ device === 'm' ? t('site.brandSub') : t('site.dealer') }}</span>
        <span class="sp" />
        <a v-if="device !== 'm'" href="#" aria-label="Facebook" class="ph"><IconBrandFacebook :size="16" /></a>
        <a v-if="device !== 'm'" href="#" aria-label="Instagram" class="ph"><IconBrandInstagram :size="16" /></a>
        <a class="ph" :href="telHref(settings?.phone ?? '')" :aria-label="t('site.common.call')"><IconPhone :size="14" /><span v-if="device !== 'm'">{{ settings?.phone }}</span></a>
        <span class="lang" role="group" :aria-label="t('site.nav.lang')">
          <a :href="switchLocalePath(page.url, 'hy')" :class="{ on: locale === 'hy' }" :aria-current="locale === 'hy' ? 'true' : undefined" lang="hy">ՀԱՅ</a>
          <a :href="switchLocalePath(page.url, 'ru')" :class="{ on: locale === 'ru' }" :aria-current="locale === 'ru' ? 'true' : undefined" lang="ru">РУС</a>
        </span>
      </div></div>
      <div class="mb"><div class="wrap">
        <SiteLink class="logo" to="/" :aria-label="settings?.name ?? 'XYZ Motors'"><span class="xyz" aria-hidden="true"><b>XYZ</b><i>MOTORS</i></span><span class="ls">{{ t('site.brandSub') }}</span></SiteLink>
        <span class="sp" />
        <nav class="nav" :aria-label="t('site.nav.main')">
          <SiteLink v-for="n in NAV" :key="n.key" :to="n.to" :class="{ on: isOn(n) }" :aria-current="isOn(n) ? 'page' : undefined">{{ t(`site.nav.${n.key}`) }}</SiteLink>
        </nav>
        <button v-press type="button" class="ib burger" :aria-label="t('site.nav.menu')" :aria-expanded="menu" @click="menu = true"><IconMenu2 :size="22" /></button>
      </div></div>
    </header>

    <div v-if="menu" ref="menuPanel" class="pmenu" role="dialog" aria-modal="true" :aria-label="t('site.nav.menu')" tabindex="-1">
      <div class="row between"><span class="xyz" aria-hidden="true"><b>XYZ</b><i>MOTORS</i></span><button v-press type="button" class="ib xb" :aria-label="t('site.nav.close')" @click="menu = false"><IconX :size="20" /></button></div>
      <nav class="pl" :aria-label="t('site.nav.main')">
        <SiteLink v-for="n in NAV" :key="n.key" :to="n.to" :class="{ on: isOn(n) }">{{ t(`site.nav.${n.key}`) }}</SiteLink>
      </nav>
      <a class="pill" :href="telHref(settings?.phone ?? '')"><IconPhone :size="16" />{{ settings?.phone }}</a>
      <span class="lang" :aria-label="t('site.nav.lang')"><a :href="switchLocalePath(page.url, otherLocale)" :lang="otherLocale">{{ otherLocale === 'ru' ? 'РУС' : 'ՀԱՅ' }}</a></span>
    </div>

    <main id="site-main"><slot /></main>

    <footer class="foot">
      <div class="wrap cols">
        <div class="col">
          <SiteLink class="logo" to="/" :aria-label="settings?.name ?? 'XYZ Motors'"><span class="xyz" aria-hidden="true"><b>XYZ</b><i>MOTORS</i></span><span class="ls">{{ t('site.brandSub') }}</span></SiteLink>
          <span>{{ t('site.dealer') }}</span>
          <span>{{ settings ? (locale === 'ru' && settings.address.ru) || settings.address.hy : '' }}</span>
          <a :href="telHref(settings?.phone ?? '')"><b>{{ settings?.phone }}</b></a>
          <span>{{ t('site.foot.email') }}</span>
        </div>
        <div><div class="ft">{{ t('site.foot.menu') }}</div>
          <ul><li v-for="n in NAV" :key="n.key"><SiteLink :to="n.to">{{ t(`site.nav.${n.key}`) }}</SiteLink></li></ul>
        </div>
        <div><div class="ft">{{ t('site.foot.hours') }}</div>
          <div class="hrs"><template v-for="h in settings?.hours ?? []" :key="h.days.hy"><span>{{ (locale === 'ru' && h.days.ru) || h.days.hy }}</span><b>{{ (locale === 'ru' && h.time.ru) || h.time.hy }}</b></template></div>
        </div>
      </div>
      <div class="lc"><div class="wrap"><span>{{ t('site.foot.rights', { year: new Date().getFullYear(), name: settings?.name ?? '' }) }}</span></div></div>
    </footer>

    <Transition name="fade">
      <button v-if="scrolled && !chat.open" v-press type="button" class="totop" :aria-label="t('site.nav.toTop')" @click="toTop"><IconArrowUp :size="20" /></button>
    </Transition>

    <div v-if="isHome" class="guide" :class="{ off: !guideShown || typing }" :style="{ '--gy': `${gy}px` }" :aria-hidden="!guideShown || typing">
      <button v-if="LINES[block]" v-press type="button" class="gb" :tabindex="guideShown && !typing ? 0 : -1" @click="openChat()">{{ t(LINES[block]!) }}</button>
      <button v-press type="button" class="gch" :aria-label="t('site.guide.open')" :tabindex="guideShown && !typing ? 0 : -1" @click="openChat()">
        <Spark :size="device === 'm' ? 48 : 64" />
        <span v-if="chat.unread" class="unread" :aria-label="t('site.chat.unread')">{{ chat.unread }}</span>
      </button>
    </div>
    <Transition name="fade">
      <button v-if="launcherShown" v-press type="button" class="lnch" :aria-label="t('site.chat.open')" @click="openChat()">
        <Spark :size="64" />
        <span v-if="chat.unread" class="unread" :aria-label="t('site.chat.unread')">{{ chat.unread }}</span>
      </button>
    </Transition>
    <Transition name="chat">
      <ChatPanel v-if="chat.open" :phone="device === 'm'" />
    </Transition>
    <div id="site-layer" />
  </div>
</template>
