<script setup lang="ts">
/**
 * Հաճախորդներ — C3, a client's page (B-CLIENT-13, the approved design D-AS-41, B-CLIENT-10): the header — the name, a company's badge,
 * an archived one's; «Արխիվացնել» (disabled while a work order is open, its reason under it — B-CLIENT-8) or «Վերականգնել»,
 * «Խմբագրել» (C2's panel), the main «Նոր տեխսպասարկում» (S2 with the client and its first car picked); a phone keeps the
 * main one and folds the others into «⋯» (B-HEADER-2). The side card: the phones as `tel:` links, the e-mail, the ՀՎՀՀ,
 * the open work orders, the note. Three tabs — Մեքենաներ · Տեխսպասարկում · Գնումներ, each with its count, the word and the
 * count never touching (G-UX-30) — in the URL (`?tab=`, B-TABS-3); a phone picks them in a select. Cars: each opens its
 * page, «Փոխել տիրոջը» its one row action (C5, B-ROWACT-1); «Ավելացնել մեքենա» (C4). Desktop two columns, the side first
 * and one column below (B-PAGE-6).
 */
import { computed, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { IconArchive, IconArrowBackUp, IconArrowLeft, IconArrowsExchange, IconBuilding, IconPhone, IconPencil, IconPlus, IconReceipt, IconTool, IconUser } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TBadge, TButton, TDataTable, TEmptyState, TIconButton, TMenu, TModal, TPlate, TSegmented, TSelect, TTooltip, useMedia, useToasts, PHONE, TABLET, afterPress, type Column, type MenuAction } from '@/ui'
import ClientPanel from '@/clients/ClientPanel.vue'
import CarModal from '@/clients/CarModal.vue'
import OwnerModal from '@/clients/OwnerModal.vue'
import WorkOrdersTable from '@/clients/WorkOrdersTable.vue'
import { WO_OPEN, dayOf, fmtWhole, purchaseItems } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import { saleHref } from '@/exit/logic'
import type { CarView, ClientRef, ClientView, MakeOption, Purchases, WoRow } from '@/clients/types'

const props = defineProps<{ client: ClientView; cars: (CarView & { last_visit: string | null })[]; workOrders: WoRow[]; purchases: Purchases; makes: MakeOption[] }>()
const { t, can, dram, carTitle } = useCs()
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)
const tablet = useMedia(TABLET)
const desktop = computed(() => !phone.value && !tablet.value)
const c = computed(() => props.client)
const manage = computed(() => can('clients.manage'))

/* ── the tabs, in the URL (B-TABS-3) ── */
type Tab = 'cars' | 'wos' | 'buys'
const buys = computed(() => purchaseItems(props.purchases))
const tab = computed<Tab>(() => {
  const v = new URL(page.url, 'http://x').searchParams.get('tab')
  return v === 'wos' || v === 'buys' ? v : 'cars'
})
const tabs = computed(() => [
  { value: 'cars', label: t('cs.clients.tabCars'), count: props.cars.length },
  { value: 'wos', label: t('cs.clients.tabWos'), count: props.workOrders.length },
  { value: 'buys', label: t('cs.clients.tabBuys'), count: buys.value.length },
])
const tabOptions = computed(() => tabs.value.map((x) => ({ value: x.value, label: `${x.label} · ${x.count}` })))
function setTab(v: string) {
  if (v === tab.value) return
  router.get(`/clients/${c.value.id}`, v === 'cars' ? {} : { tab: v }, { preserveState: true, preserveScroll: true, only: ['client'] })
}
const tabModel = computed({ get: () => tab.value as string, set: setTab })

/* ── the side card ── */
const openOrders = computed(() => props.workOrders.filter((w) => WO_OPEN.includes(w.status)))
const openList = computed(() => openOrders.value.map((w) => w.number).join(', '))

/* ── the cars ── */
const carRows = computed(() =>
  props.cars.map((car) => ({ ...car, key: car.id, title: carTitle(car), km: car.mileage !== null ? `${fmtWhole(car.mileage)} ${t('cs.clients.km')}` : '—', last: car.last_visit ? dayOf(car.last_visit) : '—' })),
)
type CarRow = (typeof carRows.value)[number]
const carColumns = computed<Column<CarRow>[]>(() => [
  { key: 'car', label: t('cs.clients.colCar') },
  ...(desktop.value ? [{ key: 'vin', label: 'VIN' }] : []),
  { key: 'km', label: t('cs.clients.colKm'), align: 'end' as const, numeric: true },
  { key: 'last', label: t('cs.clients.colLastVisit') },
  ...(manage.value ? [{ key: 'act', label: t('ui.actions') }] : []),
])
const openCar = (r: CarRow) => router.visit(`/cars/${r.id}`)

