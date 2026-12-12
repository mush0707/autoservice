<script setup lang="ts">
/**
 * W2 — answer a request (B-EXIT-23, -5, -6, the approved design D-AS-41): the part with its code; three tiles — the work order
 * with its car, the quantity asked, the free total (orange when it is short); «Որտեղից»: every place holding the part with its
 * free quantity, a stepper each, prefilled from the fullest (B-EXIT-5); the line under them says what is given and what stays
 * missing («Տրվում է 3-ը 5-ից · Պակաս՝ 2»). A place above its free quantity is said under its stepper and holds the send.
 * «Չկա» answers with nothing (all missing); the main «Տալ 3 լ» names what it gives and is off at 0. md, a form: no outside
 * close, the guard once a quantity was changed (B-MODAL-7, -8). The server's refusal stands on its place (G-UX-05).
 */
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { IconMapPin, IconPackage } from '@tabler/icons-vue'
import { TButton, TModal, useMedia, useToasts, PHONE } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import { fmtQty, fromMilli, toMilli } from '@/warehouse/logic'
import { useCs } from '@/clients/useCs'
import { answerState, prefillAnswer } from './logic'
import type { ExRequest } from './types'

const props = defineProps<{ request: ExRequest | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ answered: [id: number] }>()
const { t, name, qty, carTitle } = useCs()
const toasts = useToasts()
const phone = useMedia(PHONE)

const picks = ref<Record<number, string>>({})
const start = ref<Record<number, string>>({})
const errors = ref<Record<string, string>>({})
const sending = ref<'give' | 'none' | null>(null)
watch(open, (o) => {
  if (!o || !props.request) return
  picks.value = prefillAnswer(props.request.places, props.request.quantity)
  start.value = { ...picks.value }
  errors.value = {}
})
const r = computed(() => props.request)
const u = computed(() => r.value?.part.unit ?? 'հատ')
const st = computed(() => (r.value ? answerState(picks.value, r.value.places, r.value.quantity, u.value) : null))
const placeErr = (stockId: number, place: string, free: string) => {
  const s = st.value
  if (!s) return undefined
  if (s.over.includes(stockId)) return t('ex.acc.over', { place, free: qty(free, u.value), max: fmtQty(free) })
  const i = s.picks.findIndex((p) => p.stock_id === stockId)
  return errors.value[`picks.${i}.quantity`] ?? errors.value[`picks.${i}.stock_id`]
}
const shortFree = computed(() => !!r.value && (toMilli(r.value.free) ?? 0) < (toMilli(r.value.quantity) ?? 0))
const dirty = computed(() => JSON.stringify(picks.value) !== JSON.stringify(start.value))
const blocked = computed(() => !st.value || st.value.sum <= 0 || st.value.over.length > 0 || st.value.fraction.length > 0 || st.value.aboveAsked)
const topErr = computed(() => errors.value.picks ?? errors.value.status ?? (st.value?.aboveAsked && r.value ? t('ex.acc.aboveAsked', { asked: qty(r.value.quantity, u.value) }) : undefined))

function send(kind: 'give' | 'none') {
  const req = r.value
  if (!req || sending.value || (kind === 'give' && blocked.value)) return
  sending.value = kind
  const data = { picks: kind === 'give' ? st.value!.picks : [] }
  router.put(`/warehouse/exit/requests/${req.id}`, data, {
    preserveScroll: true,
    onSuccess: () => {
      const label = name(req.part)
      toasts.show(
        'success',
        kind === 'give'
          ? t('ex.acc.given', { number: req.work_order.number, name: label, q: qty(fromMilli(st.value?.sum ?? 0), u.value), asked: qty(req.quantity, u.value) })
          : t('ex.acc.noneDone', { number: req.work_order.number, name: label }),
      )
      open.value = false
      emit('answered', req.id)
    },
    onError: (e) => (errors.value = e as Record<string, string>),
    onFinish: () => (sending.value = null),
  })
}
const okLabel = computed(() => (st.value && st.value.sum > 0 ? t('ex.acc.giveN', { q: qty(fromMilli(st.value.sum), u.value) }) : t('ex.acc.give')))
</script>

