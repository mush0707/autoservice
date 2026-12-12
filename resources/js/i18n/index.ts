import { createI18n } from 'vue-i18n'
import hy from './hy'
import en from './en'

export type Locale = 'hy' | 'en'
export const LOCALES: Locale[] = ['hy', 'en']
const KEY = 'tb.locale'

function stored(): Locale {
  try {
    const v = localStorage.getItem(KEY)
    return v === 'en' ? 'en' : 'hy'
  } catch {
    return 'hy'
  }
}

// the public site's texts (hy.site) belong to the site's own bundle (resources/js/site/i18n.ts), not to the management
const { site: _site, ...hyApp } = hy
void _site

export const i18n = createI18n({
  legacy: false,
  locale: stored(),
  fallbackLocale: 'hy',
  messages: { hy: hyApp, en },
})

/** The server's messages (validation, login) follow the cookie `locale` (app/Http/Middleware/SetLocale.php). */
export function syncLocaleCookie(l: string = String(i18n.global.locale.value)) {
  document.cookie = `locale=${l}; path=/; max-age=31536000; SameSite=Lax`
  document.documentElement.lang = l
}

export function setLocale(l: Locale) {
  i18n.global.locale.value = l
  syncLocaleCookie(l)
  try {
    localStorage.setItem(KEY, l)
  } catch {
    /* private mode: the choice lasts this visit only */
  }
}
