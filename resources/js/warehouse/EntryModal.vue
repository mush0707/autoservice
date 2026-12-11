<script setup lang="ts">
/**
 * Enter a part (E1 — D-AS-3, D-AS-8): the approved «Տեղադրել» window (560 px) grown to four fields and nothing else, in
 * this order (B-STOCK-19): the part — the library's autocomplete, or fixed when opened from the part's page; the quantity
 * there is now — added to what already lies in that place (Q2 (a)), with the result line «A-03-12-ում արդեն կա 3 → կդառնա 6»
 * (B-STOCK-12); the place — the picker, or fixed when opened from a cell (A7); the sale price — prefilled with the part's
 * price, empty and required for a new part or a price of 0, a different number written to the price history; read-only
 * without `warehouse.prices.manage` (B-STOCK-21). A part not in the library is added here by its name, kind and code (Q1 (a),
 * B-STOCK-20, B-AUTO-11; the code — D-AS-10: the typed text goes to the code when it looks like one, `looksLikeCode`). A
 * part without its code shows greyed with «Կոդ չկա» and cannot be picked; its «Տալ կոդ» leaves for the part's page with
 * the code's window open — never a window over this one (B-AUTO-12, B-STOCK-23, B-MODAL-10). One save: the new part, the price change and the stock in one transaction; a refusal stays on its
 * field; the page's numbers change only after the server's answer (B-STOCK-14, -22, B-NEVER-8).
 */
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { IconArrowBackUp } from '@tabler/icons-vue'
import { TAutocomplete, TButton, TInput, TModal, TSelect, useToasts, type AcItem, type AcSource } from '@/ui'
import { pressNavigate } from '@/ui/navigate'
import { afterPress } from '@/ui/motion'
import { formatMoney } from '@/ui/logic/money'
import { useGuard } from '@/stores/guard'
import PlacePicker, { type PlaceValue } from './PlacePicker.vue'
import { findHolder, looksLikeCode, type FoundPart } from './codes'
import QtyStepper from './QtyStepper.vue'
import { entryPrice, entryPriceCheck, resultLine, type PartPlace } from './entry'
import { fmtQty, pick, qtyError } from './logic'
import { useWh } from './useWh'
import type { Section, StockPlace, TreeRow } from './types'

export interface EntryPart { id: number; name: string; oem: string | null; unit: string; total: string; sale_price: number }
const props = defineProps<{
  /** The part, fixed (its page). */
  part?: EntryPart | null
  /** Where the fixed part lies now (its page's places). */
  places?: StockPlace[]
  /** The place, fixed (a cell — A7). */
  cell?: { id: number; full_code: string } | null
  tree?: TreeRow[] | null
  /** The library's sections and kinds — a new part's kind (B-STOCK-20); without them no create row. */
  sections?: Section[]
}>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ 'need-tree': []; saved: [stockId: number | null, place: string, partId: number | null] }>()
const { t, en, qty, name, can } = useWh()
const toasts = useToasts()
const guard = useGuard()
const canPrice = computed(() => can('warehouse.prices.manage'))
const canCreate = computed(() => !props.part && can('warehouse.parts.manage') && !!props.sections?.length)

type Chosen = EntryPart & { places: PartPlace[]; item: AcItem }
type NewPart = { name_hy: string; section_id: string; kind_id: string; oem_code: string }
const start = (): PlaceValue => ({ mode: 'cell', cell: props.cell ? { id: props.cell.id, code: props.cell.full_code } : null, desc: '', descNew: false })
const place = ref<PlaceValue>(start())
const form = useForm({ quantity: '1', price: '' })
const chosen = ref<Chosen | null>(null)
const newPart = ref<NewPart | null>(null)
const clientErr = ref<Partial<Record<'part' | 'place' | 'quantity' | 'price' | 'name' | 'kind' | 'code', string>>>({})
/** B-PARTFORM-6 in the entry: the part that holds the new part's refused code. */
const holder = ref<FoundPart | null>(null)

const part = computed<EntryPart | null>(() => props.part ?? chosen.value)
/** B-STOCK-23: a part fixed by its page that has no code is not entered — said under it, the save refused before the server. */
const fixedNoCode = computed(() => !!props.part && !props.part.oem)
const isNew = computed(() => !!newPart.value)
const current = computed(() => (isNew.value ? 0 : (part.value?.sale_price ?? 0)))
const priceInfo = computed(() => entryPrice(part.value ? current.value : null, isNew.value))
const priceRequired = computed(() => canPrice.value && priceInfo.value.required)
const priceCheck = computed(() => entryPriceCheck(form.price, current.value, priceRequired.value))
const hasPart = computed(() => !!part.value || isNew.value)

