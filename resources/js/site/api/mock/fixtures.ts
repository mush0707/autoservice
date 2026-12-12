/**
 * The mock's data (AS-024, D-AS-48): what the server will read from our database later — the cars for sale (db.md § 1),
 * the warehouse's parts with a sale price (AS-021), the services library (AS-020's seed), the site's settings (§ 4) with
 * their placeholders («XYZ Motors», `+374 XX XXX XXX`, D-PX-980). A `ru: null` text has no Russian yet (Q1 (a)).
 */
import type { Car, I18nText, Make, Part, Section, ServiceGroup, Settings } from '../types'

const t = (hy: string, ru: string | null): I18nText => ({ hy, ru })

export const MAKES: Make[] = [
  { id: 1, name: 'Changan', models: [{ id: 11, name: 'CS35 Plus' }, { id: 12, name: 'CS55 Plus' }, { id: 13, name: 'UNI-K' }, { id: 14, name: 'UNI-V' }] },
  { id: 2, name: 'Deepal', models: [{ id: 21, name: 'S07' }, { id: 22, name: 'L07' }, { id: 23, name: 'SL03' }] },
  { id: 3, name: 'Nevo', models: [{ id: 31, name: 'A05' }, { id: 32, name: 'Q05' }] },
]

const SPEC_EV = (power: number, battery: number, range: number, seats: number) => [
  {
    group: t('Շարժիչ և մարտկոց', 'Двигатель и батарея'),
    rows: [
      { name: t('Հզորություն', 'Мощность'), value: t(`${power} կՎտ`, `${power} кВт`) },
      { name: t('Մարտկոց', 'Батарея'), value: t(`${battery} կՎտ·ժ`, `${battery} кВт·ч`) },
      { name: t('Պաշար մեկ լիցքով', 'Запас хода'), value: t(`${range} կմ (CLTC)`, `${range} км (CLTC)`) },
      { name: t('Արագ լիցքավորում', 'Быстрая зарядка'), value: t('30–80 %՝ 25 րոպե', '30–80 % за 25 минут') },
    ],
  },
  {
    group: t('Թափք', 'Кузов'),
    rows: [
      { name: t('Տեղեր', 'Мест'), value: t(String(seats), String(seats)) },
      { name: t('Բեռնախցիկ', 'Багажник'), value: t('475 լ', '475 л') },
    ],
  },
]

const SPEC_ICE = (power: number, seats: number) => [
  {
    group: t('Շարժիչ', 'Двигатель'),
    rows: [
      { name: t('Հզորություն', 'Мощность'), value: t(`${power} կՎտ`, `${power} кВт`) },
      { name: t('Վառելիք', 'Топливо'), value: t('Բենզին', 'Бензин') },
      { name: t('Փոխանցման տուփ', 'Коробка передач'), value: t('Ավտոմատ, 7 աստիճան', 'Автомат, 7 ступеней') },
    ],
  },
  { group: t('Թափք', 'Кузов'), rows: [{ name: t('Տեղեր', 'Мест'), value: t(String(seats), String(seats)) }] },
]

const COLOURS = [
  { name: t('Սպիտակ', 'Белый'), hex: '#f2f2f0' },
  { name: t('Սև', 'Чёрный'), hex: '#1b1d22' },
  { name: t('Մոխրագույն', 'Серый'), hex: '#8a9099' },
  { name: t('Կապույտ', 'Синий'), hex: '#1f4f8a' },
]

function car(c: Omit<Car, 'make' | 'model' | 'make_id' | 'specs' | 'colours'> & { specs?: Car['specs'] }): Car {
  const make = MAKES.find((m) => m.models.some((x) => x.id === c.model_id))!
  return {
    ...c,
    make: make.name,
    make_id: make.id,
    model: make.models.find((x) => x.id === c.model_id)!.name,
    specs: c.specs ?? (c.battery_kwh ? SPEC_EV(c.power_kw ?? 0, c.battery_kwh, c.range_km ?? 0, 5) : SPEC_ICE(c.power_kw ?? 0, 5)),
    colours: COLOURS,
  }
}

