<script setup lang="ts">
/**
 * Տեխսպասարկում — S2, a new work order (B-WORK-18, the approved design D-AS-41): a page with its sticky foot (B-FORM-1, -9). The
 * client found by name, phone, plate or VIN in a list under the field (`clientOptions` on a partial reload — B-WORK-15),
 * «+ Նոր հաճախորդ «…»» opens C2 in place with the typed name and its first car (B-CLIENT-7): the saved client comes back
 * picked (`?client=`, `?car=` — also from the client's or the car's page). Then the client's cars as tiles (one chosen;
 * a single car is chosen by itself), «+ Նոր մեքենա» opens C4 in place. The mileage at arrival with the last one under it
 * (B-WORK-3 — the server refuses a lower one naming it), the complaint. «Ընդունել մեքենան» makes `T-…` and opens its page
 * (B-WORK-1, -2); each refusal on its field (G-UX-05, B-FORM-5). Leaving with changes asks the guard (B-GUARD-3).
 */
import { computed, ref, watch } from 'vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { IconBuilding, IconCarGarage, IconPlus, IconSearch, IconUser, IconUserPlus } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TButton, TInput, TPlate, TTextarea, useMedia, useToasts, useUnsavedGuard, vDigits, vPress, PHONE, afterPress } from '@/ui'
import { splitHit } from '@/warehouse/logic'
import ClientPanel from '@/clients/ClientPanel.vue'
import CarModal from '@/clients/CarModal.vue'
import { useClientOptions } from '@/clients/useClientOptions'
import { fmtWhole, wholeOf } from '@/clients/logic'
import { useCs } from '@/clients/useCs'
import type { ClientOption, MakeOption } from '@/clients/types'

const props = defineProps<{ client: ClientOption | null; carId: number | null; makes: MakeOption[]; clientOptions?: ClientOption[] }>()
const { t, carTitle, can } = useCs()
/** Making a client or a car in place is `clients.manage`'s (B-WORK-18); without it a line says why. */
const canClients = computed(() => can('clients.manage'))
/** «Չեղարկել» and the crumb lead to the list only for one who may see it. */
const canList = computed(() => can('service.view'))
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)
const picker = useClientOptions()

const picked = ref<ClientOption | null>(props.client)
const form = useForm({ client_id: props.client?.id ?? 0, car_id: props.carId ?? (props.client?.cars.length === 1 ? props.client.cars[0]!.id : 0), mileage: '', complaint: '' })
// a client or a car made in place, or chosen on another page, arrives as the page's props (B-CLIENT-7)
watch(
  () => [props.client, props.carId] as const,
  ([c, carId]) => {
    if (!c) return
    picked.value = c
    form.client_id = c.id
    form.car_id = carId ?? (c.cars.length === 1 ? c.cars[0]!.id : 0)
    form.clearErrors('client_id', 'car_id')
  },
)
function pick(c: ClientOption) {
  picked.value = c
  form.client_id = c.id
  form.car_id = c.cars.length === 1 ? c.cars[0]!.id : 0
  form.clearErrors('client_id')
  picker.clear()
}
function unpick() {
  picked.value = null
  form.client_id = 0
  form.car_id = 0
}
const car = computed(() => picked.value?.cars.find((c) => c.id === form.car_id) ?? null)
const q = computed(() => picker.q.value.trim())

/* ── in place: C2, C4 ── */
const panelOpen = ref(false)
const carOpen = ref(false)
const reloadWith = (client: number, carId: number | null) =>
  router.get('/service/new', { client, ...(carId ? { car: carId } : {}) }, { preserveState: true, preserveScroll: true, replace: true, only: ['client', 'carId'] })
const onClient = (s: { id: number; carId: number | null }) => reloadWith(s.id, s.carId)
const onCar = (s: { id: number }) => picked.value && reloadWith(picked.value.id, s.id)

