<script setup lang="ts">
/**
 * W5 — a write-off (B-EXIT-21, B-WRITEOFF-1…4, the approved design D-AS-41): the part (searched in the warehouse, or fixed when
 * the window comes from an order's damaged item — «Վնասված է հասել՝ ինվոյս …», its place fixed «Վնասված ժամանածներ»); the
 * place (its free quantity, the fullest first); the quantity (at most the place's free one, or what is left of the damaged
 * item — said under the stepper); the reason — Վնասված · Կորած · Ներքին օգտագործում · Այլ — a segmented choice (a select on a
 * phone, where the four do not fit); the note,
 * required for «Այլ» (said on it). It stands in danger (the stock goes down at once): «Դուրս գրել · 2 հատ» outlined in
 * danger (B-CONFIRM-4), the window itself the confirm. md, a form: no outside close, the guard once something is in it.
 */
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { IconPackage } from '@tabler/icons-vue'
import { TAutocomplete, TButton, TModal, TSegmented, TSelect, TTextarea, useMedia, useToasts, PHONE, type AcItem, type AcSource } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { fmtQty, toMilli, countsWhole } from '@/warehouse/logic'
import { useCs } from '@/clients/useCs'
import { reloadProp } from './reload'
import type { DamagedRow, ExPart, PartPlaces, WriteOffReason } from './types'

const props = defineProps<{ damaged: DamagedRow | null; reasons: WriteOffReason[] }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ done: [id: number] }>()
const { t, name, qty, can, unit } = useCs()
const toasts = useToasts()
const phone = useMedia(PHONE)

const part = ref<ExPart | null>(null)
const places = ref<PartPlaces['places']>([])
const stock = ref('')
const quantity = ref('1')
const reason = ref<WriteOffReason>('damaged')
const note = ref('')
const tried = ref(false)
const errors = ref<Record<string, string>>({})
const sending = ref(false)
const loading = ref(false)
watch(open, (o) => {
  if (!o) return
  part.value = props.damaged?.part ?? null
  places.value = []
  stock.value = ''
  quantity.value = props.damaged ? props.damaged.left : '1'
  reason.value = 'damaged'
  note.value = ''
  tried.value = false
  errors.value = {}
})

interface Found { id: number; name_hy: string; name_en: string | null; oem_code: string | null; unit: string; free: string }
const partSource: AcSource = async (q, signal) => {
  const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal })
  const d = (await r.json()) as { data: Found[] }
  return d.data.map((p) => ({ value: String(p.id), label: name(p), hint: p.oem_code ?? t('ex.noCode'), disabled: (toMilli(p.free) ?? 0) <= 0 ? t('ex.sl.noFree') : undefined, data: p }) satisfies AcItem)
}
const partPick = computed<AcItem | null>({
  get: () => null,
  set: (it) => {
    if (!it || it.disabled) return
    void pickPart((it.data as Found).id)
  },
})
async function pickPart(id: number) {
  loading.value = true
  const got = await reloadProp<PartPlaces>('partPlaces', { part: id })
  loading.value = false
  if (!got) return
  part.value = got.part
  places.value = got.places.filter((p) => (toMilli(p.free) ?? 0) > 0).sort((a, b) => (toMilli(b.free) ?? 0) - (toMilli(a.free) ?? 0))
  stock.value = places.value[0] ? String(places.value[0].id) : ''
  quantity.value = '1'
}
const placeName = (p: PartPlaces['places'][number]) => p.cell?.full_code ?? p.description?.text ?? t('ex.acc.unplaced')
const placeOptions = computed(() => places.value.map((p) => ({ value: String(p.id), label: t('ex.sl.placeOpt', { place: placeName(p), free: qty(p.free, part.value?.unit ?? '') }) })))
const place = computed(() => places.value.find((p) => String(p.id) === stock.value) ?? null)
const u = computed(() => part.value?.unit ?? 'հատ')

const qtyErr = computed(() => {
  if (errors.value.quantity) return errors.value.quantity
  const m = toMilli(quantity.value) ?? 0
  if (props.damaged && m > (toMilli(props.damaged.left) ?? 0)) return t('ex.wf.overDamaged', { left: qty(props.damaged.left, u.value) })
  if (!props.damaged && place.value && m > (toMilli(place.value.free) ?? 0)) return t('ex.wf.over', { place: placeName(place.value), free: qty(place.value.free, u.value), max: fmtQty(place.value.free) })
  if (tried.value && (m <= 0 || (countsWhole(u.value) && m % 1000 !== 0))) return t('ex.ms.qtyErr', { unit: unit(u.value) })
  return undefined
})
const noteErr = computed(() => errors.value.note ?? (tried.value && reason.value === 'other' && !note.value.trim() ? t('ex.wf.noteReq') : undefined))
const partErr = computed(() => (tried.value && !part.value ? t('ex.wf.pickPart') : undefined))
const placeErr = computed(() => errors.value.stock_id ?? errors.value.damaged_item_id ?? (tried.value && part.value && !props.damaged && !stock.value ? t('ex.wf.pickPlace') : undefined))
const reasonOptions = computed(() => props.reasons.map((r) => ({ value: r, label: t(`ex.reasons.${r}`) })))
const dirty = computed(() => (!props.damaged && !!part.value) || !!note.value.trim())