/** The price field follows the part: its current price, or empty for a new one or one at 0 (B-STOCK-21). */
function resetPrice() {
  form.price = hasPart.value ? priceInfo.value.start : ''
}
watch(open, (o) => {
  if (!o) return
  place.value = start()
  chosen.value = null
  newPart.value = null
  holder.value = null
  form.defaults({ quantity: '1', price: props.part ? priceInfo.value.start : '' })
  form.reset()
  form.clearErrors()
  clientErr.value = {}
})

/* the part: the library's autocomplete (name, any code, the model it fits) */
interface Found {
  id: number
  name_hy: string
  name_en: string | null
  oem_code: string | null
  old_code: string | null
  unit: string
  total: string
  sale_price: number
  places: PartPlace[]
}
// an empty field offers the 10 latest parts under «Վերջինները» (D-AS-27, B-AUTO-2); typing searches (B-AUTO-3)
const partSource: AcSource = async (q, signal) => {
  const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal })
  const d = (await r.json()) as { data: Found[] }
  return d.data.map((p) => ({
    value: JSON.stringify({ id: p.id, name: name(p), oem: p.oem_code, unit: p.unit, total: p.total, sale_price: p.sale_price, places: p.places }),
    label: name(p),
    hint: [
      p.old_code && p.oem_code ? t('wh.code.oldHit', { old: p.old_code, code: p.oem_code }) : p.oem_code,
      qty(p.total, p.unit),
      p.sale_price ? formatMoney(p.sale_price) : null,
    ].filter(Boolean).join(' · '),
    // B-AUTO-12, B-STOCK-23 (D-AS-10, Q1 (a)): a part without its code is not entered until it gets one
    disabled: p.oem_code ? undefined : t('wh.code.none'),
    action: p.oem_code || !can('warehouse.parts.manage') ? undefined : t('wh.code.give'),
  }))
}
/** B-STOCK-23: «Տալ կոդ» — this window closes (through the guard when dirty) and the part's page opens its code window. */
async function giveCode(item: AcItem) {
  const id = (JSON.parse(item.value) as { id: number }).id
  if (dirty.value && !(await guard.ask())) return
  open.value = false
  // B-PRESS-4: the 150 ms of the chosen state before the page, as every navigation
  afterPress(() => router.visit(`/warehouse/parts/${id}?code=1`))
}
const partItem = computed<AcItem | null>({
  get: () => chosen.value?.item ?? null,
  set: (it) => {
    chosen.value = it ? { ...(JSON.parse(it.value) as Omit<Chosen, 'item'>), item: it } : null
    resetPrice()
  },
})
/** B-STOCK-20, B-AUTO-11: the create row turns the field into the name (the typed text) and the section → kind. */
function startNew(typed: string) {
  chosen.value = null
  const code = looksLikeCode(typed)
  newPart.value = { name_hy: code ? '' : typed, section_id: '', kind_id: '', oem_code: code ? typed.trim() : '' }
  holder.value = null
  clientErr.value = { ...clientErr.value, part: undefined }
  resetPrice()
}
function backToSearch() {
  newPart.value = null
  resetPrice()
}
const sectionOptions = computed(() => (props.sections ?? []).map((s) => ({ value: String(s.id), label: pick(s, en.value) })))
const kindOptions = computed(() =>
  ((props.sections ?? []).find((s) => String(s.id) === newPart.value?.section_id)?.kinds ?? []).map((k) => ({ value: String(k.id), label: pick(k, en.value) })),
)
watch(() => newPart.value?.section_id, () => {
  if (newPart.value && !kindOptions.value.some((k) => k.value === newPart.value!.kind_id)) newPart.value.kind_id = ''
})

