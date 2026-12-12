<script setup lang="ts">
/**
 * S6 — «Պատվիրել պակասը» (B-WORK-24, B-EXIT-11, -12, the approved design D-AS-41): two steps on one window (B-MODAL-11, TSteps).
 * 1 «Տողեր և քանակ»: each missing line not ordered yet — its checkbox (picked at first), asked, issued, missing (orange) and
 * the stepper of how many to order (the missing at first; it may differ); a line not picked is muted and its stepper off; the
 * foot «Ընտրված է 1-ը 2-ից», «Հաջորդը» off while none is picked. 2 «Որտեղ պատվիրել»: what is ordered in one line, two tiles —
 * «Կցել պատվերին» (a draft or waiting order, listed with its status, supplier and lines — `openOrders` on a partial reload,
 * B-ORDER-9) or «Նոր սևագիր» (no supplier yet — chosen on the order's page, B-EXIT-12); «Հետ», the main «Ավելացնել P-0009-ին»
 * / «Ստեղծել սևագիր». A refusal stands on its line (step 1) or under the orders (step 2). md → lg with its table; a form: no
 * outside close, the guard once a line changed.
 */
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { IconCircleCheck, IconFilePencil, IconFilePlus } from '@tabler/icons-vue'
import { TBadge, TButton, TCheckbox, TErrorState, TModal, TSteps, useMedia, useToasts, vPress, PHONE, type StepItem } from '@/ui'
import QtyStepper from '@/warehouse/QtyStepper.vue'
import StatusBadge from '@/orders/StatusBadge.vue'
import { missingLines } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import { initialMissPicks, missPayload, type MissPick } from '@/exit/logic'
import { reloadProp } from '@/exit/reload'
import type { AttachOrder } from '@/exit/types'
import type { OrderStatus } from '@/orders/types'
import type { WorkOrderView } from '@/clients/types'

const props = defineProps<{ order: WorkOrderView }>()
const open = defineModel<boolean>('open', { default: false })
const { t, name, qty, can, unit } = useCs()
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)