/** Published cars, «Սրահում» first then by `sort` (P2); 9 is sold and 10 unpublished — both answer 410 (P3). */
export const CARS: Car[] = [
  car({ id: 1, model_id: 21, year: 2025, trim: 'Max', colour: t('Կապույտ', 'Синий'), price: 16_900_000, availability: 'showroom', lead_days_min: null, lead_days_max: null, body: 'crossover', drive: 'rwd', power_kw: 160, battery_kwh: 79, range_km: 620, description: t('Էլեկտրական քրոսովեր՝ ընտանիքի և երկար ճանապարհի համար։', 'Электрический кроссовер для семьи и дальних поездок.'), photos: 4 }),
  car({ id: 2, model_id: 13, year: 2024, trim: 'Luxury', colour: t('Սև', 'Чёрный'), price: 14_500_000, availability: 'showroom', lead_days_min: null, lead_days_max: null, body: 'crossover', drive: 'fwd', power_kw: 171, battery_kwh: null, range_km: null, description: t('Մեծ և հանգիստ քրոսովեր՝ հարուստ կոմպլեկտացիայով։', 'Просторный и тихий кроссовер в богатой комплектации.'), photos: 3 }),
  car({ id: 3, model_id: 22, year: 2025, trim: null, colour: t('Սպիտակ', 'Белый'), price: 15_800_000, availability: 'on_order', lead_days_min: 30, lead_days_max: 45, body: 'sedan', drive: 'rwd', power_kw: 160, battery_kwh: 79, range_km: 660, description: t('Էլեկտրական սեդան՝ երկար պաշարով։', null), photos: 3 }),
  car({ id: 4, model_id: 11, year: 2024, trim: 'Comfort', colour: t('Մոխրագույն', 'Серый'), price: 8_900_000, availability: 'showroom', lead_days_min: null, lead_days_max: null, body: 'crossover', drive: 'fwd', power_kw: 115, battery_kwh: null, range_km: null, description: t('Կոմպակտ քրոսովեր քաղաքի համար։', 'Компактный кроссовер для города.'), photos: 2 }),
  car({ id: 5, model_id: 23, year: 2025, trim: null, colour: t('Կապույտ', 'Синий'), price: null, availability: 'on_order', lead_days_min: 45, lead_days_max: 60, body: 'sedan', drive: 'awd', power_kw: 190, battery_kwh: 80, range_km: 705, description: t('Արագ էլեկտրական սեդան՝ լիաքարշակ։', 'Быстрый полноприводный электроседан.'), photos: 2 }),
  car({ id: 6, model_id: 14, year: 2024, trim: 'Sport', colour: t('Սպիտակ', 'Белый'), price: 12_300_000, availability: 'showroom', lead_days_min: null, lead_days_max: null, body: 'hatchback', drive: 'fwd', power_kw: 138, battery_kwh: null, range_km: null, description: t('Սպորտային լիֆթբեք։', 'Спортивный лифтбек.'), photos: 2 }),
  car({ id: 7, model_id: 32, year: 2025, trim: null, colour: t('Սև', 'Чёрный'), price: 11_200_000, availability: 'on_order', lead_days_min: 20, lead_days_max: 30, body: 'suv', drive: 'awd', power_kw: 150, battery_kwh: 66, range_km: 520, description: t('Էլեկտրական ամենագնաց՝ ընտանիքի համար։', null), photos: 2 }),
  car({ id: 8, model_id: 12, year: 2023, trim: 'Plus', colour: t('Մոխրագույն', 'Серый'), price: 9_700_000, availability: 'showroom', lead_days_min: null, lead_days_max: null, body: 'suv', drive: 'fwd', power_kw: 138, battery_kwh: null, range_km: null, description: t('Վստահելի ամենագնաց՝ սրահից։', 'Надёжный внедорожник из салона.'), photos: 2 }),
  car({ id: 9, model_id: 31, year: 2024, trim: null, colour: t('Սպիտակ', 'Белый'), price: 7_900_000, availability: 'sold', lead_days_min: null, lead_days_max: null, body: 'sedan', drive: 'fwd', power_kw: 110, battery_kwh: 49, range_km: 405, description: t('Վաճառված։', 'Продан.'), photos: 1 }),
]
/** Not published: the site never shows it (P3 → 410). */
export const UNPUBLISHED_CAR_ID = 10

