/** The kit page's sample data: car parts, makes → models, a warehouse's rows → racks → cells. HY and EN. */
import type { AcItem, MsGroup, TreeItem } from '@/ui'

export interface Part extends Record<string, unknown> {
  id: string
  oem: string
  name: { hy: string; en: string }
  brand: string
  section: 'engine' | 'brakes' | 'fluids' | 'electrics' | 'suspension'
  qty: number
  min: number
  price: number
  cell: string
}

const sections = {
  engine: { hy: 'Շարժիչ', en: 'Engine' },
  brakes: { hy: 'Արգելակներ', en: 'Brakes' },
  fluids: { hy: 'Հեղուկներ և նյութեր', en: 'Fluids and materials' },
  electrics: { hy: 'Էլեկտրասարքավորում', en: 'Electrics' },
  suspension: { hy: 'Կախոց', en: 'Suspension' },
}
export const SECTION_LABEL = sections

const base: [string, string, string, string, Part['section'], number, number, number][] = [
  ['04152-YZZA1', 'Յուղի ֆիլտր', 'Oil filter', 'Toyota', 'engine', 24, 10, 4500],
  ['0986452041', 'Յուղի ֆիլտր', 'Oil filter', 'Bosch', 'engine', 6, 10, 3800],
  ['W 712/95', 'Յուղի ֆիլտր', 'Oil filter', 'Mann', 'engine', 0, 5, 4200],
  ['C 25 114', 'Օդի ֆիլտր', 'Air filter', 'Mann', 'engine', 12, 4, 6900],
  ['17801-0H050', 'Օդի ֆիլտր', 'Air filter', 'Toyota', 'engine', 3, 4, 8200],
  ['0 986 494 524', 'Արգելակի կոճղակներ, առջևի', 'Brake pads, front', 'Bosch', 'brakes', 8, 4, 18500],
  ['GDB1550', 'Արգելակի կոճղակներ, հետևի', 'Brake pads, rear', 'TRW', 'brakes', 2, 4, 14900],
  ['DF4465', 'Արգելակի սկավառակ', 'Brake disc', 'TRW', 'brakes', 4, 2, 27500],
  ['5W-30 4L', 'Շարժիչի յուղ 5W-30, 4 լ', 'Engine oil 5W-30, 4 L', 'Castrol', 'fluids', 31, 12, 21000],
  ['DOT4 0.5L', 'Արգելակի հեղուկ DOT 4', 'Brake fluid DOT 4', 'Bosch', 'fluids', 0, 6, 3900],
  ['G12++ 5L', 'Հակասառիչ G12++, 5 լ', 'Coolant G12++, 5 L', 'Liqui Moly', 'fluids', 9, 6, 12800],
  ['FR7DC+', 'Մոմ', 'Spark plug', 'Bosch', 'electrics', 40, 16, 2600],
  ['IK20TT', 'Մոմ, իրիդիումային', 'Spark plug, iridium', 'Denso', 'electrics', 11, 16, 7400],
  ['S5 A08', 'Մարտկոց 77 Ա·ժ', 'Battery 77 Ah', 'Varta', 'electrics', 1, 2, 64000],
  ['334 342', 'Ամորտիզատոր, առջևի', 'Shock absorber, front', 'Kayaba', 'suspension', 4, 2, 32500],
  ['48820-42030', 'Կայունացուցիչի ձող', 'Stabiliser link', 'Toyota', 'suspension', 7, 4, 9600],
  ['TA2366', 'Լծակ, ստորին', 'Control arm, lower', 'Lemförder', 'suspension', 0, 2, 41000],
  ['VKBA 3561', 'Անվի առանցքակալ', 'Wheel bearing', 'SKF', 'suspension', 5, 2, 19800],
  ['1 987 432 097', 'Սրահի ֆիլտր', 'Cabin filter', 'Bosch', 'engine', 14, 6, 5200],
  ['WK 820/14', 'Վառելիքի ֆիլտր', 'Fuel filter', 'Mann', 'engine', 3, 3, 11200],
  ['K015578XS', 'Ժամանակաչափի կոմպլեկտ', 'Timing belt kit', 'Gates', 'engine', 2, 1, 58000],
  ['13 0460-7152', 'Ջրի պոմպ', 'Water pump', 'Hepu', 'engine', 1, 1, 23500],
  ['ATF D-III 1L', 'Փոխանցման տուփի յուղ ATF', 'ATF transmission oil', 'Mobil', 'fluids', 18, 8, 5600],
]

