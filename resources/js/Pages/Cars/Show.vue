<script setup lang="ts">
/**
 * Հաճախորդներ — C6, a car's page, its service book (B-CAR-11, the approved design D-AS-41, B-CAR-7): a page, not a window — the car
 * lives longer than its owners. The header: the make and model, the plate, the year and VIN; «Փոխել տիրոջը» (C5),
 * «Խմբագրել» (C4), the main «Նոր տեխսպասարկում» (S2 with the owner and this car); a phone folds the two into «⋯»
 * (B-HEADER-2). The service book: every work order by date with its mileage, works, status and total (a row opens it).
 * The side: the car's data and its owners — the owner now and the past ones with their periods (B-CAR-6), the note that
 * the history stays with the car. Desktop two columns, the side first and one column below (B-PAGE-6).
 */
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { IconArrowLeft, IconPencil, IconTool, IconUserCheck, IconUserMinus, IconUserShare } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TBadge, TButton, TIconButton, TMenu, TPlate, useMedia, PHONE, TABLET, afterPress, type MenuAction } from '@/ui'
import ClientPanel from '@/clients/ClientPanel.vue'
import CarModal from '@/clients/CarModal.vue'
import OwnerModal from '@/clients/OwnerModal.vue'
import WorkOrdersTable from '@/clients/WorkOrdersTable.vue'
import { fmtWhole, ownersOf, type OwnerChange } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import type { CarView, ClientRef, MakeOption, WoRow } from '@/clients/types'

const props = defineProps<{ car: CarView & { owner: ClientRef }; owners: OwnerChange[]; workOrders: WoRow[]; makes: MakeOption[]; clientOptions?: unknown }>()
const { t, can, carTitle } = useCs()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)
const car = computed(() => props.car)
const title = computed(() => carTitle(car.value) || car.value.plate || car.value.vin || '—')
const sub = computed(() => [car.value.year, car.value.vin ? `VIN ${car.value.vin}` : null].filter(Boolean).join(' · '))
const ownerList = computed(() => ownersOf(car.value.owner, props.owners))
const manage = computed(() => can('clients.manage'))

const editOpen = ref(false)
const ownerOpen = ref(false)
const ownerPicked = ref<ClientRef | null>(null)
const panelOpen = ref(false)
const panelName = ref('')
function openOwner() {
  ownerPicked.value = null
  ownerOpen.value = true
}
/** C5's «+ Նոր հաճախորդ»: its window closes, C2 opens (B-MODAL-10); the new client comes back picked. */
function ownerNewClient(name: string) {
  ownerOpen.value = false
  panelName.value = name
  panelOpen.value = true
}
function onNewClient(s: { id: number; name: string; kind: 'person' | 'company'; phone: string | null }) {
  ownerPicked.value = { id: s.id, name: s.name, kind: s.kind, phone: s.phone, is_archived: false }
  ownerOpen.value = true
}
const newWo = () => afterPress(() => router.visit(`/service/new?client=${car.value.owner.id}&car=${car.value.id}`))
const back = () => afterPress(() => router.visit(`/clients/${car.value.owner.id}`))
const menu = computed<MenuAction[]>(() =>
  manage.value ? [{ key: 'owner', label: t('cs.clients.changeOwner'), icon: IconUserShare }, { key: 'edit', label: t('cs.clients.edit'), icon: IconPencil }] : [],
)
function onMenu(k: string) {
  if (k === 'owner') openOwner()
  if (k === 'edit') editOpen.value = true
}
const canNewWo = computed(() => can('service.manage') && !car.value.owner.is_archived)
const period = (o: (typeof ownerList.value)[number]) =>
  o.now ? (o.since ? t('cs.clients.ownerSince', { date: o.since }) : '') : [o.since ?? '', o.until ?? ''].join(' – ').trim()
</script>

<template>
  <Head :title="title" />
  <PageHeader :title="title" :sub="sub" :crumbs="[{ label: t('cs.clients.title'), to: '/clients' }, { label: car.owner.name, to: `/clients/${car.owner.id}` }, { label: title }]">
    <template #badge><TPlate :plate="car.plate" size="md" /></template>
    <template #actions>
      <TIconButton v-if="!desktop" :icon="IconArrowLeft" :label="t('cs.clients.back')" @click="back" />
      <template v-if="!phone && manage">
        <TButton :icon="IconUserShare" @click="openOwner">{{ t('cs.clients.changeOwner') }}</TButton>
        <TButton :icon="IconPencil" @click="editOpen = true">{{ t('cs.clients.edit') }}</TButton>
      </template>
      <TMenu v-if="phone && menu.length" :actions="menu" :label="t('cs.clients.more')" @select="onMenu" />
      <TButton v-if="canNewWo" variant="main" :icon="IconTool" :class="{ 'flex-fill': phone }" @click="newWo">{{ t('cs.clients.newWo') }}</TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div class="tb-split">
        <div class="tb-split-main">
          <WorkOrdersTable :rows="workOrders" :title="t('cs.clients.serviceBook')" :sub="t('cs.clients.visits', { n: workOrders.length })" />
        </div>
        <div class="tb-split-side">
          <div class="card">
            <div class="card-body">
              <div class="datagrid tb-datagrid">
                <div class="datagrid-item"><div class="datagrid-title">{{ t('cs.clients.make') }} · {{ t('cs.clients.model') }}</div><div class="datagrid-content">{{ carTitle(car) || '—' }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('cs.clients.year') }}</div><div class="datagrid-content tb-num">{{ car.year ?? '—' }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('cs.clients.plate') }}</div><div class="datagrid-content"><TPlate v-if="car.plate" :plate="car.plate" /><span v-else class="text-secondary">—</span></div></div>
                <div class="datagrid-item"><div class="datagrid-title">{{ t('cs.clients.mileage') }}</div><div class="datagrid-content tb-num">{{ car.mileage !== null ? `${fmtWhole(car.mileage)} ${t('cs.clients.km')}` : '—' }}</div></div>
              </div>
              <div class="datagrid-title mt-3">VIN</div>
              <div class="font-monospace text-break">{{ car.vin ?? '—' }}</div>
              <template v-if="car.note">
                <div class="datagrid-title mt-3">{{ t('cs.clients.note') }}</div>
                <div class="text-break">{{ car.note }}</div>
              </template>
            </div>
          </div>
          <div class="card">
            <div class="card-header"><h3 class="card-title">{{ t('cs.clients.owners') }}</h3></div>
            <div class="list-group list-group-flush">
              <div v-for="(o, i) in ownerList" :key="`${o.id}-${i}`" class="list-group-item d-flex gap-2 align-items-center">
                <component :is="o.now ? IconUserCheck : IconUserMinus" :size="20" class="text-secondary flex-shrink-0" aria-hidden="true" />
                <div class="flex-fill min-w-0">
                  <Link :href="`/clients/${o.id}`" class="fw-medium">{{ o.name }}</Link>
                  <div v-if="period(o)" class="text-secondary small tb-num">{{ period(o) }}</div>
                </div>
                <TBadge v-if="o.now" tone="green">{{ t('cs.clients.nowOwner') }}</TBadge>
              </div>
            </div>
            <div class="card-footer text-secondary small">{{ t('cs.clients.historyStays') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <CarModal v-model:open="editOpen" :makes="makes" :car="car" :owner="car.owner.name" />
  <OwnerModal v-model:open="ownerOpen" :car="car" :owner="car.owner" :picked="ownerPicked" @new-client="ownerNewClient" />
  <ClientPanel v-model:open="panelOpen" :makes="makes" :name="panelName" @saved="onNewClient" />
</template>
