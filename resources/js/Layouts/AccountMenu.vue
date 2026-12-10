<script setup lang="ts">
/** The account: the person's name and role, the theme, the language, and «Դուրս գալ». */
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, usePage } from '@inertiajs/vue3'
import { IconLanguage, IconLogout, IconMoon, IconSun } from '@tabler/icons-vue'
import { usePrefs } from '@/stores/prefs'
import { setLocale, type Locale } from '@/i18n'
import { useOutside } from '@/ui/useOutside'

defineProps<{ compact?: boolean }>()
const { t, locale } = useI18n()
const page = usePage()
const user = computed(() => page.props.auth.user)
const prefs = usePrefs()
const open = ref(false)
const root = ref<HTMLElement | null>(null)
useOutside(root, open, () => (open.value = false))

const initials = computed(() =>
  (user.value?.name ?? '?')
    .split(/\s+/)
    .map((w) => w[0])
    .join('')
    .slice(0, 2)
    .toUpperCase(),
)
const role = computed(() => user.value?.roles[0]?.name_hy ?? '')
function lang(l: Locale) {
  setLocale(l)
}
/** The session ends on the server (POST /logout), which sends the person to the login. */
function logout() {
  open.value = false
  router.post('/logout')
}
</script>

<template>
  <div ref="root" class="nav-item dropdown position-relative">
    <button
      type="button"
      class="nav-link d-flex lh-1 p-0 px-2 border-0 bg-transparent text-reset"
      :aria-expanded="open"
      aria-haspopup="menu"
      :aria-label="t('account.menu')"
      @click="open = !open"
    >
      <span class="avatar avatar-sm">{{ initials }}</span>
      <div v-if="!compact" class="d-none d-xl-block ps-2 text-start">
        <div>{{ user?.name }}</div>
        <div class="mt-1 small text-secondary">{{ role }}</div>
      </div>
    </button>
    <div v-if="open" class="dropdown-menu dropdown-menu-end dropdown-menu-arrow show end-0 tb-pop" style="min-width: 15rem" role="menu">
      <div class="dropdown-header">{{ user?.email }}</div>
      <div class="px-3 py-2">
        <div class="tb-kit-label">{{ t('account.theme') }}</div>
        <div class="btn-group w-100" role="group" :aria-label="t('account.theme')">
          <button type="button" class="btn btn-sm" :class="prefs.theme === 'light' ? 'btn-main' : 'btn-quiet'" :aria-pressed="prefs.theme === 'light'" @click="prefs.theme = 'light'">
            <IconSun :size="16" class="me-1" />{{ t('account.light') }}
          </button>
          <button type="button" class="btn btn-sm" :class="prefs.theme === 'dark' ? 'btn-main' : 'btn-quiet'" :aria-pressed="prefs.theme === 'dark'" @click="prefs.theme = 'dark'">
            <IconMoon :size="16" class="me-1" />{{ t('account.dark') }}
          </button>
        </div>
      </div>
      <div class="px-3 py-2">
        <div class="tb-kit-label"><IconLanguage :size="14" /> {{ t('account.language') }}</div>
        <div class="btn-group w-100" role="group" :aria-label="t('account.language')">
          <button type="button" class="btn btn-sm" :class="locale === 'hy' ? 'btn-main' : 'btn-quiet'" :aria-pressed="locale === 'hy'" lang="hy" @click="lang('hy')">Հայերեն</button>
          <button type="button" class="btn btn-sm" :class="locale === 'en' ? 'btn-main' : 'btn-quiet'" :aria-pressed="locale === 'en'" lang="en" @click="lang('en')">English</button>
        </div>
      </div>
      <div class="dropdown-divider" />
      <button type="button" class="dropdown-item" role="menuitem" @click="logout"><IconLogout :size="16" class="dropdown-item-icon" />{{ t('account.logout') }}</button>
    </div>
  </div>
</template>
