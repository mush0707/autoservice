/** Հաճախորդներ / Տեխսպասարկում — the props the server gives the pages (AS-020's controllers, shaped for AS-022). */

export type ClientKind = 'person' | 'company'
export type WoStatus = 'accepted' | 'in_work' | 'ready' | 'handed_over' | 'cancelled'

export interface Paginated<T> {
  data: T[]
  current_page: number
  last_page: number
  total: number
  from: number | null
  to: number | null
}

/** `App\Clients\Views::client` — a client's row anywhere. */
export interface ClientRef { id: number; kind: ClientKind; name: string; phone: string | null; is_archived: boolean }

/** `App\Clients\Views::car` — a car with its make and model. */
export interface CarView {
  id: number
  client_id: number
  model_id: number | null
  make: string | null
  model: string | null
  year: number | null
  plate: string | null
  vin: string | null
  mileage: number | null
  note: string | null
}

/** C4's make → model. */
export interface MakeOption { id: number; name: string; models: { id: number; name: string }[] }

/** A picker's client (S2, C5): its main phone and its cars. */
export interface ClientOption extends ClientRef { cars: CarView[] }

/** C1's row. */
export interface ClientRow extends ClientRef { tax_number: string | null; cars: { id: number; plate: string | null }[]; last_visit: string | null; open_count: number }

/** C3's client. */
export interface ClientView extends ClientRef {
  tax_number: string | null
  email: string | null
  note: string | null
  since: string | null
  phones: { id: number; phone: string; display: string; label: string | null }[]
  open_count: number
}

/** A work order's row on the client's page and in the car's service book (C3, C6). */
export interface WoRow {
  id: number
  number: string
  status: WoStatus
  mileage: number
  complaint: string | null
  car: { id: number; plate: string | null; model: string } | null
  total: number
  at: string | null
  works: string[]
  client?: { id: number; name: string }
}

/** C3 «Գնումներ» (AS-021's `purchases`, B-CLIENT-10): the client's sales and returns, newest first. */
export interface SaleRow { id: number; number: string; total: number; at: string | null; who: string; work_order: { id: number; number: string } | null }
export interface ReturnRow { id: number; number: string; total: number; at: string | null; who: string; note: string | null; sale: { id: number; number: string } }
export interface Purchases { sales: SaleRow[]; returns: ReturnRow[] }

/** S1's row. */
export interface ServiceRow {
  id: number
  number: string
  status: WoStatus
  client: { id: number; name: string; kind: ClientKind }
  car: { id: number; plate: string | null; make: string | null; model: string | null }
  total: number
  waiting: boolean
  missing: boolean
  at: string | null
}

/** The services library (S3's picker, S9's window). */
export interface LibService { id: number; name_hy: string; name_en: string; price: number; is_archived: boolean; used: number }
export interface LibGroup { id: number; name_hy: string; name_en: string; sort: number; services: LibService[] }

/** S8's work order. */
export interface WoWork { id: number; service_id: number | null; name: string; price: number; note: string | null }
export interface WoPart {
  id: number
  status: 'requested' | 'answered'
  part: { id: number; name_hy: string; name_en: string | null; oem_code: string | null; unit: string }
  quantity: string
  issued: string
  missing: string
  order: { id: number; number: string } | null
  price: number
  amount: number
}
export interface WoHistory { id: number; from: WoStatus | null; to: WoStatus; who: string; at: string | null }
export interface WorkOrderView {
  id: number
  number: string
  status: WoStatus
  is_open: boolean
  client: ClientRef & { phones: { phone: string; display: string }[] }
  car: CarView
  mileage: number
  complaint: string | null
  cancel_reason: string | null
  created_by: string | null
  at: string | null
  handed_over_at: string | null
  history: WoHistory[]
  works: WoWork[]
  parts: WoPart[]
  totals: { works: number; parts: number; total: number }
  sale: { id: number; number: string; total: number } | null
}

/** The page's `flash` after a clients' or a service's action (B-CLIENT-5, -7). */
export interface ClientsFlash {
  type: 'success' | 'refused' | 'warning' | 'info' | 'danger'
  message: string
  id?: number | null
  car_id?: number | null
  field?: string
  link?: { kind: 'client' | 'car'; id: number; label: string }
}