function send() {
  tried.value = true
  errors.value = {}
  if (sending.value || !part.value || qtyErr.value || noteErr.value || placeErr.value || (!props.damaged && !stock.value)) return
  sending.value = true
  const p = part.value
  const q = quantity.value
  const data = { ...(props.damaged ? { damaged_item_id: props.damaged.id } : { stock_id: Number(stock.value) }), quantity: q, reason: reason.value, note: note.value.trim() || null }
  router.post('/warehouse/exit/write-offs', data, {
    preserveScroll: true,
    onSuccess: (pg) => {
      toasts.show('success', t('ex.wf.done', { name: name(p), q: qty(q, p.unit) }))
      open.value = false
      const id = (pg.props.flash as { id?: number } | null)?.id
      if (id) emit('done', id)
    },
    onError: (e) => (errors.value = e as Record<string, string>),
    onFinish: () => (sending.value = false),
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('ex.wf.title')" status="danger" :dirty="dirty && !sending" :close-on-outside="false" :persistent="sending">
    <div class="d-flex flex-column gap-3">
      <div v-if="part">
        <div class="form-label required">{{ t('ex.wf.part') }}</div>
        <div class="d-flex gap-3 align-items-center tb-ex-picked">
          <IconPackage :size="22" class="text-secondary flex-shrink-0" aria-hidden="true" />
          <div class="flex-fill min-w-0">
            <div class="fw-medium">{{ name(part) }}</div>
            <div class="font-monospace text-secondary small">{{ part.oem_code ?? t('ex.noCode') }}</div>
          </div>
          <TButton v-if="!damaged" size="sm" @click="part = null">{{ t('ex.sl.change') }}</TButton>
        </div>
        <div v-if="damaged" class="form-hint mt-1">{{ t('ex.wf.from', { invoice: damaged.invoice ?? '—' }) }}</div>
      </div>
      <TAutocomplete v-else-if="can('warehouse.view')" v-model="partPick" :source="partSource" :label="t('ex.wf.part')" required :placeholder="t('ex.sl.partPh')" :error="partErr" :hint="loading ? t('ex.sl.loading') : undefined" class="mb-0" />
      <div v-else class="text-secondary small">{{ t('ex.noLookup') }}</div>

      <div v-if="part" class="tb-ex-two">
        <div v-if="damaged">
          <div class="form-label required">{{ t('ex.wf.place') }}</div>
          <div class="form-control-plaintext">{{ t('ex.wf.damagedPlace') }}</div>
          <div v-if="placeErr" class="invalid-feedback d-block">{{ placeErr }}</div>
        </div>
        <TSelect v-else-if="places.length" v-model="stock" :options="placeOptions" :label="t('ex.wf.place')" required :error="placeErr" class="mb-0" />
        <div v-else class="text-secondary small">{{ t('ex.wf.noPlaces') }}</div>
        <QtyStepper v-model="quantity" class="mb-0" :unit="u" :label="t('ex.wf.qty')" :error="qtyErr" />
      </div>
      <TSelect v-if="phone" :model-value="reason" :options="reasonOptions" :label="t('ex.wf.reason')" required class="mb-0" @update:model-value="(v: string) => (reason = v as WriteOffReason)" />
      <div v-else>
        <div class="form-label required">{{ t('ex.wf.reason') }}</div>
        <TSegmented :model-value="reason" :options="reasonOptions" :label="t('ex.wf.reason')" @update:model-value="(v: string) => (reason = v as WriteOffReason)" />
      </div>
      <TTextarea
        v-model="note"
        :label="t('ex.wf.note')"
        :required="reason === 'other'"
        :rows="2"
        :placeholder="reason === 'other' ? t('ex.wf.notePhOther') : t('ex.wf.notePh')"
        :error="noteErr"
        class="mb-0"
      />
      <div v-if="errors.reason" class="text-danger small" role="alert">{{ errors.reason }}</div>
    </div>
    <template #footer="{ close }">
      <TButton :class="{ 'flex-fill': phone }" :disabled="sending" @click="close">{{ t('cs.service.close') }}</TButton>
      <TButton variant="danger" :class="{ 'flex-fill': phone }" :loading="sending" :disabled="!part" @click="send">{{ t('ex.wf.ok', { q: qty(quantity || '0', u) }) }}</TButton>
    </template>
  </TModal>
</template>