/* ── the checks on their fields (B-FORM-4, -5) ── */
const tried = ref(false)
const errs = computed(() => form.errors as Record<string, string>)
const clientErr = computed(() => (tried.value && !form.client_id ? t('cs.service.clientErr') : errs.value.client_id))
const carErr = computed(() => (tried.value && form.client_id && !form.car_id ? t('cs.service.carErr') : errs.value.car_id))
const kmErr = computed(() => (tried.value && form.car_id && wholeOf(form.mileage) === null ? t('cs.service.kmErr') : errs.value.mileage))
watch(() => form.mileage, () => form.clearErrors('mileage'))

/** Dirty against the first values (B-FORM-8): a client picked by `?client=` is not a change of the person's. */
const first = { client: props.client?.id ?? 0 }
const dirty = computed(() => form.client_id !== first.client || !!form.mileage.trim() || !!form.complaint.trim())
const guard = useUnsavedGuard(dirty)
function save() {
  tried.value = true
  if (form.processing || !form.client_id || !form.car_id || wholeOf(form.mileage) === null) return
  form
    .transform((d) => ({ client_id: d.client_id, car_id: d.car_id, mileage: wholeOf(d.mileage), complaint: d.complaint.trim() || null }))
    .post('/service', {
      onSuccess: () => {
        guard.release()
        const number = (page.props.workOrder as { number?: string } | undefined)?.number ?? ''
        toasts.show('success', t('cs.service.created', { number }))
      },
    })
}
const cancel = () => afterPress(() => (canList.value ? router.visit('/service') : window.history.back()))
</script>

