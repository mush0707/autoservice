/** The warehouse page's props, as AS-002's controllers send them (app/Http/Controllers/Warehouse/PageController.php). */

export interface Kind { id: number; name_hy: string; name_en: string; sort: number; parts: number }
export interface Section { id: number; name_hy: string; name_en: string; sort: number; kinds: Kind[] }
export interface VModel { id: number; name: string; year_from: number | null; year_to: number | null; parts: number }
export interface Make { id: number; name: string; models: VModel[] }

export interface PartRow {
  id: number
  name_hy: string
  name_en: string | null
  oem_code: string | null
  brand: string | null
  unit: string
  image_url: string | null
  sale_price: number
  min_stock: string
  is_archived: boolean
  kind_id: number
  section_id: number
  kind: string
  section: string
  all_codes: string[]
  models: { id: number; name: string }[]
  total: string
  low: boolean
  /** The list found it by a code it no longer has (D-AS-10: «հին կոդ … → …»). */
  old_code?: string | null
  /** Its quantity an invoice brought with no place yet (O12, B-STOCK-24): the source of «Տեղադրել». */
  unplaced?: { stock_id: number; quantity: string } | null
}

export interface PartFull extends PartRow {
  codes: { code: string; type: string }[]
  model_ids: number[]
}

export interface StockPlace {
  id: number
  quantity: string
  cell: { id: number; full_code: string } | null
  description: { id: number; text: string } | null
}

export interface Paginated<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface TreeCell { id: number; code: string; full_code: string; is_active: boolean; parts: number; quantity: string }
export interface TreeRack { id: number; code: string; name: string | null; is_active: boolean; parts: number; cells: TreeCell[] }
export interface TreeRow { id: number; code: string; name: string | null; is_active: boolean; parts: number; racks: TreeRack[] }

export interface Description { id: number; text: string; used_count: number; parts: number }

export interface Content {
  id: number
  quantity: string
  part: { id: number; name_hy: string; name_en: string | null; unit: string; brand: string | null; codes: string[] }
}

export interface LowRow {
  id: number
  name_hy: string
  name_en: string | null
  oem_code: string | null
  brand: string | null
  unit: string
  kind: string
  section: string
  min_stock: string
  total: string
  short: string
}

export interface ImportReport {
  apply: boolean
  files: Record<string, number>
  new: number
  updated: number
  unchanged: number
  errors: { file: string; line: number; reason: string }[]
  unmatched_models: string[]
  new_kinds: string[]
  /** the dry run's files on the server; the apply sends it back (B-IMPORT-5, AS-017); null after the apply */
  token: string | null
}

export interface Flash { type: 'success' | 'warning' | 'info' | 'danger'; message: string; id?: number | null; report?: ImportReport; created?: string[]; skipped?: string[] }

/** The sale price's history (E2, B-PRICE-4) — the optional prop `priceHistory` a page sends when the price window asks. */
export interface PriceChangeRow { id: number; at: string; who: string; old: number | null; new: number }
export interface PriceHistory { part_id: number; sale_price: number; rows: PriceChangeRow[] }

/** The main code's history (K1, B-CODE-5) — the optional prop `codeHistory` a page sends when the code window asks. */
export interface CodeChangeRow { id: number; at: string; who: string; old: string | null; new: string }
export interface CodeHistory { part_id: number; oem_code: string | null; brand: string | null; others: { code: string; type: string }[]; rows: CodeChangeRow[] }
