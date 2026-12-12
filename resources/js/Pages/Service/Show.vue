<script setup lang="ts">
/**
 * Տեխսպասարկում — S8, a work order's page (B-WORK-19, the approved design D-AS-41): the header — its number, its status, the plate, the
 * client and the car under it; the actions its status allows: «Չեղարկել» (outlined in danger, S7) while open, «Տպել»
 * disabled «Շուտով» (D-AS-36 Q3), and one main step — «Սկսել աշխատանքը» → «Պատրաստ է» (B-WORK-9) → «Հանձնել» (S5's window,
 * AS-023); a phone keeps the main one and folds the others into «⋯» (B-HEADER-2). The sale links to its window on «Ելք».
 * A cancelled order's reason, or a handed-over one's sale, above all. The data across the width (the client with a `tel:`
 * link, the car, VIN, the mileage, who accepted it and when, the sale); the steps with who and when (TSteps, vertical on
 * a phone); the works (S3), the parts (S4), the totals with what is left out of the bill (B-WORK-11). Read-only once
 * closed (B-WORK-12): no field, no step.
 */
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { IconArrowLeft, IconBan, IconCheck, IconCircleCheck, IconInfoCircle, IconKey, IconPlayerPlay, IconPrinter } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TBadge, TButton, TIconButton, TMenu, TPlate, TSteps, useMedia, useToasts, PHONE, TABLET, afterPress, type MenuAction, type StepItem } from '@/ui'
import StatusBadge from '@/service/StatusBadge.vue'
import WorksCard from '@/service/WorksCard.vue'
import PartsCard from '@/service/PartsCard.vue'
import CancelModal from '@/service/CancelModal.vue'
import LibraryModal from '@/service/LibraryModal.vue'
import HandOverModal from '@/service/HandOverModal.vue'
import MissingModal from '@/service/MissingModal.vue'
import { saleHref } from '@/exit/logic'
import { WO_OPEN, fmtWhole, leftOut, nextStep, woSteps } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import type { LibGroup, WorkOrderView } from '@/clients/types'

const props = defineProps<{ workOrder: WorkOrderView; library: LibGroup[] }>()
const { t, can, statusText, carTitle, dram, name, qty } = useCs()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)
const o = computed(() => props.workOrder)
const manage = computed(() => can('service.manage'))
const editable = computed(() => o.value.is_open && manage.value)
const model = computed(() => carTitle(o.value.car))

const steps = computed<StepItem[]>(() => woSteps(o.value.history, o.value.status).map((s) => ({ key: s.key, label: statusText(s.key), who: s.who, when: s.when, current: s.current })))
const cancelLine = computed(() => [...o.value.history].reverse().find((h) => h.to === 'cancelled') ?? null)
const anyGiven = computed(() => o.value.parts.some((p) => p.status === 'answered' && Number(p.issued) > 0))
const left = computed(() =>
  leftOut(o.value.parts, o.value.status).map((x) =>
    x.kind === 'waiting' ? t('cs.service.leftWaiting', { name: name(x.part.part) }) : t('cs.service.leftPart', { name: name(x.part.part), q: qty(x.part.issued, x.part.part.unit) }),
  ),
)
const tel = computed(() => o.value.client.phones[0] ?? null)

/* ── the steps (B-WORK-9) ── */
const next = computed(() => (manage.value ? nextStep(o.value.status) : null))
const stepping = ref(false)
const stepErr = ref('')
function step() {
  const to = next.value
  if (to === 'handed_over') {
    handOpen.value = true
    return
  }
  if (!to || stepping.value) return
  stepErr.value = ''
  stepping.value = true
  router.put(`/service/${o.value.id}/status`, { status: to }, {
    async: true,
    preserveScroll: true,
    onSuccess: () => toasts.show('success', to === 'in_work' ? t('cs.service.started', { number: o.value.number }) : t('cs.service.readyDone', { number: o.value.number })),
    onError: (e) => (stepErr.value = e.status ?? Object.values(e)[0] ?? t('cs.service.failed')),
    onFinish: () => (stepping.value = false),
  })
}
const nextLabel = computed(() => (next.value === 'in_work' ? t('cs.service.start') : next.value === 'ready' ? t('cs.service.ready') : t('cs.service.handOver')))
const nextIcon = computed(() => (next.value === 'in_work' ? IconPlayerPlay : next.value === 'ready' ? IconCheck : IconKey))

