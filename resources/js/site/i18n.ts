import { createI18n } from 'vue-i18n'
import siteHy from '@/i18n/site-hy'
import ru from '@/i18n/ru'
import type { SiteLocale } from './api/types'
import type { Translate } from './api/mock/requests'

/**
 * The site's own vue-i18n (AS-024): Armenian and Russian; a key with no Russian shows the Armenian (Q1 (a), B-SITE-5).
 * The management's i18n (`resources/js/i18n/index.ts`, HY + EN) is not loaded on the site.
 */
export const siteI18n = createI18n({
  legacy: false,
  locale: 'hy',
  fallbackLocale: 'hy',
  missingWarn: false,
  fallbackWarn: false,
  messages: { hy: { site: siteHy }, ru } as unknown as Record<string, never>,
})

export function setSiteLocale(l: SiteLocale) {
  siteI18n.global.locale.value = l
  if (typeof document !== 'undefined') document.documentElement.lang = l
}

/** A translator for one language — the mock answers in the visitor's language as the server will. */
export function translator(locale: SiteLocale): Translate {
  return (key, params) => siteI18n.global.t(key, params ?? {}, { locale })
}
