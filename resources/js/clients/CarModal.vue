<script setup lang="ts">
/**
 * C4 — a client's new car, or the car's «Խմբագրել» (B-CAR-9, the approved design D-AS-41): a centred window (B-FORM-1, B-MODAL-*)
 * with the owner named over the fields (CarFields — B-CAR-2). A VIN another car holds is refused naming its owner, with
 * «Բացել մեքենան →» (B-CAR-3, B-CLIENT-5); a year in the future, a mileage below the service book (B-CAR-5) — each on its
 * field (G-UX-05). A dirty window asks before closing (B-GUARD-2); a save closes it and answers the car's id (`saved`).
 */
import { computed, ref, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { TButton, TModal, useMedia, useToasts, PHONE } from '@/ui'
import CarFields from './CarFields.vue'
import { carPayload, carTitle, emptyCar, type CarDraft } from './logic'
import { useCs } from './useCs'
import type { CarView, ClientsFlash, MakeOption } from './types'

const props = withDefaults(defineProps<{ makes: MakeOption[]; clientId?: number | null; owner?: string | null; car?: CarView | null }>(), { clientId: null, owner: null, car: null })
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ saved: [{ id: number }] }>()
const { t } = useCs()
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)

const draftOf = (c: CarView | null): CarDraft =>
  c
    ? { model_id: c.model_id ? String(c.model_id) : '', year: c.year ? String(c.year) : '', plate: c.plate ?? '', vin: c.vin ?? '', mileage: c.mileage !== null ? String(c.mileage) : '', note: c.note ?? '' }
    : emptyCar()
const form = useForm<{ car: CarDraft }>({ car: emptyCar() })
watch(open, (o) => {
  if (!o) return
  form.defaults({ car: draftOf(props.car) })
  form.reset()
  form.clearErrors()
  refused.value = null
})
const refused = ref<ClientsFlash | null>(null)
const vinLink = computed(() => {
  const l = refused.value?.field === 'vin' ? refused.value.link : null
  return l ? { href: l.kind === 'car' ? `/cars/${l.id}` : `/clients/${l.id}`, label: t('cs.clients.openLink') } : null
})
const editing = computed(() => !!props.car)
function save() {
  if (form.processing) return
  refused.value = null
  const opts = {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      const f = page.props.flash as ClientsFlash | null
      const id = f?.id ?? props.car?.id ?? 0
      const title = [carTitle(props.makes.flatMap((m) => m.models.map((x) => ({ id: x.id, make: m.name, model: x.name }))).find((x) => String(x.id) === form.car.model_id) ?? {}), form.car.plate.trim()].filter(Boolean).join(' ')
      toasts.show('success', editing.value ? t('cs.clients.carSaved') : t('cs.clients.carAdded', { car: title }))
      form.defaults({ car: { ...form.car } })
      open.value = false
      emit('saved', { id })
    },
    onError: () => {
      const f = page.props.flash as ClientsFlash | null
      refused.value = f?.type === 'refused' ? f : null
    },
  }
  const data = (d: { car: CarDraft }) => carPayload(d.car)
  if (props.car) form.transform(data).put(`/cars/${props.car.id}`, opts)
  else form.transform(data).post(`/clients/${props.clientId}/cars`, opts)
}
const errs = computed(() => form.errors as Record<string, string>)
</script>

<template>
  <TModal v-model:open="open" :title="editing ? t('cs.clients.editCar') : t('cs.clients.newCar')" size="lg" :close-on-outside="false" :persistent="form.processing" :dirty="form.isDirty">
    <div class="d-flex flex-column gap-3">
      <div v-if="owner" class="text-secondary">{{ t('cs.clients.ownerIs', { name: owner }) }}</div>
      <CarFields v-model="form.car" :makes="makes" :errors="errs" :vin-link="vinLink" />
    </div>
    <template #footer="{ close }">
      <TButton :class="{ 'flex-fill': phone }" :disabled="form.processing" @click="close">{{ t('cs.clients.cancel') }}</TButton>
      <TButton variant="main" :class="{ 'flex-fill': phone }" :loading="form.processing" @click="save">{{ editing ? t('cs.clients.save') : t('cs.clients.addCarBtn') }}</TButton>
    </template>
  </TModal>
</template>
