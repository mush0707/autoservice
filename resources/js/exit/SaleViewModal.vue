<script setup lang="ts">
/**
 * The sale's window and W4 — a return (B-EXIT-20, B-RETURN-1…6, the approved design D-AS-41). The sale: its client, source
 * (its work order with the plate, or «Ուղղակի վաճառք»), date, who sold it; its lines (the price, the amount, what came back),
 * the total; its returns. «Վերադարձնել» (with `warehouse.exit`) replaces the body with the return (B-MODAL-10, -11): each line
 * its stepper (at most what may still come back — said on the line), and once above 0 «Սարքին / Փչացած» with where it goes
 * («Չդասավորված» or written off); a note; the foot sums what goes back at the sale's prices; «Ձևակերպել վերադարձը» sends
 * once. lg on a desktop, record rows on a phone; the view closes on an outside press, the return does not (B-MODAL-7).
 */
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { IconCircleCheck, IconCircleX } from '@tabler/icons-vue'
import { TButton, TModal, TSegmented, TSkeleton, TInput, useMedia, PHONE } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { toMilli } from '@/warehouse/logic'
import { useCs } from '@/clients/useCs'
import { returnState, type ReturnPick } from './logic'
import type { SaleView } from './types'

const props = defineProps<{ sale: SaleView | null; loading?: boolean }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ returned: [saleId: number, number: string, sum: number] }>()
const { t, name, qty, dram, can } = useCs()
const page = usePage()
const phone = useMedia(PHONE)

const mode = ref<'view' | 'return'>('view')
const picks = ref<Record<number, ReturnPick>>({})
const note = ref('')
const tried = ref(false)
const errors = ref<Record<string, string>>({})
const sending = ref(false)
watch(open, (o) => {
  if (!o) return
  mode.value = 'view'
  picks.value = {}
  note.value = ''
  tried.value = false
  errors.value = {}
})
const s = computed(() => props.sale)
const canReturn = computed(() => !!s.value && can('warehouse.exit') && s.value.lines.some((l) => (toMilli(l.returnable) ?? 0) > 0))
const src = computed(() => (s.value?.work_order ? [s.value.work_order.number, s.value.plate].filter(Boolean).join(' · ') : t('ex.direct')))

/* «Հետ» keeps what was typed: «Վերադարձնել» again finds it (B-NEVER-7); only a new opening of the window starts empty */
function startReturn() {
  if (!s.value) return
  if (!s.value.lines.every((l) => picks.value[l.id])) picks.value = Object.fromEntries(s.value.lines.map((l) => [l.id, { quantity: '0', broken: false }]))
  mode.value = 'return'
}
const rs = computed(() => (s.value ? returnState(s.value.lines, picks.value) : null))
function lineErr(id: number, i: number, returnable: string, unit: string) {
  const srv = errors.value[`lines.${rs.value?.payload.findIndex((p) => p.sale_line_id === id)}.quantity`]
  if (srv) return srv
  if (rs.value?.over.includes(id) || rs.value?.fraction.includes(id)) return t('ex.rt.over', { q: qty(returnable, unit) })
  void i
  return undefined
}
const topErr = computed(() => errors.value.lines ?? errors.value.sale_id ?? (tried.value && !rs.value?.payload.length ? t('ex.rt.none') : undefined))
const blocked = computed(() => !rs.value || !rs.value.payload.length || rs.value.over.length > 0 || rs.value.fraction.length > 0)
const dirty = computed(() => mode.value === 'return' && (!!rs.value?.payload.length || !!note.value.trim()))
const condOptions = computed(() => [
  { value: 'good', label: t('ex.rt.good'), icon: IconCircleCheck },
  { value: 'broken', label: t('ex.rt.broken'), icon: IconCircleX },
])
const setBroken = (id: number, v: string) => (picks.value[id] = { ...picks.value[id]!, broken: v === 'broken' })

