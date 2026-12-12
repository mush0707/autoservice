<script setup lang="ts">
/**
 * C2 — a new client, or C3's «Խմբագրել», as a side panel (B-CLIENT-12, the approved design D-AS-41; B-FORM-1, B-DRAWER-*): person or
 * company (a segmented choice); the name; a company's ՀՎՀՀ (8 digits — B-CLIENT-3); the phones, the first the main one,
 * more by «Ավելացնել հեռախոս» (1–10, B-CLIENT-4); e-mail, a note; a new client's first car in the same panel behind a
 * switch (B-CLIENT-7 — on by default when S2 opened it, `withCar`). Every refusal stands on its field (G-UX-05, B-FORM-5);
 * a phone or a ՀՎՀՀ another client holds names the holder with a link to their page (B-CLIENT-5, the `flash`'s `link`).
 * A dirty panel asks before closing (B-GUARD-2, B-DRAWER-5); the save closes it and answers the new ids (`saved`).
 */
import { computed, ref, watch } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { IconBuilding, IconPhone, IconPlus, IconTrash, IconUser } from '@tabler/icons-vue'
import { TButton, TIconButton, TInput, TSegmented, TSidePanel, TTextarea, useMedia, useToasts, PHONE, type SegmentedOption } from '@/ui'
import CarFields from './CarFields.vue'
import { clientPayload, emptyCar, phoneIndexOf, type ClientDraft } from './logic'
import { useCs } from './useCs'
import type { ClientsFlash, ClientView, MakeOption } from './types'

const props = withDefaults(defineProps<{ makes: MakeOption[]; client?: ClientView | null; name?: string; withCar?: boolean }>(), { client: null, name: '', withCar: false })
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ saved: [{ id: number; carId: number | null; name: string; kind: 'person' | 'company'; phone: string | null }] }>()
const { t } = useCs()
const page = usePage()
const toasts = useToasts()
const phone = useMedia(PHONE)

const MAX_PHONES = 10
const blank = (): ClientDraft => ({ kind: 'person', name: props.name, tax_number: '', email: '', note: '', phones: [''], withCar: props.withCar, car: emptyCar() })
const fromClient = (c: ClientView): ClientDraft => ({
  kind: c.kind,
  name: c.name,
  tax_number: c.tax_number ?? '',
  email: c.email ?? '',
  note: c.note ?? '',
  phones: c.phones.length ? c.phones.map((p) => p.display) : [''],
  withCar: false,
  car: emptyCar(),
})
const form = useForm<ClientDraft>(blank())
const editing = computed(() => !!props.client)
watch(open, (o) => {
  if (!o) return
  const d = props.client ? fromClient(props.client) : blank()
  form.defaults(d)
  form.reset()
  form.clearErrors()
  refused.value = null
})

const kinds = computed<SegmentedOption[]>(() => [
  { value: 'person', label: t('cs.clients.person'), icon: IconUser },
  { value: 'company', label: t('cs.clients.company'), icon: IconBuilding },
])
const errs = computed(() => form.errors as Record<string, string>)
/** The server's `phones.N.phone` is the N-th phone sent — the empty ones were left out (clientPayload). */
const phoneErr = (i: number) => {
  for (const [k, v] of Object.entries(errs.value)) {
    const m = /^phones\.(\d+)\.phone$/.exec(k)
    if (m && phoneIndexOf(form, Number(m[1])) === i) return v
  }
  return i === 0 ? errs.value.phones : undefined
}
/** B-CLIENT-5: the holder's link beside the words on the field it names. */
const refused = ref<ClientsFlash | null>(null)
const linkOn = (field: string) => (refused.value?.field === field && refused.value.link ? refused.value.link : null)
const phoneLink = (i: number) => {
  const f = refused.value?.field ?? ''
  const m = /^phones\.(\d+)\.phone$/.exec(f)
  return m && phoneIndexOf(form, Number(m[1])) === i ? refused.value?.link ?? null : null
}
const hrefOf = (l: { kind: 'client' | 'car'; id: number }) => (l.kind === 'client' ? `/clients/${l.id}` : `/cars/${l.id}`)

function addPhone() {
  if (form.phones.length < MAX_PHONES) form.phones = [...form.phones, '']
}
function removePhone(i: number) {
  form.phones = form.phones.filter((_, j) => j !== i)
}