/** B-STOCK-12: the result before the save. */
const partPlaces = computed<PartPlace[] | null>(() => {
  if (isNew.value) return []
  if (props.part) return props.places ? props.places.map((p) => ({ cell_id: p.cell?.id ?? null, description_id: p.description?.id ?? null, quantity: p.quantity })) : null
  return chosen.value?.places ?? null
})
const note = computed(() => {
  if (!hasPart.value) return ''
  const r = resultLine(partPlaces.value, place.value, form.quantity)
  if (!r) return ''
  if (r.kind === 'newDesc') return t('wh.putWin.newDesc')
  if (r.kind === 'newPlace') return t('wh.putWin.newPlace', { code: r.code })
  const u = part.value?.unit ?? 'հատ'
  return t('wh.putWin.already', { code: r.code, have: qty(r.have, u), will: qty(r.will, u) })
})
const priceNote = computed(() => {
  const c = priceCheck.value
  if (!c.changed || c.value === null) return ''
  return current.value ? t('wh.entry.priceChange', { from: formatMoney(current.value), to: formatMoney(c.value) }) : t('wh.entry.priceFirst', { to: formatMoney(c.value) })
})
const placeLabel = computed(() => (place.value.mode === 'cell' ? (place.value.cell?.code ?? '') : place.value.desc))
const unitNow = computed(() => part.value?.unit ?? 'հատ')
const dirty = computed(() => form.isDirty || !!place.value.cell !== !!props.cell || !!place.value.desc || !!chosen.value || isNew.value)