const lines = computed(() => missingLines(props.order.parts, props.order.status))
const step = ref<1 | 2>(1)
const picks = ref<Record<number, MissPick>>({})
const start = ref('')
const mode = ref<'attach' | 'new'>('attach')
const chosen = ref<number | null>(null)
const orders = ref<AttachOrder[] | null>(null)
const errors = ref<Record<string, string>>({})
const sending = ref(false)
watch(open, async (o) => {
  if (!o) return
  step.value = 1
  picks.value = initialMissPicks(lines.value)
  start.value = JSON.stringify(picks.value)
  errors.value = {}
  chosen.value = null
  touched.value = false
  await loadOrders()
})
/* the orders arrive while the person may already be on step 2: what they chose is never overwritten; a failed read says so */
const touched = ref(false)
const ordersErr = ref(false)
async function loadOrders() {
  orders.value = null
  ordersErr.value = false
  const got = await reloadProp<AttachOrder[]>('openOrders', {})
  ordersErr.value = got === null
  orders.value = got ?? []
  if (touched.value) return
  mode.value = orders.value.length ? 'attach' : 'new'
  chosen.value = orders.value[0]?.id ?? null
}
const pickMode = (m: 'attach' | 'new') => {
  touched.value = true
  mode.value = m
}
const pickOrder = (id: number) => {
  touched.value = true
  chosen.value = id
}
const pay = computed(() => missPayload(lines.value, picks.value))
const pickedN = computed(() => lines.value.filter((l) => picks.value[l.id]?.on).length)
const dirty = computed(() => step.value === 2 || JSON.stringify(picks.value) !== start.value)
const steps = computed<StepItem[]>(() => [
  { key: 's1', label: t('ex.ms.s1'), current: step.value === 1 },
  { key: 's2', label: t('ex.ms.s2'), current: step.value === 2 },
])
const lineErr = (id: number, u: string) => {
  const i = pay.value.lines.findIndex((l) => l.line_id === id)
  return errors.value[`lines.${i}.quantity`] ?? errors.value[`lines.${i}.line_id`] ?? (pay.value.bad.includes(id) ? t('ex.ms.qtyErr', { unit: unit(u) }) : undefined)
}
const list = computed(() =>
  lines.value.filter((l) => picks.value[l.id]?.on).map((l) => `${name(l.part)} · ${qty(picks.value[l.id]!.quantity, l.part.unit)}`).join(', '),
)
const okLabel = computed(() => {
  const o = orders.value?.find((x) => x.id === chosen.value)
  return mode.value === 'attach' && o ? t('ex.ms.okAttach', { number: o.number }) : t('ex.ms.okNew')
})
function next() {
  if (!pay.value.lines.length || pay.value.bad.length) return
  step.value = 2
}
function send() {
  if (sending.value || (mode.value === 'attach' && !chosen.value)) return
  sending.value = true
  errors.value = {}
  const n = pay.value.lines.length
  router.post(`/service/${props.order.id}/missing`, { order_id: mode.value === 'attach' ? chosen.value : null, lines: pay.value.lines }, {
    preserveScroll: true,
    onSuccess: () => {
      const f = (page.props.flash ?? {}) as { order?: { id: number; number: string } }
      open.value = false
      const text = t('ex.ms.done', { n, number: f.order?.number ?? '' })
      const id = f.order?.id
      if (id && can('orders.view')) toasts.withAction('success', text, { label: t('ex.sl.open'), run: () => router.visit(`/orders/${id}`) })
      else toasts.show('success', text)
    },
    onError: (e) => {
      errors.value = e as Record<string, string>
      if (Object.keys(e).some((k) => k.startsWith('lines.'))) step.value = 1
    },
    onFinish: () => (sending.value = false),
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('ex.ms.title')" :size="step === 1 && !phone ? 'lg' : 'md'" :dirty="dirty && !sending" :close-on-outside="false" :persistent="sending">
    <div class="d-flex flex-column gap-3">
      <TSteps :steps="steps" :label="t('ex.ms.title')" />
      <template v-if="step === 1">
        <div class="text-secondary">{{ t('ex.ms.lead') }}</div>
        <div class="list-group">
          <div v-for="l in lines" :key="l.id" class="list-group-item d-flex flex-wrap gap-3 align-items-center" :class="{ 'tb-ex-muted': !picks[l.id]?.on }">
            <div class="flex-fill min-w-0 tb-ex-place">
              <TCheckbox v-model="picks[l.id]!.on" :label="name(l.part)" class="mb-0" />
              <div class="tb-num text-wrap small tb-ex-under-check"><span class="text-secondary">{{ t('ex.colAsked') }} {{ qty(l.quantity, l.part.unit) }} · {{ t('ex.colGiven') }} {{ qty(l.issued, l.part.unit) }} · </span><span class="fw-bold text-orange">{{ t('ex.colMissing') }} {{ qty(l.missing, l.part.unit) }}</span></div>
            </div>
            <QtyStepper v-model="picks[l.id]!.quantity" class="mb-0 tb-ex-stepper" :unit="l.part.unit" hide-label :disabled="!picks[l.id]?.on" :label="`${t('ex.colToOrder')} · ${name(l.part)}`" :error="lineErr(l.id, l.part.unit)" />
          </div>
        </div>
      </template>
      <template v-else>
        <div class="text-secondary">{{ t('ex.ms.lead2', { list }) }}</div>
        <div class="tb-ex-two">
          <button v-press type="button" class="tb-ex-choice" :class="{ 'is-on': mode === 'attach' }" :aria-pressed="mode === 'attach'" :disabled="!orders?.length" @click="pickMode('attach')">
            <span class="fw-medium"><IconFilePlus :size="18" class="me-1" aria-hidden="true" />{{ t('ex.ms.attach') }}</span>
            <span class="text-secondary small">{{ t('ex.ms.attachHint') }}</span>
          </button>
          <button v-press type="button" class="tb-ex-choice" :class="{ 'is-on': mode === 'new' }" :aria-pressed="mode === 'new'" @click="pickMode('new')">
            <span class="fw-medium"><IconFilePencil :size="18" class="me-1" aria-hidden="true" />{{ t('ex.ms.newDraft') }}</span>
            <span class="text-secondary small">{{ t('ex.ms.newHint') }}</span>
          </button>
        </div>
        <div v-if="orders === null" class="text-secondary small">{{ t('ex.ms.loading') }}</div>
        <TErrorState v-else-if="ordersErr" @retry="loadOrders" />
        <div v-else-if="!orders.length" class="text-secondary small">{{ t('ex.ms.noOrders') }}</div>
        <div v-else-if="mode === 'attach'">
          <div class="form-label">{{ t('ex.ms.pickOrder') }}</div>
          <div class="list-group">
            <button
              v-for="o in orders"
              :key="o.id"
              v-press.tint
              type="button"
              class="list-group-item list-group-item-action d-flex flex-wrap gap-2 align-items-center"
              :class="{ active: chosen === o.id }"
              :aria-pressed="chosen === o.id"
              @click="pickOrder(o.id)"
            >
              <span class="font-monospace fw-bold">{{ o.number }}</span>
              <StatusBadge :status="o.status as OrderStatus" />
              <span class="tb-ex-grow text-start">{{ o.supplier?.name ?? t('ex.ms.noSupplier') }}</span>
              <TBadge class="tb-num">{{ t('ex.ms.linesN', { n: o.lines }) }}</TBadge>
              <IconCircleCheck v-if="chosen === o.id" :size="20" class="text-primary" aria-hidden="true" />
            </button>
          </div>
          <div class="form-hint mt-1">{{ t('ex.ms.onlyOpen') }}</div>
        </div>
        <div v-if="errors.order_id || errors.lines || errors.status" class="text-danger small" role="alert">{{ errors.order_id ?? errors.lines ?? errors.status }}</div>
      </template>
    </div>
    <template #footer="{ close }">
      <template v-if="step === 1">
        <span v-if="!phone" class="text-secondary tb-num me-auto">{{ t('ex.ms.chosen', { n: pickedN, all: lines.length }) }}</span>
        <TButton :class="{ 'flex-fill': phone }" @click="close">{{ t('cs.service.close') }}</TButton>
        <TButton variant="main" :class="{ 'flex-fill': phone }" :disabled="!pay.lines.length || pay.bad.length > 0" @click="next">{{ t('ex.ms.next') }}</TButton>
      </template>
      <template v-else>
        <TButton :class="{ 'flex-fill': phone }" :disabled="sending" @click="step = 1">{{ t('ex.ms.back') }}</TButton>
        <TButton variant="main" :class="{ 'flex-fill': phone }" :loading="sending" :disabled="mode === 'attach' && !chosen" @click="send">{{ okLabel }}</TButton>
      </template>
    </template>
  </TModal>
</template>