export const PARTS: Part[] = base.map(([oem, hy, en, brand, section, qty, min, price], i) => ({
  id: `p${i + 1}`,
  oem,
  name: { hy, en },
  brand,
  section,
  qty,
  min,
  price,
  cell: `A-${String((i % 4) + 1).padStart(2, '0')}-${String((i % 6) + 1).padStart(2, '0')}`,
}))

export const MAKES: { make: string; models: string[] }[] = [
  { make: 'Toyota', models: ['Camry', 'Corolla', 'RAV4', 'Land Cruiser 200', 'Prius'] },
  { make: 'Mercedes-Benz', models: ['C-Class W205', 'E-Class W213', 'GLE W166', 'Sprinter'] },
  { make: 'BMW', models: ['3 Series F30', '5 Series G30', 'X5 F15'] },
  { make: 'Hyundai', models: ['Elantra', 'Sonata', 'Tucson', 'Santa Fe'] },
  { make: 'Lada', models: ['Niva', 'Vesta', 'Granta', '2107'] },
  { make: 'Kia', models: ['Rio', 'Sportage', 'Sorento'] },
]
export const MAKE_GROUPS: MsGroup[] = MAKES.map((m) => ({
  label: m.make,
  options: m.models.map((x) => ({ value: `${m.make}/${x}`, label: x })),
}))

export const SUPPLIERS = ['Autoplus ՍՊԸ', 'Motorline ՍՊԸ', 'Partstore Armenia', 'Bosch Car Service Yerevan', 'Exist.am', 'AutoDoc', 'Emex']

/** An async source with a delay, as the API will be; «fail» in the query makes it fail (the error row). */
export function supplierSource(): (q: string, signal: AbortSignal) => Promise<AcItem[]> {
  return (q, signal) =>
    new Promise((resolve, reject) => {
      const timer = setTimeout(() => {
        if (q.toLowerCase().includes('fail')) return reject(new Error('demo failure'))
        const s = q.toLocaleLowerCase('hy')
        resolve(
          SUPPLIERS.filter((x) => x.toLocaleLowerCase('hy').includes(s))
            .slice(0, 8)
            .map((x) => ({ value: x, label: x })),
        )
      }, 400)
      signal.addEventListener('abort', () => {
        clearTimeout(timer)
        reject(new DOMException('aborted', 'AbortError'))
      })
    })
}

export function warehouseTree(hy: boolean): TreeItem[] {
  const row = hy ? 'Շարք' : 'Row'
  const rack = hy ? 'Դարակ' : 'Rack'
  const shelf = hy ? 'Բջիջ' : 'Cell'
  const rows: TreeItem[] = []
  for (let r = 1; r <= 3; r++) {
    const racks: TreeItem[] = []
    for (let k = 1; k <= (r === 3 ? 1 : 3); k++) {
      const cells: TreeItem[] = []
      for (let c = 1; c <= 4; c++) {
        const code = `${String.fromCharCode(64 + r)}-${String(k).padStart(2, '0')}-${String(c).padStart(2, '0')}`
        cells.push({ id: code, label: `${shelf} ${c}`, code, count: (r * 7 + k * 3 + c * 5) % 9 })
      }
      racks.push({ id: `${r}-${k}`, label: `${rack} ${k}`, count: cells.reduce((s, x) => s + (x.count ?? 0), 0), children: cells })
    }
    rows.push({ id: `${r}`, label: `${row} ${String.fromCharCode(64 + r)}`, count: racks.reduce((s, x) => s + (x.count ?? 0), 0), children: racks })
  }
  return rows
}