function submit() {
  const p = part.value
  const n = newPart.value
  const c = priceCheck.value
  clientErr.value = {
    part: fixedNoCode.value ? t('wh.code.partNoCode') : p || n ? undefined : t('wh.putWin.partRequired'),
    name: n && !n.name_hy.trim() ? t('wh.form.nameRequired') : undefined,
    kind: n && !n.kind_id ? t('wh.form.kindRequired') : undefined,
    code: n && !n.oem_code.trim() ? t('wh.code.required') : undefined,
    // the stepper says a fraction of a whole unit itself (D-AS-16); here it only keeps the save off
    quantity: qtyError('add', form.quantity, 0, unitNow.value) === 'whole' ? undefined : qtyError('add', form.quantity) ? t('wh.putWin.qtyPositive') : undefined,
    place: placeLabel.value ? undefined : t('wh.putWin.placeRequired'),
    price: !canPrice.value || !c.error ? undefined : c.error === 'required' ? t('wh.entry.priceRequired') : t('wh.entry.priceInvalid'),
  }
  if (Object.values(clientErr.value).some(Boolean) || qtyError('add', form.quantity, 0, unitNow.value)) return
  const where = placeLabel.value
  const label = n ? n.name_hy.trim() : p!.name
  const changed = canPrice.value && c.changed && c.value !== null
  holder.value = null
  form
    .transform((d) => ({
      part_id: n ? undefined : p!.id,
      new_part: n ? { name_hy: n.name_hy, kind_id: Number(n.kind_id), oem_code: n.oem_code.trim() } : undefined,
      quantity: d.quantity.trim().replace(',', '.'),
      cell_id: place.value.mode === 'cell' ? place.value.cell?.id : undefined,
      description: place.value.mode === 'desc' ? place.value.desc : undefined,
      // sent only when the person changed it or must give it: an untouched prefill never undoes another person's change
      // made meanwhile; without the prices' key it is never sent (B-STOCK-21)
      sale_price: canPrice.value && c.value !== null && (c.changed || priceRequired.value) ? c.value : undefined,
    }))
    .post('/warehouse/stock', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: (pg) => {
        const q = qty(fmtQty(form.quantity), unitNow.value)
        toasts.show('success', changed ? t('wh.entry.donePrice', { name: label, qty: q, place: where, price: formatMoney(c.value!) }) : t('wh.entry.done', { name: label, qty: q, place: where }))
        const f = (pg.props.flash as { id?: number; part_id?: number } | null) ?? null
        open.value = false
        emit('saved', f?.id ?? null, where, f?.part_id ?? null)
      },
      onError: async (e) => {
        // B-PARTFORM-6: a code another part holds — its name and a link (the entry's new part has no brand)
        if (n && e['new_part.oem_code']) holder.value = await findHolder(n.oem_code.trim(), null, null)
      },
    })
}
const err = (k: string) => (form.errors as Record<string, string>)[k]
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.entry.title')" :dirty="dirty" :close-on-outside="false" :persistent="form.processing">
    <form id="tb-entry-form" class="d-flex flex-column gap-3" novalidate @submit.prevent="submit">
      <div v-if="cell" class="text-secondary">{{ t('wh.cell.title', { code: cell.full_code }) }}</div>
      <div v-if="cell && err('cell_id')" class="alert alert-danger mb-0" role="alert">{{ err('cell_id') }}</div>

      <!-- 1. the part -->
      <div v-if="props.part" class="min-w-0">
        <div class="form-label">{{ t('wh.putWin.part') }}</div>
        <div class="fw-medium">{{ props.part.name }}</div>
        <div class="font-monospace text-secondary small">{{ props.part.oem ?? '—' }} · {{ t('wh.putWin.now', { qty: qty(props.part.total, props.part.unit) }) }}</div>
        <div v-if="fixedNoCode || clientErr.part || err('part_id')" class="invalid-feedback d-block" role="alert">
          {{ fixedNoCode ? t('wh.code.partNoCode') : clientErr.part || err('part_id') }}
        </div>
      </div>
      <Transition v-else name="tb-swap" mode="out-in">
        <div v-if="newPart" key="new" class="d-flex flex-column gap-2">
          <div class="d-flex align-items-center gap-2">
            <div class="form-label mb-0 flex-fill">{{ t('wh.entry.newPart') }}</div>
            <TButton size="sm" :icon="IconArrowBackUp" @click="backToSearch">{{ t('wh.entry.backToSearch') }}</TButton>
          </div>
          <div class="row g-2">
            <div class="col-sm-7">
              <TInput v-model="newPart.name_hy" id="entry-new-name" :label="t('wh.form.nameHy')" :error="clientErr.name || err('new_part.name_hy')" required />
            </div>
            <div class="col-sm-5">
              <TInput
                v-model="newPart.oem_code"
                id="entry-new-code"
                class="font-monospace"
                autocomplete="off"
                :label="t('wh.code.field')"
                :error="clientErr.code || err('new_part.oem_code')"
                required
              />
            </div>
          </div>
          <a
            v-if="holder && err('new_part.oem_code')"
            class="fw-medium"
            :href="`/warehouse/parts/${holder.id}`"
            @click="pressNavigate($event, `/warehouse/parts/${holder.id}`)"
          >{{ t('wh.form.open', { name: name(holder) }) }}</a>
          <div class="row g-2">
            <div class="col-sm-6">
              <TSelect v-model="newPart.section_id" id="entry-new-section" :options="sectionOptions" :label="t('wh.form.section')" :placeholder="t('wh.form.chooseSection')" required />
            </div>
            <div class="col-sm-6">
              <TSelect
                v-model="newPart.kind_id"
                id="entry-new-kind"
                :options="kindOptions"
                :label="t('wh.form.kind')"
                :placeholder="t('wh.form.chooseKind')"
                :disabled="!newPart.section_id"
                :error="clientErr.kind || err('new_part.kind_id')"
                required
              />
            </div>
          </div>
          <div class="form-hint">{{ t('wh.entry.newPartHint') }}</div>
        </div>
        <TAutocomplete
          v-else
          key="search"
          v-model="partItem"
          id="entry-part"
          :source="partSource"
          :label="t('wh.putWin.part')"
          :placeholder="t('wh.entry.partPh')"
          :empty-heading="t('ui.latest')"
          :can-create="canCreate"
          :create-label="(q: string) => t('wh.entry.newPartRow', { q })"
          :error="clientErr.part || err('part_id')"
          required
          @create="startNew"
          @action="giveCode"
        />
      </Transition>

      <!-- 2. the quantity there is now -->
      <QtyStepper v-model="form.quantity" :unit="unitNow" :label="t('wh.entry.qty')" :error="clientErr.quantity || err('quantity')" :hint="note" />

      <!-- 3. the place -->
      <PlacePicker
        v-if="!cell"
        v-model="place"
        id-prefix="entry"
        :tree="tree ?? null"
        :error-cell="clientErr.place || err('cell_id')"
        :error-desc="clientErr.place || err('description')"
        @need-tree="emit('need-tree')"
      />

      <!-- 4. the sale price -->
      <div v-if="canPrice" class="tb-field-short">
        <TInput
          v-model="form.price"
          id="entry-price"
          inputmode="numeric"
          :label="t('wh.entry.price')"
          :disabled="!hasPart"
          :required="priceRequired"
          :error="clientErr.price || err('sale_price')"
          :hint="hasPart ? priceNote : t('wh.entry.priceAfterPart')"
        >
          <template #append><span class="px-2">֏</span></template>
        </TInput>
      </div>
      <div v-else>
        <div class="form-label">{{ t('wh.entry.price') }}</div>
        <div class="tb-num user-select-all">{{ hasPart && current ? formatMoney(current) : '—' }}</div>
        <div class="form-hint">{{ t('wh.entry.priceReadOnly') }}</div>
      </div>
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-entry-form" :loading="form.processing">{{ t('wh.entry.save') }}</TButton>
    </template>
  </TModal>
</template>