export const SECTIONS: Section[] = [
  { id: 1, kind: 'parts', name: t('Լուսավորություն', 'Освещение'), kinds: [{ id: 101, name: t('Լուսարձակներ', 'Фары') }, { id: 102, name: t('Հետևի լապտերներ', 'Задние фонари') }] },
  { id: 2, kind: 'parts', name: t('Արգելակներ', 'Тормоза'), kinds: [{ id: 201, name: t('Կոճղակներ', 'Колодки') }, { id: 202, name: t('Սկավառակներ', 'Диски') }] },
  { id: 3, kind: 'parts', name: t('Ֆիլտրեր', 'Фильтры'), kinds: [{ id: 301, name: t('Յուղի ֆիլտր', 'Масляный фильтр') }, { id: 302, name: t('Սրահի ֆիլտր', 'Салонный фильтр') }] },
  { id: 4, kind: 'parts', name: t('Թափք', 'Кузов'), kinds: [{ id: 401, name: t('Հայելիներ', 'Зеркала') }, { id: 402, name: t('Բամպերներ', null) }] },
  { id: 5, kind: 'parts', name: t('Էլեկտրիկա', 'Электрика'), kinds: [{ id: 501, name: t('Մարտկոցներ', 'Аккумуляторы') }, { id: 502, name: t('Ապահովիչներ', 'Предохранители') }] },
  { id: 6, kind: 'accessories', name: t('Սրահ', 'Салон'), kinds: [{ id: 601, name: t('Գորգեր', 'Коврики') }] },
  { id: 7, kind: 'accessories', name: t('Լիցքավորում', 'Зарядка'), kinds: [{ id: 701, name: t('Մալուխներ', 'Кабели') }] },
  { id: 8, kind: 'accessories', name: t('Բեռնախցիկ', 'Багажник'), kinds: [{ id: 801, name: t('Կազմակերպիչներ', 'Органайзеры') }] },
  { id: 9, kind: 'accessories', name: t('Պաշտպանություն', 'Защита'), kinds: [{ id: 901, name: t('Ցեխապաշտպաններ', 'Брызговики') }] },
]

const S07 = { make: 'Deepal', model: 'S07', years: '2023–2025' }
const L07 = { make: 'Deepal', model: 'L07', years: '2024–2025' }
const UNIK = { make: 'Changan', model: 'UNI-K', years: '2021–2024' }
const CS35 = { make: 'Changan', model: 'CS35 Plus', years: '2019–2024' }
const CS55 = { make: 'Changan', model: 'CS55 Plus', years: '2021–2024' }
const Q05 = { make: 'Nevo', model: 'Q05', years: '2024–2025' }

function part(p: Omit<Part, 'side' | 'position' | 'old_codes' | 'unit'> & Partial<Pick<Part, 'side' | 'position' | 'old_codes' | 'unit'>>): Part {
  return { side: null, position: null, old_codes: [], unit: 'pcs', ...p }
}

