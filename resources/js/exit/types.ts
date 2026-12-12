/** The warehouse's «Ելք» (W1–W6, S5, S6 — AS-023): the shapes `App\Warehouse\Exit\Views` and its pages give. */
import type { Paginated } from '@/clients/types'

export type ExitTab = 'requests' | 'sales' | 'write-offs'
export type WriteOffReason = 'damaged' | 'lost' | 'internal_use' | 'other'

/** A part as «Ելք» names it. */
export interface ExPart { id: number; name_hy: string; name_en: string | null; oem_code: string | null; unit: string }

/** A place holding the part, with its free quantity (B-EXIT-5, B-STOCK-27). */
export interface ExPlace { stock_id: number; place: string; unplaced: boolean; quantity: string; free: string }

/** W1 «Հարցումներ» / W2: one open request. */
export interface ExRequest {
  id: number
  at: string | null
  work_order: { id: number; number: string; status: string; client: { id: number; name: string } }
  car: { id: number; plate: string | null; make: string | null; model: string | null }
  part: ExPart
  quantity: string
  price: number
  free: string
  places: ExPlace[]
}

/** W1 «Վաճառք»: a sale's or a return's row (one list, newest first). */
export interface FeedSale {
  kind: 'sale'
  id: number
  number: string
  total: number
  at: string | null
  who: string
  client: { id: number; name: string }
  work_order: { id: number; number: string } | null
  plate: string | null
  has_return: boolean
}
export interface FeedReturn {
  kind: 'return'
  id: number
  number: string
  at: string | null
  who: string
  note: string | null
  sale: { id: number; number: string }
  client: { id: number; name: string }
  total: number
}
export type FeedRow = FeedSale | FeedReturn

/** The sale's window (W4): its lines with what came back and what may still come back. */
export interface SaleLineView { id: number; part: ExPart; place: string | null; quantity: string; price: number; amount: number; returned: string; returnable: string }
export interface SaleView {
  id: number
  number: string
  total: number
  at: string | null
  who: string
  client: { id: number; name: string }
  work_order: { id: number; number: string } | null
  plate: string | null
  lines: SaleLineView[]
  returns: FeedReturn[]
}

/** W1 «Դուրսգրում»: a write-off's row and an order's damaged item still to write off. */
export interface WriteOffRow { id: number; at: string | null; who: string; part: ExPart; place: string | null; quantity: string; reason: WriteOffReason; note: string | null; damaged_item_id: number | null }
export interface DamagedRow { id: number; part: ExPart; invoice: string | null; quantity: string; left: string }

/** W3 / W5: a part's places with their free quantity (`partPlaces`, read on a partial reload). */
export interface PartPlaces {
  part: ExPart & { sale_price: number | null }
  total: string
  free: string
  places: { id: number; quantity: string; reserved: string; free: string; unplaced: boolean; cell: { id: number; full_code: string } | null; description: { id: number; text: string } | null }[]
}

/** An order a missing part may join (B-ORDER-9): draft or waiting. */
export interface AttachOrder { id: number; number: string; status: string; supplier: { id: number; name: string } | null; lines: number }

/** B-028: a part's sale, return or write-off on its page. */
export interface PartMovement {
  kind: 'sale' | 'return' | 'write_off'
  /** whether the stock moved: a broken return came back and went out at once; an order's damaged item never lay in stock */
  from_stock: boolean
  key: string
  number: string | null
  id?: number
  sale_id: number | null
  quantity: string
  client: string | null
  broken: boolean | null
  reason: WriteOffReason | null
  who: string
  at: string | null
}

export interface ExitProps {
  tab: ExitTab
  counts: { requests: number }
  requests: Paginated<ExRequest> | null
  feed: Paginated<FeedRow> | null
  writeOffs: Paginated<WriteOffRow> | null
  damaged: DamagedRow[] | null
  damagedCount: number | null
  reasons: WriteOffReason[]
  lowStockCount: number | null
  sale?: SaleView | null
  partPlaces?: PartPlaces | null
  clientOptions?: unknown
}
