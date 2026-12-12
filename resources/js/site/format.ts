import type { I18nText, SiteLocale } from './api/types'

/** Whole drams as a person reads them: «16 900 000 ֏» (a no-break space between the groups). */
export function money(drams: number): string {
  return `${String(Math.round(drams)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')} ֏`
}

/** A text in the visitor's language, the Armenian when it has no Russian yet (Q1 (a), B-SITE-5). */
export function tx(text: I18nText | null | undefined, locale: SiteLocale): string {
  if (!text) return ''
  return (locale === 'ru' && text.ru) || text.hy
}

/** An address of the site in a language: `/cars` → `/ru/cars` (B-SITE-1). */
export function localePath(path: string, locale: SiteLocale): string {
  const clean = path.startsWith('/') ? path : `/${path}`
  if (locale !== 'ru') return clean
  return clean === '/' ? '/ru' : `/ru${clean}`
}

/** The same page in the other language (P11: «ՀԱՅ / РУС» keeps the page and its query). */
export function switchLocalePath(url: string, to: SiteLocale): string {
  const [path, query = ''] = url.split('?')
  const bare = (path ?? '/').replace(/^\/ru(?=\/|$)/, '') || '/'
  return localePath(bare, to) + (query ? `?${query}` : '')
}

/** `tel:` for a phone as written; a placeholder's X digits stay as they are. */
export function telHref(phone: string): string {
  return `tel:${phone.replace(/[^\d+X]/g, '')}`
}

/** Today as YYYY-MM-DD in the visitor's time. */
export function today(d = new Date()): string {
  const p = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
}