/** 20 parts with a sale price, in and out of stock (Q4 (a)). An archived one (99) and one without a price (98) answer 410 (P5). */
export const PARTS: Part[] = [
  part({ id: 1, name: t('Առջևի լուսարձակ, ձախ', 'Передняя фара, левая'), code: 'S07-4121010', old_codes: ['S07-4121010A'], section_id: 1, kind_id: 101, price: 285_000, in_stock: true, models: [S07], side: 'left', position: 'front' }),
  part({ id: 2, name: t('Առջևի լուսարձակ, աջ', 'Передняя фара, правая'), code: 'S07-4121020', section_id: 1, kind_id: 101, price: 285_000, in_stock: false, models: [S07], side: 'right', position: 'front' }),
  part({ id: 3, name: t('Հետևի լապտեր, ձախ', 'Задний фонарь, левый'), code: 'UK-4133010', section_id: 1, kind_id: 102, price: 96_000, in_stock: true, models: [UNIK], side: 'left', position: 'rear' }),
  part({ id: 4, name: t('Առջևի լուսարձակ, ձախ', 'Передняя фара, левая'), code: 'UK-4121010', section_id: 1, kind_id: 101, price: 240_000, in_stock: false, models: [UNIK], side: 'left', position: 'front' }),
  part({ id: 5, name: t('Արգելակային կոճղակներ, առջևի', 'Тормозные колодки, передние'), code: 'CA-3501080', old_codes: ['CA-3501080-01'], section_id: 2, kind_id: 201, price: 28_000, in_stock: true, unit: 'set', models: [UNIK, CS55, CS35], position: 'front' }),
  part({ id: 6, name: t('Արգելակային կոճղակներ, հետևի', 'Тормозные колодки, задние'), code: 'CA-3502080', section_id: 2, kind_id: 201, price: 24_000, in_stock: true, unit: 'set', models: [UNIK, CS55], position: 'rear' }),
  part({ id: 7, name: t('Արգելակային սկավառակ, առջևի', 'Тормозной диск, передний'), code: 'DP-3501075', section_id: 2, kind_id: 202, price: 54_000, in_stock: false, models: [S07, L07], position: 'front' }),
  part({ id: 8, name: t('Յուղի ֆիլտր', 'Масляный фильтр'), code: 'CA-1012010', section_id: 3, kind_id: 301, price: 4_500, in_stock: true, models: [CS35, CS55, UNIK] }),
  part({ id: 9, name: t('Սրահի ֆիլտր', 'Салонный фильтр'), code: 'DP-8107019', section_id: 3, kind_id: 302, price: 7_800, in_stock: true, models: [S07, L07, Q05] }),
  part({ id: 10, name: t('Կողային հայելի, ձախ', 'Боковое зеркало, левое'), code: 'S07-8202010', section_id: 4, kind_id: 401, price: 132_000, in_stock: false, models: [S07], side: 'left' }),
  part({ id: 11, name: t('Առջևի բամպեր', null), code: 'CS35-2803011', section_id: 4, kind_id: 402, price: 168_000, in_stock: true, models: [CS35], position: 'front' }),
  part({ id: 12, name: t('12 Վ մարտկոց', 'Аккумулятор 12 В'), code: 'DP-3703010', section_id: 5, kind_id: 501, price: 62_000, in_stock: true, models: [S07, L07, Q05] }),
  part({ id: 13, name: t('Բարձրավոլտ ապահովիչ', 'Высоковольтный предохранитель'), code: 'DP-3722150', section_id: 5, kind_id: 502, price: 38_000, in_stock: false, models: [S07, L07] }),
  part({ id: 14, name: t('Հատակի գորգեր, լրակազմ', 'Коврики, комплект'), code: 'ACC-S07-MAT', section_id: 6, kind_id: 601, price: 45_000, in_stock: true, unit: 'set', models: [S07] }),
  part({ id: 15, name: t('Հատակի գորգեր, լրակազմ', 'Коврики, комплект'), code: 'ACC-UK-MAT', section_id: 6, kind_id: 601, price: 42_000, in_stock: false, unit: 'set', models: [UNIK] }),
  part({ id: 16, name: t('Լիցքավորման մալուխ Type 2, 5 մ', 'Кабель зарядки Type 2, 5 м'), code: 'ACC-T2-5M', section_id: 7, kind_id: 701, price: 88_000, in_stock: true, models: [S07, L07, Q05] }),
  part({ id: 17, name: t('Դյուրակիր լիցքավորիչ', 'Портативное зарядное'), code: 'ACC-PORT-7', section_id: 7, kind_id: 701, price: 135_000, in_stock: false, models: [S07, L07, Q05] }),
  part({ id: 18, name: t('Բեռնախցիկի կազմակերպիչ', 'Органайзер в багажник'), code: 'ACC-TRUNK-1', section_id: 8, kind_id: 801, price: 19_000, in_stock: true, models: [S07, UNIK, L07] }),
  part({ id: 19, name: t('Ցեխապաշտպաններ, լրակազմ', 'Брызговики, комплект'), code: 'ACC-S07-MUD', section_id: 9, kind_id: 901, price: 23_000, in_stock: true, unit: 'set', models: [S07] }),
  part({ id: 20, name: t('Արգելակային հեղուկ DOT 4', 'Тормозная жидкость DOT 4'), code: 'FL-DOT4-1', section_id: 2, kind_id: 202, price: 6_500, in_stock: true, unit: 'l', models: [CS35, CS55, UNIK, S07] }),
]
/** Archived, and without a price: both answer 410 (P5). */
export const GONE_PART_IDS = [98, 99]

