import { useWh } from '@/warehouse/useWh'
import { STATUS_TONE } from './logic'
import type { OrderStatus, PartRef } from './types'

/** Պատվերներ' shared words: the warehouse's (the language, units, quantities, the person's keys) and the section's own —
 *  a status's word and tone (B-ORDER-1), a part's name in the person's language. */
export function useOrders() {
  const wh = useWh()
  const statusText = (s: OrderStatus) => wh.t(`orders.status.${s}`)
  const tone = (s: OrderStatus) => STATUS_TONE[s]
  const partName = (p: Pick<PartRef, 'name_hy' | 'name_en'>) => wh.name(p)
  return { ...wh, statusText, tone, partName }
}