<template>
  <TModal v-model:open="open" :title="t('ex.acc.title')" :dirty="dirty" :close-on-outside="false" :persistent="!!sending">
    <div v-if="r && st" class="d-flex flex-column gap-3">
      <div class="d-flex gap-3 align-items-center">
        <span class="avatar tb-wh-avatar"><IconPackage :size="20" aria-hidden="true" /></span>
        <div class="min-w-0 flex-fill">
          <div class="fw-medium">{{ name(r.part) }}</div>
          <div class="font-monospace text-secondary small">{{ r.part.oem_code ?? t('ex.noCode') }}</div>
        </div>
      </div>
      <div class="tb-ex-tiles tb-num">
        <div class="tb-ex-tile">
          <div class="text-secondary small">{{ t('ex.colWo') }}</div>
          <div class="font-monospace fw-bold">{{ r.work_order.number }}</div>
          <div class="text-secondary small text-truncate">{{ [carTitle(r.car), r.car.plate].filter(Boolean).join(' · ') }}</div>
        </div>
        <div class="tb-ex-tile">
          <div class="text-secondary small">{{ t('ex.colAsked') }}</div>
          <div class="fw-bold fs-2 lh-sm">{{ qty(r.quantity, u) }}</div>
        </div>
        <div class="tb-ex-tile">
          <div class="text-secondary small">{{ t('ex.colFree') }}</div>
          <div class="fw-bold fs-2 lh-sm" :class="{ 'text-orange': shortFree }">{{ qty(r.free, u) }}</div>
        </div>
      </div>
      <div v-if="r.places.length">
        <div class="form-label">{{ t('ex.acc.fromWhere') }}</div>
        <div class="list-group">
          <div v-for="p in r.places" :key="p.stock_id" class="list-group-item d-flex flex-wrap gap-2 align-items-center">
            <IconMapPin :size="20" class="text-secondary flex-shrink-0" aria-hidden="true" />
            <div class="flex-fill min-w-0 tb-ex-place">
              <div class="fw-medium" :class="{ 'font-monospace': !p.unplaced }">{{ p.unplaced ? t('ex.acc.unplaced') : p.place }}</div>
              <div class="tb-num text-secondary small">{{ t('ex.colFree') }} {{ qty(p.free, u) }}</div>
            </div>
            <QtyStepper
              v-model="picks[p.stock_id]!"
              class="tb-ex-stepper mb-0"
              :unit="u"
              :min="0"
              hide-label
              :label="`${t('ex.acc.give')} · ${p.unplaced ? t('ex.acc.unplaced') : p.place}`"
              :error="placeErr(p.stock_id, p.unplaced ? t('ex.acc.unplaced') : p.place, p.free)"
            />
          </div>
        </div>
      </div>
      <div v-else class="alert alert-warning m-0" role="status">{{ t('ex.acc.noPlaces') }}</div>
      <div class="tb-note-box tb-num fw-bold d-flex flex-wrap gap-2">
        <span class="flex-fill">{{ st.missing === 0 ? t('ex.acc.full', { q: qty(fromMilli(st.sum), u) }) : t('ex.acc.partial', { q: qty(fromMilli(st.sum), u), asked: qty(r.quantity, u) }) }}</span>
        <span v-if="st.missing > 0" class="text-orange">{{ t('ex.acc.missing', { q: qty(fromMilli(st.missing), u) }) }}</span>
      </div>
      <div v-if="topErr" class="text-danger small" role="alert">{{ topErr }}</div>
    </div>
    <template #footer="{ close }">
      <TButton :class="{ 'flex-fill': phone }" :disabled="!!sending" @click="close">{{ t('cs.service.close') }}</TButton>
      <TButton :class="{ 'flex-fill': phone }" :loading="sending === 'none'" :disabled="!!sending" @click="send('none')">{{ t('ex.acc.none') }}</TButton>
      <TButton variant="main" :class="{ 'flex-fill': phone }" :loading="sending === 'give'" :disabled="blocked || !!sending" @click="send('give')">{{ okLabel }}</TButton>
    </template>
  </TModal>
</template>