function give() {
  tried.value = true
  if (!s.value || blocked.value || sending.value) return
  sending.value = true
  const sum = rs.value!.total
  const sale = s.value
  router.post('/warehouse/exit/returns', { sale_id: sale.id, note: note.value.trim() || null, lines: rs.value!.payload }, {
    preserveScroll: true,
    onSuccess: () => {
      const f = (page.props.flash ?? {}) as { number?: string }
      open.value = false
      emit('returned', sale.id, f.number ?? '', sum)
    },
    onError: (e) => (errors.value = e as Record<string, string>),
    onFinish: () => (sending.value = false),
  })
}
const title = computed(() => (!s.value ? t('ex.sale') : mode.value === 'view' ? t('ex.sv.title', { number: s.value.number }) : t('ex.rt.title', { number: s.value.number })))
</script>

<template>
  <TModal v-model:open="open" :title="title" size="lg" :dirty="dirty && !sending" :close-on-outside="mode === 'view'" :persistent="sending">
    <div v-if="loading && !s" class="d-flex flex-column gap-2" :aria-label="t('ex.sv.loading')"><TSkeleton :lines="4" /></div>
    <div v-else-if="!s" class="text-secondary">{{ t('ex.sv.gone') }}</div>
    <div v-else-if="mode === 'view'" class="d-flex flex-column gap-3">
      <div class="datagrid tb-datagrid">
        <div class="datagrid-item"><div class="datagrid-title">{{ t('ex.colClient') }}</div><div class="datagrid-content fw-medium">{{ s.client.name }}</div></div>
        <div class="datagrid-item"><div class="datagrid-title">{{ t('ex.colSource') }}</div><div class="datagrid-content">{{ src }}</div></div>
        <div class="datagrid-item"><div class="datagrid-title">{{ t('ex.sv.date') }}</div><div class="datagrid-content tb-num">{{ s.at }}</div></div>
        <div class="datagrid-item"><div class="datagrid-title">{{ t('ex.sv.by') }}</div><div class="datagrid-content">{{ s.who || '—' }}</div></div>
      </div>
      <div v-if="!phone" class="table-responsive tb-ex-box">
        <table class="table table-vcenter card-table mb-0">
          <thead>
            <tr>
              <th>{{ t('ex.sv.line') }}</th>
              <th class="text-end">{{ t('ex.colQty') }}</th>
              <th class="text-end">{{ t('ex.colPrice') }}</th>
              <th class="text-end">{{ t('ex.colAmount') }}</th>
              <th class="text-end">{{ t('ex.colReturned') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="l in s.lines" :key="l.id">
              <td class="tb-cell-text"><div class="fw-medium lh-sm">{{ name(l.part) }}</div><div class="font-monospace small">{{ l.part.oem_code ?? t('ex.noCode') }}</div></td>
              <td class="text-end tb-num text-nowrap">{{ qty(l.quantity, l.part.unit) }}</td>
              <td class="text-end tb-num text-nowrap">{{ dram(l.price) }}</td>
              <td class="text-end tb-num fw-medium text-nowrap">{{ dram(l.amount) }}</td>
              <td class="text-end tb-num text-nowrap" :class="(toMilli(l.returned) ?? 0) > 0 ? 'text-orange fw-medium' : 'text-secondary'">{{ (toMilli(l.returned) ?? 0) > 0 ? qty(l.returned, l.part.unit) : '—' }}</td>
            </tr>
          </tbody>
          <tfoot>
            <tr><th colspan="3" class="text-start">{{ t('cs.service.total') }}</th><td class="text-end tb-num fw-bold text-nowrap">{{ dram(s.total) }}</td><td></td></tr>
          </tfoot>
        </table>
      </div>
      <template v-else>
        <div class="list-group">
          <div v-for="l in s.lines" :key="l.id" class="list-group-item">
            <div class="d-flex gap-2"><div class="fw-medium flex-fill lh-sm">{{ name(l.part) }}</div><div class="tb-num fw-medium text-nowrap">{{ dram(l.amount) }}</div></div>
            <div class="tb-num text-secondary small">{{ qty(l.quantity, l.part.unit) }} × {{ dram(l.price) }}<template v-if="(toMilli(l.returned) ?? 0) > 0"> · <span class="text-orange">{{ t('ex.colReturned') }} {{ qty(l.returned, l.part.unit) }}</span></template></div>
          </div>
        </div>
        <div class="tb-note-box tb-num d-flex justify-content-between fw-bold"><span>{{ t('cs.service.total') }}</span><span>{{ dram(s.total) }}</span></div>
      </template>
      <div v-if="s.returns.length">
        <div class="form-label">{{ t('ex.sv.returns') }}</div>
        <div class="list-group">
          <div v-for="r in s.returns" :key="r.id" class="list-group-item d-flex flex-wrap gap-2 align-items-center">
            <span class="font-monospace fw-bold">{{ r.number }}</span>
            <span class="tb-num text-secondary small">{{ r.at }}</span>
            <span class="flex-fill text-secondary small">{{ r.note }}</span>
            <span class="tb-num fw-medium text-orange text-nowrap">−{{ dram(r.total) }}</span>
          </div>
        </div>
      </div>
    </div>

    <div v-else class="d-flex flex-column gap-3">
      <div class="text-secondary">{{ t('ex.rt.lead') }}</div>
      <div class="list-group">
        <div v-for="(l, i) in s.lines" :key="l.id" class="list-group-item" :class="{ 'tb-ex-muted': (toMilli(l.returnable) ?? 0) === 0 }">
          <div class="d-flex flex-wrap gap-3 align-items-start">
            <div class="flex-fill min-w-0 tb-ex-place">
              <div class="fw-medium lh-sm">{{ name(l.part) }}</div>
              <div class="font-monospace small">{{ l.part.oem_code ?? t('ex.noCode') }}</div>
              <div class="tb-num text-wrap text-secondary small mt-1">
                {{ (toMilli(l.returned) ?? 0) > 0 ? t('ex.rt.metaBack', { q: qty(l.quantity, l.part.unit), back: qty(l.returned, l.part.unit), price: dram(l.price) }) : t('ex.rt.meta', { q: qty(l.quantity, l.part.unit), price: dram(l.price) }) }}
              </div>
            </div>
            <QtyStepper
              v-model="picks[l.id]!.quantity"
              class="mb-0 tb-ex-stepper"
              :unit="l.part.unit"
              :min="0"
              hide-label
              :disabled="(toMilli(l.returnable) ?? 0) === 0"
              :label="`${t('ex.rt.title', { number: s.number })} · ${name(l.part)}`"
              :error="lineErr(l.id, i, l.returnable, l.part.unit)"
            />
          </div>
          <div v-if="(toMilli(picks[l.id]?.quantity) ?? 0) > 0" class="d-flex flex-wrap gap-2 align-items-center mt-2">
            <TSegmented :model-value="picks[l.id]?.broken ? 'broken' : 'good'" :options="condOptions" :label="t('ex.rt.condition')" size="sm" @update:model-value="(v: string) => setBroken(l.id, v)" />
            <span class="text-secondary small flex-fill">{{ picks[l.id]?.broken ? t('ex.rt.whereBroken') : t('ex.rt.whereGood') }}</span>
          </div>
        </div>
      </div>
      <TInput v-model="note" :label="t('ex.rt.note')" :placeholder="t('ex.rt.notePh')" :error="errors.note" class="mb-0" />
      <div v-if="topErr" class="text-danger small" role="alert">{{ topErr }}</div>
    </div>

    <template #footer="{ close }">
      <template v-if="mode === 'view'">
        <span v-if="s && !canReturn && can('warehouse.exit')" class="text-secondary small me-auto">{{ t('ex.sv.allBack') }}</span>
        <TButton :class="{ 'flex-fill': phone }" @click="close">{{ t('cs.service.close') }}</TButton>
        <TButton v-if="s && can('warehouse.exit')" :class="{ 'flex-fill': phone }" :disabled="!canReturn" @click="startReturn">{{ t('ex.sv.give') }}</TButton>
      </template>
      <template v-else>
        <span v-if="!phone" class="text-secondary tb-num me-auto">{{ t('ex.rt.sum', { sum: dram(rs?.total ?? 0) }) }}</span>
        <TButton :class="{ 'flex-fill': phone }" :disabled="sending" @click="mode = 'view'">{{ t('ex.sl.back') }}</TButton>
        <TButton variant="main" :class="{ 'flex-fill': phone }" :loading="sending" :disabled="blocked" @click="give">{{ t('ex.rt.make') }}</TButton>
      </template>
    </template>
  </TModal>
</template>