type L = { hy: string; en: string }
/** The kit page's own words. */
export const TX = {
  buttons: { hy: 'Սեղմակներ', en: 'Buttons' },
  buttonsNote: {
    hy: 'Հիմնականը լցված է թեմայի ամենաուժեղ կոնտրաստով (PX-24), մնացածը եզրագծով, վտանգավորը՝ կարմիր եզրագծով (G-UX-17)։',
    en: 'The main one is filled in the theme’s strongest contrast (PX-24); the others are bordered; a destructive one is outlined in red (G-UX-17).',
  },
  save: { hy: 'Պահպանել', en: 'Save' },
  next: { hy: 'Շարունակել', en: 'Continue' },
  cancel: { hy: 'Չեղարկել', en: 'Cancel' },
  remove: { hy: 'Ջնջել', en: 'Delete' },
  add: { hy: 'Ավելացնել', en: 'Add' },
  edit: { hy: 'Խմբագրել', en: 'Edit' },
  move: { hy: 'Տեղափոխել', en: 'Move' },
  writeOff: { hy: 'Դուրս գրել', en: 'Write off' },
  saving: { hy: 'Պահպանվում է', en: 'Saving' },
  disabled: { hy: 'Անջատված', en: 'Disabled' },
  sizes: { hy: 'Չափսեր', en: 'Sizes' },
  iconButtons: { hy: 'Պատկերակով սեղմակներ', en: 'Icon buttons' },
  fields: { hy: 'Դաշտեր', en: 'Fields' },
  partName: { hy: 'Պահեստամասի անունը', en: 'Part name' },
  partNamePh: { hy: 'օր.՝ Յուղի ֆիլտր', en: 'e.g. Oil filter' },
  oem: { hy: 'OEM համար', en: 'OEM number' },
  oemHint: { hy: 'Ինչպես գրված է տուփի վրա', en: 'As printed on the box' },
  oemError: { hy: 'Գրեք OEM համարը՝ առնվազն 4 նիշ', en: 'Enter the OEM number: at least 4 characters' },
  note: { hy: 'Նշում', en: 'Note' },
  notePh: { hy: 'Ըստ ցանկության', en: 'Optional' },
  unit: { hy: 'Չափման միավոր', en: 'Unit' },
  unitPh: { hy: 'Ընտրեք միավորը', en: 'Choose a unit' },
  units: { hy: ['հատ', 'լիտր', 'կոմպլեկտ', 'մետր'], en: ['piece', 'litre', 'set', 'metre'] },
  disabledField: { hy: 'Անջատված դաշտ', en: 'Disabled field' },
  autocomplete: { hy: 'Ավտոլրացում', en: 'Autocomplete' },
  supplier: { hy: 'Մատակարար', en: 'Supplier' },
  supplierPh: { hy: 'Սկսեք գրել անունը…', en: 'Start typing a name…' },
  supplierHint: {
    hy: '↑ ↓ ընտրում են, Enter-ը՝ հաստատում, Esc-ը՝ փակում։ «fail» գրեք՝ սխալի վիճակը տեսնելու համար։',
    en: '↑ ↓ move, Enter picks, Esc closes. Type «fail» to see the error state.',
  },
  created: { hy: 'Նոր մատակարար', en: 'New supplier' },
  multiselect: { hy: 'Բազմակի ընտրություն', en: 'Multi-select' },
  fits: { hy: 'Համատեղելի մեքենաներ', en: 'Fits these cars' },
  fitsPh: { hy: 'Ընտրեք մակնիշ և մոդել', en: 'Choose make and model' },
  checkbox: { hy: 'Նշիչ', en: 'Checkbox' },
  cbOriginal: { hy: 'Օրիգինալ պահեստամաս', en: 'Original part' },
  cbOriginalHint: { hy: 'Արտադրողի կողմից', en: 'Made by the car’s maker' },
  cbAll: { hy: 'Մասամբ ընտրված', en: 'Partly chosen' },
  segmented: { hy: 'Սեգմենտավորված ընտրություն', en: 'Segmented' },
  segmentedNote: {
    hy: 'Մեկ ուղի, ընտրվածը բարձրացված է և սահում է (PX-22)։ ← → ստեղները նույնպես։',
    en: 'One track; the chosen one is raised and slides (PX-22). ← → keys too.',
  },
  segAll: { hy: 'Բոլորը', en: 'All' },
  segIn: { hy: 'Առկա', en: 'In stock' },
  segLow: { hy: 'Քիչ', en: 'Low' },
  segNone: { hy: 'Չկա', en: 'None' },
  segDisabled: { hy: 'Անջատված', en: 'Disabled' },
  filter: { hy: 'Ֆիլտրի ընտրացանկ', en: 'Filter dropdown' },
  filterNote: {
    hy: 'Ընտրելուց հետո գրված է ընտրված արժեքը, ոչ թե ֆիլտրի անունը (PX-20)։',
    en: 'Once chosen, the chip reads the chosen value instead of the filter’s name (PX-20).',
  },
  section: { hy: 'Բաժին', en: 'Section' },
  brand: { hy: 'Արտադրող', en: 'Brand' },
  period: { hy: 'Ժամանակահատված', en: 'Period' },
  periods: { hy: ['Այսօր', 'Այս շաբաթ', 'Այս ամիս'], en: ['Today', 'This week', 'This month'] },
  table: { hy: 'Աղյուսակ', en: 'Data table' },
  tableNote: {
    hy: 'Որոնում, ֆիլտրեր, դասավորում վերնագրով, էջեր, տողի սեղմում, տողի ընտրացանկ։ Փոխեք վիճակը՝',
    en: 'Search, filters, sort by header, pages, a row press, a row menu. Switch the state:',
  },
  stData: { hy: 'Տվյալներ', en: 'Data' },
  stLoading: { hy: 'Բեռնում', en: 'Loading' },
  stError: { hy: 'Սխալ', en: 'Error' },
  stEmpty: { hy: 'Դատարկ', en: 'Empty' },
  colOem: { hy: 'OEM', en: 'OEM' },
  colName: { hy: 'Անուն', en: 'Name' },
  colBrand: { hy: 'Արտադրող', en: 'Brand' },
  colCell: { hy: 'Բջիջ', en: 'Cell' },
  colQty: { hy: 'Քանակ', en: 'Qty' },
  colState: { hy: 'Վիճակ', en: 'State' },
  colPrice: { hy: 'Գին', en: 'Price' },
  emptyParts: { hy: 'Պահեստում դեռ պահեստամաս չկա', en: 'No parts in the warehouse yet' },
  emptyPartsText: { hy: 'Ավելացրեք առաջինը՝ ձեռքով կամ ներմուծելով ցանկը', en: 'Add the first one by hand or import a list' },
  addPart: { hy: 'Ավելացնել պահեստամաս', en: 'Add a part' },
  opened: { hy: 'Բացվեց', en: 'Opened' },
  tree: { hy: 'Ծառ', en: 'Tree' },
  treeNote: { hy: 'Շարքեր → դարակներ → բջիջներ, քանակներով։ ← → փակում / բացում են։', en: 'Rows → racks → cells, with counts. ← → close / open.' },
  expandAll: { hy: 'Բացել բոլորը', en: 'Expand all' },
  collapseAll: { hy: 'Փակել բոլորը', en: 'Collapse all' },
  chosenCell: { hy: 'Ընտրված', en: 'Chosen' },
  badges: { hy: 'Պիտակներ և պահեստի վիճակ', en: 'Badges and stock state' },
  ordersKit: { hy: 'Պատվերների բաղադրիչներ', en: 'The orders’ pieces' },
  ordersKitNote: {
    hy: 'Քայլերի գիծը՝ ով և երբ, ֆայլի դաշտը, հուշումը, «Մնացած»-ի նարնջագույն կոճակը և կարգավիճակները (AS-009)։',
    en: 'The steps line with who and when, the file field, the tooltip, the orange «Remaining» button and the statuses (AS-009).',
  },
  stepsDemo: { hy: ['Սևագիր', 'Սպասման մեջ', 'Ակտիվ', 'Pickup', 'Մաքսայինում', 'Ստացված'], en: ['Draft', 'Waiting', 'Active', 'Pickup', 'At customs', 'Received'] },
  stepsWho: { hy: 'Արամ Պետրոսյան', en: 'Aram Petrosyan' },
  fileText: { hy: 'xlsx կամ pdf, մինչև 20 ՄԲ', en: 'xlsx or pdf, up to 20 MB' },
  fileBlock: { hy: 'Քաշեք ֆայլը այստեղ՝ xls կամ xlsx', en: 'Drop the file here: xls or xlsx' },
  tipText: { hy: 'Չեղարկել չի կարելի․ պատվերն արդեն ինվոյսում է։', en: 'Cannot be cancelled: the order is already in an invoice.' },
  cancelOrder: { hy: 'Չեղարկել', en: 'Cancel the order' },
  remaining: { hy: 'Մնացած', en: 'Remaining' },
  tabs: { hy: 'Ներդիրներ', en: 'Tabs' },
  tabInfo: { hy: 'Տվյալներ', en: 'Details' },
  tabStock: { hy: 'Մնացորդ', en: 'Stock' },
  tabHistory: { hy: 'Պատմություն', en: 'History' },
  tabText: { hy: 'Ընտրված ներդիրի բովանդակությունը', en: 'The chosen tab’s content' },
  windows: { hy: 'Պատուհաններ', en: 'Windows' },
  openModal: { hy: 'Փոքր պատուհան', en: 'Small window' },
  openModalLg: { hy: 'Մեծ պատուհան', en: 'Large window' },
  openSide: { hy: 'Կողային վահանակ', en: 'Side panel' },
  openConfirm: { hy: 'Ջնջելու հաստատում', en: 'Delete confirm' },
  modalTitle: { hy: 'Պահեստամասը պահպանված է', en: 'The part is saved' },
  modalText: { hy: 'Յուղի ֆիլտրը (04152-YZZA1) ավելացվեց A-01-02 բջիջում։', en: 'The oil filter (04152-YZZA1) was added to cell A-01-02.' },
  ok: { hy: 'Լավ', en: 'OK' },
  confirmTitle: { hy: 'Ջնջե՞լ պահեստամասը', en: 'Delete the part?' },
  confirmText: {
    hy: '«Յուղի ֆիլտր» 04152-YZZA1-ը կհեռացվի ցանկից։ Մնացորդի պատմությունը կպահպանվի։',
    en: '«Oil filter» 04152-YZZA1 will leave the list. Its stock history stays.',
  },
  deleted: { hy: 'Ջնջված է', en: 'Deleted' },
  toasts: { hy: 'Ծանուցումներ', en: 'Toasts' },
  toastOk: { hy: 'Պահպանված է', en: 'Saved' },
  toastInfo: { hy: 'Ներմուծումը սկսվեց', en: 'The import started' },
  toastWarn: { hy: 'Քիչ է մնացել՝ 2 հատ', en: 'Running low: 2 left' },
  toastErr: { hy: 'Չհաջողվեց պահպանել', en: 'Could not save' },
  toastErrText: { hy: 'Ստուգեք կապը և սեղմեք «Պահպանել» նորից', en: 'Check the connection and press «Save» again' },
  states: { hy: 'Դատարկ, սխալ, բեռնում', en: 'Empty, error, loading' },
  pagination: { hy: 'Էջավորում', en: 'Pagination' },
  codes: { hy: 'Կոդեր, գումար, լայնություն', en: 'Codes, money, width' },
  current: { hy: 'Այս պատուհանը', en: 'This window' },
  cards: { hy: 'Քարտ', en: 'Card' },
  cardTitle: { hy: 'Յուղի ֆիլտր', en: 'Oil filter' },
  cardSub: { hy: 'Toyota · 04152-YZZA1', en: 'Toyota · 04152-YZZA1' },
} satisfies Record<string, L | { hy: string[]; en: string[] }>
