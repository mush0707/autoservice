<script setup lang="ts">
/** The account (the approved design, AS-003): a bordered button with the avatar, the name and the role (the name hidden
 *  on a phone); its menu holds the person, the theme and the language as segmented controls, and «Ելք». It drops 4 px
 *  with a fade (`tb-pop`, B-ROWACT-10); Escape / an outside press / a route change close it (B-NAV-4). */
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, usePage } from '@inertiajs/vue3'
import { IconChevronDown, IconLogout, IconMoon, IconSun } from '@tabler/icons-vue'
import { usePrefs } from '@/stores/prefs'
import { setLocale, type Locale } from '@/i18n'
import { useOutside } from '@/ui/useOutside'
import { TSegmented, vPress, type SegmentedOption } from '@/ui'

defineProps<{ compact?: boolean }>()
const { t, locale } = useI18n()
const page = usePage()
const user = computed(() => page.props.auth.user)
const prefs = usePrefs()
const open = ref(false)
const root = ref<HTMLElement | null>(null)
useOutside(root, open, () => (open.value = false))
watch(() => page.url, () => (open.value = false))

const initials = computed(() =>
  (user.value?.name ?? '?')
    .split(/\s+/)
    .map((w) => w[0])
    .join('')
    .slice(0, 2)
    .toUpperCase(),
)
const role = computed(() => user.value?.roles[0]?.name_hy ?? '')
const themes = computed<SegmentedOption[]>(() => [
  { value: 'light', label: t('account.light'), icon: IconSun },
  { value: 'dark', label: t('account.dark'), icon: IconMoon },
])
const langs: SegmentedOption[] = [
  { value: 'hy', label: 'Հայերեն' },
  { value: 'en', label: 'English' },
]
const theme = computed({ get: () => prefs.theme as string, set: (v: string) => (prefs.theme = v === 'dark' ? 'dark' : 'light') })
const lang = computed({ get: () => String(locale.value), set: (v: string) => setLocale(v as Locale) })
/** The session ends on the server (POST /logout), which sends the person to the login with «Դուք դուրս եկաք». */
function logout() {
  open.value = false
  router.post('/logout')
}
</script>

<template>
  <div ref="root" class="nav-item position-relative">
    <button
      v-press
      type="button"
      class="btn tb-account"
      :aria-expanded="open"
      aria-haspopup="menu"
      :aria-label="t('account.menu')"
      @click="open = !open"
    >
      <span class="avatar avatar-sm tb-avatar">{{ initials }}</span>
      <span v-if="!compact" class="d-none d-sm-flex flex-column align-items-start lh-sm text-start">
        <span class="fw-medium">{{ user?.name }}</span>
        <span class="small text-secondary">{{ role }}</span>
      </span>
      <IconChevronDown :size="16" class="text-secondary" aria-hidden="true" />
    </button>
    <div v-if="open" class="dropdown-menu dropdown-menu-end show end-0 tb-pop tb-account-menu" role="menu">
      <div class="d-flex gap-3 align-items-center px-3 pt-2 pb-3">
        <span class="avatar tb-avatar">{{ initials }}</span>
        <div class="min-w-0">
          <div class="fw-bold">{{ user?.name }}</div>
          <div class="small text-secondary text-truncate">{{ user?.email }}</div>
          <span v-if="role" class="badge bg-blue-lt mt-1">{{ role }}</span>
        </div>
      </div>
      <div class="dropdown-divider" />
      <div class="px-3 py-2">
        <div class="small text-secondary mb-2">{{ t('account.theme') }}</div>
        <TSegmented v-model="theme" :options="themes" :label="t('account.theme')" />
      </div>
      <div class="px-3 pt-2 pb-3">
        <div class="small text-secondary mb-2">{{ t('account.language') }}</div>
        <TSegmented v-model="lang" :options="langs" :label="t('account.language')" />
      </div>
      <div class="dropdown-divider" />
      <button type="button" class="dropdown-item" role="menuitem" @click="logout"><IconLogout :size="18" class="dropdown-item-icon" />{{ t('account.logout') }}</button>
    </div>
  </div>
</template>
