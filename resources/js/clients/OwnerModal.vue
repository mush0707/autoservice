<script setup lang="ts">
/**
 * C5 — «Փոխել տիրոջը» (B-CAR-10, the approved design D-AS-41, B-CAR-6): the car and its owner now; the new owner found by name,
 * phone or plate (`useClientOptions` — B-CAR-7: at most 10, the archived left out, the owner now left out here), picked in
 * the list (a row presses with a tint and shows its check — B-PRESS-2); «+ Նոր հաճախորդ» closes this window and opens C2
 * (never a window over a window — B-MODAL-10), the page brings it back with the new client picked (`picked`). The note
 * says the service book stays with the car. A refusal (an open work order, B-CAR-6) stands in the window (B-TOAST-3).
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconBuilding, IconCar, IconCircleCheck, IconHistory, IconSearch, IconUser, IconUserPlus } from '@tabler/icons-vue'
import { TButton, TInput, TModal, TPlate, useMedia, useToasts, vPress, PHONE } from '@/ui'
import { useClientOptions } from './useClientOptions'
import { useCs } from './useCs'
import type { CarView, ClientOption, ClientRef } from './types'

const props = withDefaults(defineProps<{ car: CarView; owner: ClientRef; picked?: ClientRef | null }>(), { picked: null })
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ newClient: [name: string] }>()
const { t, carTitle } = useCs()
const toasts = useToasts()
const phone = useMedia(PHONE)
const picker = useClientOptions()
const choice = ref<ClientRef | null>(null)
const form = useForm({ client_id: 0 })
watch(open, (o) => {
  if (!o) return
  choice.value = props.picked
  picker.clear()
  form.clearErrors()
})
const options = computed<ClientOption[]>(() => picker.options.value.filter((c) => c.id !== props.owner.id))
const shown = computed<ClientRef[]>(() => {
  const list: ClientRef[] = [...options.value]
  if (choice.value && !list.some((c) => c.id === choice.value!.id)) list.unshift(choice.value)
  return list
})
const errs = computed(() => form.errors as Record<string, string>)
function save() {
  if (!choice.value || form.processing) return
  const name = choice.value.name
  form.transform(() => ({ client_id: choice.value!.id })).put(`/cars/${props.car.id}/owner`, {
    preserveScroll: true,
    onSuccess: () => {
      toasts.show('success', t('cs.clients.ownerDone', { name }))
      open.value = false
    },
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('cs.clients.ownerTitle')" size="md" :close-on-outside="false" :persistent="form.processing" :dirty="!!choice">
    <div class="d-flex flex-column gap-3">
      <div class="d-flex gap-3 align-items-center tb-note-box">
        <IconCar :size="22" class="text-secondary flex-shrink-0" aria-hidden="true" />
        <div class="flex-fill min-w-0">
          <div class="fw-medium">{{ carTitle(car) }}<span v-if="car.year" class="text-secondary tb-num"> · {{ car.year }}</span></div>
          <div class="text-secondary small">{{ t('cs.clients.nowOwner') }}՝ {{ owner.name }}</div>
        </div>
        <TPlate :plate="car.plate" />
      </div>
      <div>
        <TInput
          :model-value="picker.q.value"
          :label="t('cs.clients.newOwner')"
          required
          type="search"
          :icon="IconSearch"
          :placeholder="t('cs.service.clientSearch')"
          autocomplete="off"
          autofocus
          :error="errs.client_id"
          @update:model-value="picker.ask"
        />
        <div class="list-group mt-2" role="listbox" :aria-label="t('cs.clients.newOwner')">
          <button
            v-for="c in shown"
            :key="c.id"
            v-press.tint
            type="button"
            role="option"
            class="list-group-item list-group-item-action d-flex gap-2 align-items-center"
            :class="{ active: choice?.id === c.id }"
            :aria-selected="choice?.id === c.id"
            @click="choice = c"
          >
            <component :is="c.kind === 'company' ? IconBuilding : IconUser" :size="18" class="text-secondary flex-shrink-0" aria-hidden="true" />
            <span class="flex-fill min-w-0 text-start"><span class="fw-medium">{{ c.name }}</span><span v-if="c.phone" class="text-secondary small tb-num"> · {{ c.phone }}</span></span>
            <IconCircleCheck v-if="choice?.id === c.id" :size="20" class="text-primary flex-shrink-0" aria-hidden="true" />
          </button>
          <div v-if="picker.q.value.trim() && picker.answered.value !== null && !options.length" class="list-group-item text-secondary">{{ t('cs.clients.noOptions', { q: picker.q.value.trim() }) }}</div>
          <button v-press.tint type="button" class="list-group-item list-group-item-action text-primary fw-medium d-flex gap-2 align-items-center" @click="emit('newClient', picker.q.value.trim())">
            <IconUserPlus :size="18" aria-hidden="true" />{{ picker.q.value.trim() ? t('cs.service.newClientQ', { q: picker.q.value.trim() }) : t('cs.clients.newClient') }}
          </button>
        </div>
      </div>
      <div class="alert alert-info m-0" role="status">
        <div class="d-flex gap-2"><IconHistory :size="20" class="flex-shrink-0" aria-hidden="true" /><div>{{ t('cs.clients.ownerKeep', { name: owner.name }) }}</div></div>
      </div>
    </div>
    <template #footer="{ close }">
      <TButton :class="{ 'flex-fill': phone }" :disabled="form.processing" @click="close">{{ t('cs.clients.cancel') }}</TButton>
      <TButton variant="main" :class="{ 'flex-fill': phone }" :disabled="!choice" :loading="form.processing" @click="save">
        {{ choice ? t('cs.clients.ownerOk', { name: choice.name }) : t('cs.clients.ownerTitle') }}
      </TButton>
    </template>
  </TModal>
</template>