const cancelOpen = ref(false)
const handOpen = ref(false)
const missOpen = ref(false)
const saleLink = computed(() => (o.value.sale && can('warehouse.exit') ? saleHref(o.value.sale.id) : null))
const libOpen = ref(false)
const canCancel = computed(() => manage.value && WO_OPEN.includes(o.value.status))
const menu = computed<MenuAction[]>(() => [
  ...(canCancel.value ? [{ key: 'cancel', label: t('cs.service.cancel'), icon: IconBan, danger: true }] : []),
  { key: 'print', label: `${t('cs.service.print')} · ${t('cs.service.soon')}`, icon: IconPrinter, disabled: true },
])
const onMenu = (k: string) => k === 'cancel' && (cancelOpen.value = true)
const back = () => afterPress(() => router.visit('/service'))
</script>

<template>
  <Head :title="o.number" />
  <PageHeader :title="o.number" mono :sub="`${o.client.name} · ${model}`" :crumbs="[{ label: t('cs.service.title'), to: '/service' }, { label: o.number }]">
    <template #badge>
      <StatusBadge :status="o.status" />
      <TPlate :plate="o.car.plate" size="md" />
    </template>
    <template #actions>
      <TIconButton v-if="!desktop" :icon="IconArrowLeft" :label="t('cs.service.back')" @click="back" />
      <template v-if="!phone">
        <TButton v-if="canCancel" variant="danger" :icon="IconBan" @click="cancelOpen = true">{{ t('cs.service.cancel') }}</TButton>
        <TButton :icon="IconPrinter" disabled>{{ t('cs.service.print') }}<TBadge class="ms-2">{{ t('cs.service.soon') }}</TBadge></TButton>
      </template>
      <TMenu v-else :actions="menu" :label="t('cs.service.more')" @select="onMenu" />
      <!-- «Հանձնել» opens S5's window (AS-023, B-WORK-23) -->
      <TButton v-if="next" variant="main" :icon="nextIcon" :class="{ 'flex-fill': phone }" :loading="stepping" @click="step">{{ nextLabel }}</TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div class="d-flex flex-column gap-3">
        <div v-if="o.status === 'cancelled'" class="alert alert-danger m-0" role="status">
          <div class="d-flex gap-2">
            <IconBan :size="20" class="flex-shrink-0" aria-hidden="true" />
            <div>
              <div class="fw-bold">{{ t('cs.service.cancelledTitle') }}<span v-if="cancelLine" class="fw-normal"> · {{ cancelLine.who }} · <span class="tb-num">{{ cancelLine.at }}</span></span></div>
              <div>{{ t('cs.service.reason', { reason: o.cancel_reason ?? '' }) }}</div>
              <div class="text-secondary small mt-1">{{ anyGiven ? t('cs.service.cancelBack') : t('cs.service.cancelNone') }}</div>
            </div>
          </div>
        </div>
        <div v-if="o.status === 'handed_over'" class="alert alert-success m-0" role="status">
          <div class="d-flex gap-2 align-items-start">
            <IconCircleCheck :size="20" class="flex-shrink-0" aria-hidden="true" />
            <div class="flex-fill">
              <div class="fw-bold">{{ t('cs.service.doneTitle', { at: o.handed_over_at ?? '' }) }}</div>
              <div>{{ o.sale ? t('cs.service.doneText', { sale: o.sale.number, total: dram(o.sale.total) }) : t('cs.service.doneNoSale') }}</div>
              <Link v-if="saleLink" :href="saleLink" class="fw-medium">{{ t('ex.ho.openSale') }}</Link>
            </div>
          </div>
        </div>
        <div v-if="stepErr" class="alert alert-danger m-0" role="alert">{{ stepErr }}</div>

        <div class="card">
          <div class="card-body">
            <div class="datagrid tb-datagrid tb-datagrid-wide">
              <div class="datagrid-item">
                <div class="datagrid-title">{{ t('cs.service.client') }}</div>
                <div class="datagrid-content">
                  <Link v-if="can('clients.view')" :href="`/clients/${o.client.id}`" class="fw-medium">{{ o.client.name }}</Link>
                  <span v-else class="fw-medium">{{ o.client.name }}</span>
                  <div v-if="tel"><a :href="`tel:${tel.phone}`" class="tb-num small">{{ tel.display }}</a></div>
                </div>
              </div>
              <div class="datagrid-item">
                <div class="datagrid-title">{{ t('cs.service.car') }}</div>
                <div class="datagrid-content">
                  <Link v-if="can('clients.view')" :href="`/cars/${o.car.id}`" class="fw-medium">{{ model || '—' }}</Link>
                  <span v-else class="fw-medium">{{ model || '—' }}</span>
                  <div v-if="o.car.plate" class="mt-1"><TPlate :plate="o.car.plate" /></div>
                </div>
              </div>
              <div class="datagrid-item"><div class="datagrid-title">VIN</div><div class="datagrid-content font-monospace small text-break">{{ o.car.vin ?? '—' }}</div></div>
              <div class="datagrid-item"><div class="datagrid-title">{{ t('cs.service.kmAtArrival') }}</div><div class="datagrid-content tb-num">{{ fmtWhole(o.mileage) }} {{ t('cs.clients.km') }}</div></div>
              <div class="datagrid-item">
                <div class="datagrid-title">{{ t('cs.service.acceptedBy') }}</div>
                <div class="datagrid-content">{{ o.created_by ?? '—' }}<div class="tb-num text-secondary small">{{ o.at }}</div></div>
              </div>
              <div v-if="o.sale" class="datagrid-item"><div class="datagrid-title">{{ t('cs.service.sale') }}</div><div class="datagrid-content font-monospace fw-bold"><Link v-if="saleLink" :href="saleLink">{{ o.sale.number }}</Link><template v-else>{{ o.sale.number }}</template></div></div>
            </div>
            <div class="mt-3">
              <div class="datagrid-title mb-1">{{ t('cs.service.complaint') }}</div>
              <div class="text-break">{{ o.complaint || '—' }}</div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">{{ t('cs.service.progress') }}</h3></div>
          <div class="card-body"><TSteps :steps="steps" :label="t('cs.service.progress')" :vertical="phone" /></div>
        </div>

        <WorksCard :order="o" :library="library" :editable="editable" :can-lib="can('services.manage')" @open-lib="libOpen = true" />
        <PartsCard :order="o" :editable="editable" @order-missing="missOpen = true" />

        <div class="card">
          <div class="card-body d-flex flex-wrap gap-3 align-items-start">
            <div class="flex-fill min-w-0 d-flex flex-column gap-1 tb-left-out">
              <div v-for="(l, i) in left" :key="i" class="text-secondary small d-flex gap-2 align-items-start">
                <IconInfoCircle :size="16" class="flex-shrink-0 mt-1" aria-hidden="true" /><span>{{ l }}</span>
              </div>
            </div>
            <div class="tb-num tb-totals">
              <span class="text-secondary">{{ t('cs.service.works') }}</span><span class="text-end text-nowrap">{{ dram(o.totals.works) }}</span>
              <span class="text-secondary">{{ t('cs.service.parts') }}</span><span class="text-end text-nowrap">{{ dram(o.totals.parts) }}</span>
              <span class="fw-bold fs-3 tb-totals-sum">{{ t('cs.service.total') }}</span><span class="fw-bold fs-3 text-end text-nowrap tb-totals-sum">{{ dram(o.totals.total) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <CancelModal v-if="canCancel" v-model:open="cancelOpen" :order="o" />
  <HandOverModal v-if="manage && o.status === 'ready'" v-model:open="handOpen" :order="o" />
  <MissingModal v-if="can('orders.manage') && o.is_open" v-model:open="missOpen" :order="o" />
  <LibraryModal v-if="can('services.manage')" v-model:open="libOpen" :library="library" />
</template>
