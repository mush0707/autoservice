/** Պատվերներ' props as the server sends them (app/Http/Controllers/Orders/PageController.php, AS-008 / AS-009). */
export type OrderStatus = 'draft' | 'waiting' | 'active' | 'pickup' | 'at_customs' | 'received' | 'cancelled'
export type InvoiceStatus = 'pickup' | 'at_customs' | 'received'

export interface PartRef {
  id: number
  name_hy: string
  name_en: string | null
  oem_code: string | null
  unit: string
  models?: string[]
}
export interface Named { id: number; name: string }
export interface Scenario { id: number; key: string; name_hy: string; name_en: string | null }
export interface SupplierRow extends Named {
  is_active: boolean
  country?: string | null
  phone?: string | null
  email?: string | null
  note?: string | null
  orders?: number
}

export interface OrderRow {
  id: number
  number: string
  status: OrderStatus
  scenario: Scenario
  supplier: Named | null
  supplier_order_no: string | null
  invoice: { id: number; number: string; status: InvoiceStatus } | null
  created_at: string
  lines_count?: number
  remaining_count?: number
}

export interface Change { id?: number; from?: OrderStatus | null; to: OrderStatus; who: string; at: string }

export interface OrderLineView {
  id: number
  part: PartRef
  quantity: string
  confirmed: string | null
  remaining: string
  damaged: string | null
  is_filled: boolean
  carried_to: { id: number; number: string } | null
  price: { unit_price: number; amount: number; currency: string | null } | null
}

export interface OrderFileView { id: number; kind: 'po_contract' | 'other'; original_name: string; size: number; who: string; at: string }

export interface OrderView extends OrderRow {
  cancel_reason: string | null
  created_by: string | null
  lines: OrderLineView[]
  history: Change[]
  files: OrderFileView[]
}

export interface RemainingLine {
  id: number
  order: { id: number; number: string; status: OrderStatus }
  supplier: Named | null
  part: PartRef
  ordered: string
  confirmed: string | null
  remaining: string
}

export interface PreviewRow {
  row_no: number
  code: string
  description: string | null
  quantity: string
  unit_price: number
  amount: number
  order_no: string
  case_no: string | null
  package_no: string | null
  remark: string | null
  part: PartRef | null
  old_code: boolean
  is_ignored: boolean
  reason: string | null
  other?: { id: number; number: string; status: OrderStatus } | null
}
export interface PreviewOrder {
  id: number
  number: string
  supplier_order_no: string
  moves: boolean
  amount: number
  rows: PreviewRow[]
  lines: { id: number; part: PartRef; ordered: string; in_file: string }[]
}
export interface Preview {
  file_name: string
  number: string
  number_taken: boolean
  supplier: Named
  currency: string
  orders: PreviewOrder[]
  ignored: PreviewRow[]
  totals: { rows: number; ignored: number; quantity: string; amount: number; currency: string }
}

export interface InvoiceLineView {
  id: number
  row_no: number
  code: string
  description: string | null
  quantity: string
  unit_price: number
  amount: number
  case_no: string | null
  package_no: string | null
  remark: string | null
  is_ignored: boolean
  reason: string | null
  order: { id: number; number: string } | null
  part: PartRef | null
  damaged: string | null
}
export interface InvoiceView {
  id: number
  number: string
  currency: string
  status: InvoiceStatus
  supplier: Named
  original_name: string
  uploaded_by: string | null
  at: string
  size: number | null
  history: { to: OrderStatus; who: string; at: string }[]
  orders: { id: number; number: string; supplier_order_no: string | null; status: OrderStatus }[]
  lines: InvoiceLineView[]
  totals: { rows: number; ignored: number; quantity: string; amount: number }
}

export interface Paginated<T> {
  data: T[]
  current_page: number
  last_page: number
  total: number
  from: number | null
  to: number | null
}