function save() {
  if (form.processing) return
  refused.value = null
  const done = () => {
    const f = page.props.flash as ClientsFlash | null
    const id = f?.id ?? props.client?.id ?? 0
    const carId = (f?.car_id as number | null | undefined) ?? null
    const name = form.name.trim()
    toasts.show('success', editing.value ? t('cs.clients.saved') : carId ? t('cs.clients.addedWithCar', { name }) : t('cs.clients.added', { name }))
    form.defaults({ ...form.data() })
    open.value = false
    emit('saved', { id, carId, name, kind: form.kind, phone: form.phones.find((p) => p.trim())?.trim() ?? null })
  }
  const opts = {
    preserveScroll: true,
    preserveState: true,
    onSuccess: done,
    onError: () => {
      const f = page.props.flash as ClientsFlash | null
      refused.value = f?.type === 'refused' ? f : null
    },
  }
  const data = (d: ClientDraft) => clientPayload(d, !editing.value)
  if (props.client) form.transform(data).put(`/clients/${props.client.id}`, opts)
  else form.transform(data).post('/clients', opts)
}
const title = computed(() => (editing.value ? t('cs.clients.editClient') : t('cs.clients.newClient')))
const saveText = computed(() => (editing.value ? t('cs.clients.save') : form.withCar ? t('cs.clients.saveWithCar') : t('cs.clients.saveClient')))
// the car fields' errors come back as `car.*` (B-CLIENT-7)
const carErrors = computed(() => errs.value)
</script>

<template>
  <TSidePanel v-model:open="open" :title="title" width="35rem" :dirty="form.isDirty && !form.processing">
    <div class="d-flex flex-column gap-3">
      <TSegmented v-model="form.kind" :options="kinds" :label="t('cs.clients.kindLabel')" class="w-100" />
      <div class="row g-3">
        <div class="col-12">
          <TInput
            v-model="form.name"
            :label="form.kind === 'company' ? t('cs.clients.nameCompany') : t('cs.clients.namePerson')"
            :placeholder="form.kind === 'company' ? t('cs.clients.namePhCompany') : t('cs.clients.namePhPerson')"
            required
            :error="errs.name"
          />
        </div>
        <div v-if="form.kind === 'company'" class="col-12 col-sm-6">
          <TInput v-model="form.tax_number" :label="t('cs.clients.tin')" inputmode="numeric" placeholder="02345678" class="tb-mono-field" :hint="t('cs.clients.tinHint')" :error="errs.tax_number" />
          <Link v-if="linkOn('tax_number')" :href="hrefOf(linkOn('tax_number')!)" class="small fw-medium">{{ t('cs.clients.openLink') }}</Link>
        </div>
      </div>

      <fieldset>
        <legend class="form-label required">{{ t('cs.clients.phones') }}</legend>
        <div class="d-flex flex-column gap-2">
          <div v-for="(_, i) in form.phones" :key="i">
            <div class="d-flex gap-2 align-items-start">
              <TInput
                v-model="form.phones[i]"
                class="flex-fill min-w-0 mb-0"
                :icon="IconPhone"
                inputmode="tel"
                placeholder="+374 __ ______"
                :aria-label="i === 0 ? `${t('cs.clients.phone')} · ${t('cs.clients.mainPhone')}` : t('cs.clients.phone')"
                :error="phoneErr(i)"
              />
              <span v-if="i === 0 && form.phones.length > 1" class="badge bg-secondary-lt flex-shrink-0 mt-2">{{ t('cs.clients.mainPhone') }}</span>
              <TIconButton v-if="form.phones.length > 1" :icon="IconTrash" :label="t('cs.clients.removePhone')" @click="removePhone(i)" />
            </div>
            <Link v-if="phoneLink(i)" :href="hrefOf(phoneLink(i)!)" class="small fw-medium">{{ t('cs.clients.openLink') }}</Link>
          </div>
          <div v-if="form.phones.length < MAX_PHONES">
            <TButton size="sm" :icon="IconPlus" @click="addPhone">{{ t('cs.clients.addPhone') }}</TButton>
          </div>
        </div>
      </fieldset>

      <div class="row g-3">
        <div class="col-12 col-sm-6">
          <TInput v-model="form.email" :label="t('cs.clients.email')" inputmode="email" type="email" placeholder="name@mail.am" :error="errs.email" />
        </div>
        <div class="col-12">
          <TTextarea v-model="form.note" :label="t('cs.clients.note')" :rows="2" :error="errs.note" />
        </div>
      </div>

      <div v-if="!editing" class="border-top pt-3">
        <label class="form-check form-switch d-flex gap-2 align-items-center m-0 tb-switch-row">
          <input v-model="form.withCar" class="form-check-input m-0" type="checkbox" />
          <span class="fw-medium">{{ t('cs.clients.firstCar') }}</span>
          <span class="text-secondary small">· {{ t('cs.clients.optional') }}</span>
        </label>
        <!-- B-FORM-10: the conditional section arrives as one group -->
        <Transition name="tb-swap">
          <div v-if="form.withCar" class="mt-3">
            <CarFields v-model="form.car" :makes="makes" :errors="carErrors" prefix="car." :with-note="false" :vin-link="linkOn('car.vin') ? { href: hrefOf(linkOn('car.vin')!), label: t('cs.clients.openLink') } : null" />
          </div>
        </Transition>
      </div>
    </div>
    <template #footer="{ close }">
      <TButton :class="{ 'flex-fill': phone }" :disabled="form.processing" @click="close">{{ t('cs.clients.cancel') }}</TButton>
      <TButton variant="main" :class="{ 'flex-fill': phone }" :loading="form.processing" @click="save">{{ saveText }}</TButton>
    </template>
  </TSidePanel>
</template>