/* ── the windows ── */
const panelOpen = ref(false)
const panelName = ref('')
const editOpen = ref(false)
const carOpen = ref(false)
const ownerOpen = ref(false)
const ownerCar = ref<CarView | null>(null)
const ownerPicked = ref<ClientRef | null>(null)
function changeOwner(car: CarView) {
  ownerCar.value = car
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
const owner = computed<ClientRef>(() => ({ id: c.value.id, kind: c.value.kind, name: c.value.name, phone: c.value.phones[0]?.display ?? null, is_archived: c.value.is_archived }))

/* ── archive / restore (B-CLIENT-8) ── */
const archiveOpen = ref(false)
const archForm = useForm({ is_archived: true })
const archErr = computed(() => (archForm.errors as Record<string, string>).is_archived)
function setArchived(on: boolean) {
  archForm.is_archived = on
  archForm.put(`/clients/${c.value.id}/archived`, {
    preserveScroll: true,
    onSuccess: () => {
      archiveOpen.value = false
      toasts.show('success', on ? t('cs.clients.archived', { name: c.value.name }) : t('cs.clients.restored', { name: c.value.name }))
      if (on) router.visit('/clients')
    },
  })
}
const newWo = () => afterPress(() => router.visit(`/service/new?client=${c.value.id}${props.cars[0] ? `&car=${props.cars[0].id}` : ''}`))
const back = () => afterPress(() => router.visit('/clients'))
const menu = computed<MenuAction[]>(() => [
  ...(manage.value && !c.value.is_archived ? [{ key: 'archive', label: t('cs.clients.archiveBtn'), icon: IconArchive, disabled: c.value.open_count > 0 }] : []),
  ...(manage.value && c.value.is_archived ? [{ key: 'restore', label: t('cs.clients.restore'), icon: IconArrowBackUp }] : []),
  ...(manage.value ? [{ key: 'edit', label: t('cs.clients.edit'), icon: IconPencil }] : []),
])
function onMenu(k: string) {
  if (k === 'archive') archiveOpen.value = true
  if (k === 'restore') setArchived(false)
  if (k === 'edit') editOpen.value = true
}
const canNewWo = computed(() => can('service.manage') && !c.value.is_archived)
</script>

<template>
  <Head :title="c.name" />
  <PageHeader :title="c.name" :crumbs="[{ label: t('cs.clients.title'), to: '/clients' }, { label: c.name }]">
    <template #badge>
      <TBadge v-if="c.kind === 'company'" tone="azure">{{ t('cs.clients.company') }}</TBadge>
      <TBadge v-if="c.is_archived">{{ t('cs.clients.archivedOne') }}</TBadge>
    </template>
    <template #actions>
      <TIconButton v-if="!desktop" :icon="IconArrowLeft" :label="t('cs.clients.back')" @click="back" />
      <template v-if="!phone && manage">
        <TButton v-if="c.is_archived" :icon="IconArrowBackUp" :loading="archForm.processing" @click="setArchived(false)">{{ t('cs.clients.restore') }}</TButton>
        <TTooltip v-else-if="c.open_count > 0" :text="t('cs.clients.archiveOff', { list: openList })" focusable>
          <TButton :icon="IconArchive" disabled>{{ t('cs.clients.archiveBtn') }}</TButton>
        </TTooltip>
        <TButton v-else :icon="IconArchive" @click="archiveOpen = true">{{ t('cs.clients.archiveBtn') }}</TButton>
        <TButton :icon="IconPencil" @click="editOpen = true">{{ t('cs.clients.edit') }}</TButton>
      </template>
      <TMenu v-if="phone && menu.length" :actions="menu" :label="t('cs.clients.more')" @select="onMenu" />
      <TButton v-if="canNewWo" variant="main" :icon="IconTool" :class="{ 'flex-fill': phone }" @click="newWo">{{ t('cs.clients.newWo') }}</TButton>
    </template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div v-if="phone && c.open_count > 0 && manage && !c.is_archived" class="text-secondary small mb-3">{{ t('cs.clients.archiveOff', { list: openList }) }}</div>
      <div class="tb-split">
        <div class="tb-split-main">
          <TSelect v-if="phone" v-model="tabModel" :options="tabOptions" :aria-label="t('cs.clients.section')" class="mb-0 fw-medium" />
          <TSegmented v-else v-model="tabModel" :options="tabs" :label="t('cs.clients.section')" class="align-self-start" />

          <!-- Մեքենաներ -->
          <TDataTable
            v-if="tab === 'cars'"
            :columns="carColumns"
            :rows="carRows"
            row-key="key"
            :label="t('cs.clients.tabCars')"
            :searchable="false"
            server-paged
            clickable
            :stacked="phone"
            :empty-title="t('cs.clients.noCar')"
            :empty-text="t('cs.clients.noCarsHint')"
            @row-click="openCar"
          >
            <template #header>
              <h3 class="card-title flex-fill">{{ t('cs.clients.tabCars') }}</h3>
              <TButton v-if="manage && !c.is_archived && cars.length" :icon="IconPlus" @click="carOpen = true">{{ t('cs.clients.addCar') }}</TButton>
            </template>
            <template #empty-action>
              <TButton v-if="manage && !c.is_archived" :icon="IconPlus" @click="carOpen = true">{{ t('cs.clients.addCar') }}</TButton>
            </template>
            <template #cell-car="{ row }">
              <Link :href="`/cars/${row.id}`" class="fw-medium" @click.stop>{{ row.title }}</Link><span v-if="row.year" class="text-secondary tb-num"> · {{ row.year }}</span>
              <div class="mt-1"><TPlate :plate="row.plate" /></div>
              <div v-if="!desktop && row.vin" class="font-monospace text-secondary small mt-1">{{ row.vin }}</div>
            </template>
            <template #cell-vin="{ row }"><span class="font-monospace small">{{ row.vin ?? '—' }}</span></template>
            <template #cell-km="{ row }"><span class="text-nowrap">{{ row.km }}</span></template>
            <template #cell-last="{ row }"><span class="tb-num text-secondary text-nowrap">{{ row.last }}</span></template>
            <template #cell-act="{ row }">
              <div class="text-end"><TButton size="sm" :icon="IconArrowsExchange" class="text-nowrap" @click.stop="changeOwner(row)">{{ t('cs.clients.changeOwner') }}</TButton></div>
            </template>
            <template #item="{ row }">
              <div class="d-flex gap-2 align-items-center">
                <span class="fw-medium flex-fill">{{ row.title }}<span v-if="row.year" class="text-secondary tb-num fw-normal"> · {{ row.year }}</span></span>
                <TPlate :plate="row.plate" />
              </div>
              <div v-if="row.vin" class="font-monospace text-secondary small">{{ row.vin }}</div>
              <div class="d-flex gap-2 align-items-center mt-2">
                <span class="tb-num text-secondary small flex-fill">{{ row.km }} · {{ row.last }}</span>
                <TButton v-if="manage" :icon="IconArrowsExchange" @click.stop="changeOwner(row)">{{ t('cs.clients.changeOwner') }}</TButton>
              </div>
            </template>
          </TDataTable>

          <!-- Տեխսպասարկում -->
          <WorkOrdersTable v-else-if="tab === 'wos'" :rows="workOrders" :title="t('cs.clients.tabWos')" show-car />

          <!-- Գնումներ (B-CLIENT-10) -->
          <div v-else class="card">
            <div class="card-header"><h3 class="card-title">{{ t('cs.clients.tabBuys') }}</h3></div>
            <TEmptyState v-if="!buys.length" :icon="IconReceipt" :title="t('cs.clients.noBuys')" :text="t('cs.clients.noBuysText')" />
            <div v-else class="list-group list-group-flush">
              <div v-for="b in buys" :key="b.key" class="list-group-item d-flex flex-wrap gap-3 align-items-center">
                <Link v-if="can('warehouse.exit')" :href="saleHref(b.saleId)" class="font-monospace fw-bold tb-buy-no">{{ b.number }}</Link>
                <span v-else class="font-monospace fw-bold tb-buy-no">{{ b.number }}</span>
                <TBadge :tone="b.kind === 'sale' ? 'green' : 'orange'">{{ b.kind === 'sale' ? t('cs.clients.sale') : t('cs.clients.return') }}</TBadge>
                <div class="flex-fill min-w-0 text-secondary small tb-num">
                  {{ dayOf(b.at) }} · {{ b.kind === 'return' ? t('cs.clients.returnOf', { sale: b.sale ?? '' }) : b.source ?? t('cs.clients.directSale') }}
                </div>
                <div class="tb-num fw-bold text-nowrap">{{ b.kind === 'return' ? '−' : '' }}{{ dram(b.total) }}</div>
              </div>
            </div>
          </div>
        </div>

        <div class="tb-split-side">
          <div class="card">
            <div class="card-body d-flex flex-column gap-3">
              <div class="d-flex gap-3 align-items-center">
                <span class="avatar avatar-lg"><component :is="c.kind === 'company' ? IconBuilding : IconUser" :size="28" aria-hidden="true" /></span>
                <div class="min-w-0">
                  <div class="text-secondary small">{{ c.kind === 'company' ? t('cs.clients.company') : t('cs.clients.person') }}</div>
                  <div v-if="c.since" class="fw-medium">{{ t('cs.clients.since', { date: c.since }) }}</div>
                </div>
              </div>
              <div class="datagrid tb-datagrid">
                <div class="datagrid-item">
                  <div class="datagrid-title">{{ t('cs.clients.phones') }}</div>
                  <div class="datagrid-content d-flex flex-column gap-1">
                    <a v-for="p in c.phones" :key="p.id" :href="`tel:${p.phone}`" class="tb-num d-inline-flex gap-1 align-items-center"><IconPhone :size="16" aria-hidden="true" />{{ p.display }}</a>
                  </div>
                </div>
                <div class="datagrid-item">
                  <div class="datagrid-title">{{ t('cs.clients.email') }}</div>
                  <div class="datagrid-content"><a v-if="c.email" :href="`mailto:${c.email}`" class="text-break">{{ c.email }}</a><span v-else class="text-secondary">—</span></div>
                </div>
                <div v-if="c.tax_number" class="datagrid-item">
                  <div class="datagrid-title">{{ t('cs.clients.tin') }}</div>
                  <div class="datagrid-content font-monospace">{{ c.tax_number }}</div>
                </div>
                <div class="datagrid-item">
                  <div class="datagrid-title">{{ t('cs.clients.openWos') }}</div>
                  <div class="datagrid-content d-flex flex-wrap gap-2">
                    <template v-for="w in openOrders" :key="w.id">
                      <Link v-if="can('service.view')" :href="`/service/${w.id}`" class="font-monospace fw-medium">{{ w.number }}</Link>
                      <span v-else class="font-monospace fw-medium">{{ w.number }}</span>
                    </template>
                    <span v-if="!openOrders.length" class="text-secondary">—</span>
                  </div>
                </div>
              </div>
              <div v-if="c.note">
                <div class="datagrid-title mb-1">{{ t('cs.clients.note') }}</div>
                <div class="text-break">{{ c.note }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <ClientPanel v-model:open="editOpen" :makes="makes" :client="client" />
  <ClientPanel v-model:open="panelOpen" :makes="makes" :name="panelName" @saved="onNewClient" />
  <CarModal v-model:open="carOpen" :makes="makes" :client-id="c.id" :owner="c.name" />
  <OwnerModal v-if="ownerCar" v-model:open="ownerOpen" :car="ownerCar" :owner="owner" :picked="ownerPicked" @new-client="ownerNewClient" />
  <TModal v-model:open="archiveOpen" :title="t('cs.clients.archiveTitle', { name: c.name })" size="sm" :close-on-outside="false" :persistent="archForm.processing">
    <div class="d-flex gap-3">
      <IconArchive :size="28" class="text-secondary flex-shrink-0" aria-hidden="true" />
      <div>{{ t('cs.clients.archiveText', { name: c.name }) }}</div>
    </div>
    <div v-if="archErr" class="text-danger small mt-2" role="alert">{{ archErr }}</div>
    <template #footer="{ close }">
      <TButton autofocus :disabled="archForm.processing" @click="close">{{ t('cs.clients.cancel') }}</TButton>
      <TButton variant="main" :loading="archForm.processing" @click="setArchived(true)">{{ t('cs.clients.archiveBtn') }}</TButton>
    </template>
  </TModal>
</template>