<template>
  <Head :title="t('cs.service.newWo')" />
  <PageHeader :title="t('cs.service.newWo')" :crumbs="canList ? [{ label: t('cs.service.title'), to: '/service' }, { label: t('cs.service.newCrumb') }] : [{ label: t('cs.service.newWo') }]" />
  <div class="page-body">
    <div class="container-xl">
      <!-- not a <form>: Enter in the client search must never accept the car (B-FIELD-6) -->
      <div class="d-flex flex-column gap-3 tb-form-page">
        <div class="card">
          <div class="card-body d-flex flex-column gap-4">
            <div>
              <template v-if="!picked">
                <TInput
                  :model-value="picker.q.value"
                  :label="t('cs.service.client')"
                  required
                  type="search"
                  :icon="IconSearch"
                  :placeholder="t('cs.service.clientSearch')"
                  autocomplete="off"
                  :error="clientErr"
                  @update:model-value="picker.ask"
                />
                <div v-if="q" class="dropdown-menu show tb-inline-menu" role="listbox" :aria-label="t('cs.service.client')">
                  <button v-for="c in picker.options.value" :key="c.id" v-press.tint type="button" role="option" class="dropdown-item" @click="pick(c)">
                    <component :is="c.kind === 'company' ? IconBuilding : IconUser" :size="20" class="text-secondary flex-shrink-0 mt-1" aria-hidden="true" />
                    <span class="flex-fill min-w-0 d-block text-start">
                      <span class="fw-medium d-block">{{ splitHit(c.name, q)[0] }}<mark v-if="splitHit(c.name, q)[1]" class="px-0">{{ splitHit(c.name, q)[1] }}</mark>{{ splitHit(c.name, q)[2] }}</span>
                      <span class="tb-num text-secondary small d-block">{{ c.phone }}</span>
                    </span>
                    <span class="tb-plates justify-content-end flex-shrink-0"><TPlate v-for="k in c.cars" :key="k.id" :plate="k.plate" :hit="q" /></span>
                  </button>
                  <div v-if="picker.answered.value !== null && !picker.options.value.length" class="dropdown-item-text text-secondary">{{ t('cs.clients.noOptions', { q }) }}</div>
                  <div v-if="canClients" class="dropdown-divider" />
                  <button v-if="canClients" v-press.tint type="button" class="dropdown-item text-primary fw-medium" @click="panelOpen = true">
                    <IconUserPlus :size="18" aria-hidden="true" />{{ t('cs.service.newClientQ', { q }) }}
                  </button>
                </div>
                <div v-else-if="canClients" class="mt-2">
                  <TButton size="sm" :icon="IconUserPlus" @click="panelOpen = true">{{ t('cs.clients.newClient') }}</TButton>
                </div>
                <div v-if="!canClients" class="form-hint">{{ t('cs.service.noClientsManage') }}</div>
              </template>
              <template v-else>
                <div class="form-label required">{{ t('cs.service.client') }}</div>
                <div class="d-flex gap-3 align-items-center border rounded px-3 py-2">
                  <component :is="picked.kind === 'company' ? IconBuilding : IconUser" :size="22" class="text-secondary flex-shrink-0" aria-hidden="true" />
                  <div class="flex-fill min-w-0">
                    <div class="fw-medium">{{ picked.name }}</div>
                    <div class="tb-num text-secondary small">{{ picked.phone }}</div>
                  </div>
                  <TButton size="sm" @click="unpick">{{ t('cs.service.change') }}</TButton>
                </div>
                <div v-if="errs.client_id" class="invalid-feedback d-block" role="alert">{{ errs.client_id }}</div>
              </template>
            </div>

            <div>
              <div class="form-label required">{{ t('cs.service.car') }}</div>
              <div v-if="!picked" class="form-hint">{{ t('cs.service.pickClientFirst') }}</div>
              <template v-else>
                <div class="tb-tiles-3" role="radiogroup" :aria-label="t('cs.service.car')">
                  <button
                    v-for="k in picked.cars"
                    :key="k.id"
                    v-press
                    type="button"
                    role="radio"
                    class="tb-tile"
                    :class="{ 'is-selected': form.car_id === k.id }"
                    :aria-checked="form.car_id === k.id"
                    @click="(form.car_id = k.id), form.clearErrors('car_id')"
                  >
                    <span class="fw-medium">{{ carTitle(k) }}</span>
                    <span class="d-flex gap-2 align-items-center"><TPlate :plate="k.plate" /><span v-if="k.year" class="text-secondary tb-num small">{{ k.year }}</span></span>
                  </button>
                  <button v-if="canClients" v-press type="button" class="tb-tile is-empty flex-row align-items-center justify-content-center gap-2" @click="carOpen = true">
                    <IconPlus :size="18" aria-hidden="true" /><span class="fw-medium">{{ t('cs.service.newCar') }}</span>
                  </button>
                </div>
                <div v-if="carErr" class="invalid-feedback d-block" role="alert">{{ carErr }}</div>
              </template>
            </div>

            <div class="row g-3">
              <div class="col-12 col-sm-6">
                <TInput v-model="form.mileage" v-digits :label="t('cs.service.kmAtArrival')" required inputmode="numeric" placeholder="0" :disabled="!car" :error="kmErr" :hint="car?.mileage !== null && car ? t('cs.service.lastKm', { km: fmtWhole(car.mileage) }) : undefined">
                  <template #append><span class="px-2 text-secondary">{{ t('cs.clients.km') }}</span></template>
                </TInput>
              </div>
            </div>
            <TTextarea v-model="form.complaint" :label="t('cs.service.complaint')" :rows="3" :placeholder="t('cs.service.complaintPh')" :error="errs.complaint" class="mb-0" />
          </div>
        </div>

        <div class="tb-sticky-foot">
          <div class="text-secondary tb-foot-hint">{{ t('cs.service.footHint') }}</div>
          <TButton :class="{ 'flex-fill': phone }" :disabled="form.processing" @click="cancel">{{ t('cs.clients.cancel') }}</TButton>
          <TButton variant="main" :class="{ 'flex-fill': phone }" :icon="IconCarGarage" :loading="form.processing" @click="save">{{ t('cs.service.accept') }}</TButton>
        </div>
      </div>
    </div>
  </div>

  <ClientPanel v-model:open="panelOpen" :makes="makes" :name="q" with-car @saved="onClient" />
  <CarModal v-if="picked" v-model:open="carOpen" :makes="makes" :client-id="picked.id" :owner="picked.name" @saved="onCar" />
</template>
