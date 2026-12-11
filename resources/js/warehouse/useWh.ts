import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { usePage } from '@inertiajs/vue3'
import { formatMoney } from '@/ui/logic/money'
import { fmtQty, pick } from './logic'
import type { Flash } from './types'

/** The warehouse pages' shared words: the person's language, units, names, quantities with their unit, money, the keys
 *  the person holds (a button shows only when its route's permission is held — CLAUDE.md rule 2). */
export function useWh() {
  const { t, locale } = useI18n()
  const page = usePage()
  const en = computed(() => locale.value === 'en')
  const unit = (u: string) => {
    const key = `wh.units.${u}`
    const s = t(key)
    return s === key ? u : s
  }
  const name = (p: { name_hy: string; name_en?: string | null }) => pick(p, en.value)
  const qty = (q: string | number, u: string) => `${fmtQty(q)} ${unit(u)}`
  /** D-AS-16, B-STOCK-25: «Քանակը պետք է ամբողջ թիվ լինի (հատ)» — the server's words for the same refusal. */
  const wholeErr = (u: string) => t('wh.putWin.qtyWhole', { unit: unit(u) })
  const money = (n: number | null | undefined) => (n ? formatMoney(n) : '—')
  const can = (key: string) => page.props.auth.user?.permissions.includes(key) ?? false
  const flash = computed(() => (page.props.flash ?? null) as Flash | null)
  return { t, en, unit, name, qty, wholeErr, money, can, flash }
}