/** The services library's start (database/seeders/ServiceLibrarySeeder.php) with Russian names (Q1 (a): some not yet). */
export const SERVICES: ServiceGroup[] = [
  { id: 1, name: t('Դիագնոստիկա', 'Диагностика'), services: [
    { id: 1, group_id: 1, name: t('Համակարգչային դիագնոստիկա', 'Компьютерная диагностика'), price: 10_000, from: false },
    { id: 2, group_id: 1, name: t('Ընթացային մասի ստուգում', 'Проверка ходовой'), price: 5_000, from: false },
  ] },
  { id: 2, name: t('Շարժիչ', 'Двигатель'), services: [
    { id: 3, group_id: 2, name: t('Յուղի և ֆիլտրի փոխարինում', 'Замена масла и фильтра'), price: 5_000, from: true },
    { id: 4, group_id: 2, name: t('Մոմերի փոխարինում', 'Замена свечей'), price: 8_000, from: true },
    { id: 5, group_id: 2, name: t('Գազաբաշխիչ փոկի փոխարինում', null), price: 35_000, from: true },
  ] },
  { id: 3, name: t('Ընթացային մաս', 'Ходовая часть'), services: [
    { id: 6, group_id: 3, name: t('Արգելակային կոճղակների փոխարինում (առանցք)', 'Замена тормозных колодок (ось)'), price: 8_000, from: false },
    { id: 7, group_id: 3, name: t('Ամորտիզատորի փոխարինում', 'Замена амортизатора'), price: 12_000, from: true },
    { id: 8, group_id: 3, name: t('Անիվների համընկնում', 'Развал-схождение'), price: 10_000, from: false },
  ] },
  { id: 4, name: t('Էլեկտրիկա', 'Электрика'), services: [
    { id: 9, group_id: 4, name: t('Մարտկոցի փոխարինում', 'Замена аккумулятора'), price: 3_000, from: false },
    { id: 10, group_id: 4, name: t('Բարձրավոլտ համակարգի ստուգում', 'Проверка высоковольтной системы'), price: 20_000, from: false },
  ] },
  { id: 5, name: t('Օդորակիչ', 'Кондиционер'), services: [
    { id: 11, group_id: 5, name: t('Օդորակիչի լիցքավորում', 'Заправка кондиционера'), price: 15_000, from: true },
    { id: 12, group_id: 5, name: t('Սրահի ֆիլտրի փոխարինում', 'Замена салонного фильтра'), price: 3_000, from: false },
  ] },
]

/** The site's settings — placeholders until the owner gives them (D-PX-980, D-PX-990). */
export const SETTINGS: Settings = {
  name: 'XYZ Motors',
  phone: '+374 XX XXX XXX',
  whatsapp: '374XXXXXXXX',
  address: t('[Հասցե, Երևան]', '[Адрес, Ереван]'),
  hours: [
    { days: t('Երկ – Ուրբ', 'Пн – Пт'), time: t('[09:00 – 19:00]', '[09:00 – 19:00]') },
    { days: t('Շաբաթ', 'Суббота'), time: t('[10:00 – 16:00]', '[10:00 – 16:00]') },
    { days: t('Կիրակի', 'Воскресенье'), time: t('[հանգստյան]', '[выходной]') },
  ],
  map: { lat: 40.1792, lng: 44.4991 },
  parts_days: { min: 7, max: 14 },
}
