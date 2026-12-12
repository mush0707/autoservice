import { useWh } from '@/warehouse/useWh'
import { formatMoney } from '@/ui/logic/money'
import { WO_TONE, carTitle } from './logic'
import type { WoStatus } from './types'

/** Հաճախորդներ / Տեխսպասարկում's shared words (AS-022): the warehouse's (the language, units, the person's keys) and the
 *  section's own — a work order's status and its tone (B-WORK-4), a car's title, money in drams («12 500 ֏», «0 ֏»). */
export function useCs() {
  const wh = useWh()
  const statusText = (s: WoStatus) => wh.t(`cs.service.status.${s}`)
  const tone = (s: WoStatus) => WO_TONE[s]
  const dram = (n: number | null | undefined) => formatMoney(n ?? 0)
  const lib = (x: { name_hy: string; name_en?: string | null }) => (wh.en.value && x.name_en) || x.name_hy
  return { ...wh, statusText, tone, dram, carTitle, lib }
}
