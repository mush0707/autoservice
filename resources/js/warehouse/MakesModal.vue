<script setup lang="ts">
/**
 * Makes and models (C6) — a wide window (the approved design): the makes with their model counts on the start, the
 * chosen make's models (years, how many parts fit) beside it, a model edited in its row, a new one in the last row; a
 * new make by its name. Each save answers back to the page (`flash`); its error stays on its field (G-UX-05). One column
 * on a phone.
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconPencil, IconPlus } from '@tabler/icons-vue'
import { TButton, TIconButton, TInput, TModal, useToasts, vPress } from '@/ui'
import { yearsText } from './logic'
import { useWh } from './useWh'
import type { Make, VModel } from './types'

const props = defineProps<{ makes: Make[] }>()
const open = defineModel<boolean>('open', { default: false })
const { t } = useWh()
const toasts = useToasts()

const makeId = ref<number | null>(null)
watch(open, (o) => {
  if (o && (makeId.value === null || !props.makes.some((m) => m.id === makeId.value))) makeId.value = props.makes[0]?.id ?? null
})
const make = computed(() => props.makes.find((m) => m.id === makeId.value) ?? null)

/* a new make */
const adding = ref(false)
const makeForm = useForm({ name: '' })
function saveMake() {
  makeForm.post('/warehouse/makes', {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (p) => {
      toasts.show('success', t('wh.makes.added', { name: makeForm.name }))
      const id = (p.props.flash as { id?: number } | null)?.id
      if (id) makeId.value = id
      makeForm.reset()
      adding.value = false
    },
  })
}

/* a model: the edited row or the new one */
const editing = ref<number | null>(null)
const modelForm = useForm({ name: '', year_from: '', year_to: '' })
const newForm = useForm({ name: '', year_from: '', year_to: '' })
function edit(m: VModel) {
  editing.value = m.id
  modelForm.defaults({ name: m.name, year_from: m.year_from ? String(m.year_from) : '', year_to: m.year_to ? String(m.year_to) : '' })
  modelForm.reset()
  modelForm.clearErrors()
}
/** The years as typed: a wrong one comes back on its field (never dropped). */
const years = (d: { name: string; year_from: string; year_to: string }) => ({
  name: d.name,
  year_from: d.year_from.trim() === '' ? null : d.year_from.trim(),
  year_to: d.year_to.trim() === '' ? null : d.year_to.trim(),
})
function saveModel() {
  modelForm.transform(years).put(`/warehouse/models/${editing.value}`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      toasts.show('success', t('wh.saved'))
      editing.value = null
    },
  })
}
function addModel() {
  if (!make.value) return
  const name = newForm.name
  newForm.transform(years).post(`/warehouse/makes/${make.value.id}/models`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      toasts.show('success', t('wh.makes.added', { name: `${make.value?.name} ${name}` }))
      newForm.reset()
    },
  })
}
const dirty = computed(() => makeForm.isDirty || newForm.isDirty || (editing.value !== null && modelForm.isDirty))
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.makes.title')" size="lg" :dirty="dirty" :close-on-outside="false">
    <div class="row g-3">
      <div class="col-md-4">
        <div class="form-label">{{ t('wh.makes.makes') }}</div>
        <div class="list-group">
          <a
            v-for="m in makes"
            :key="m.id"
            v-press.tint
            href="#"
            class="list-group-item list-group-item-action d-flex gap-2"
            :class="{ active: m.id === makeId }"
            :aria-current="m.id === makeId ? 'true' : undefined"
            @click.prevent="makeId = m.id"
          >
            <span class="flex-fill">{{ m.name }}</span>
            <span class="text-secondary tb-num small">{{ m.models.length }}</span>
          </a>
        </div>
        <form v-if="adding" class="d-flex gap-2 mt-2 align-items-start" novalidate @submit.prevent="saveMake">
          <div class="flex-fill"><TInput v-model="makeForm.name" :placeholder="t('wh.makes.makeName')" :aria-label="t('wh.makes.makeName')" :error="makeForm.errors.name" autofocus /></div>
          <TButton type="submit" variant="main" :loading="makeForm.processing">{{ t('wh.add') }}</TButton>
        </form>
        <TButton v-else size="sm" class="mt-2" :icon="IconPlus" @click="adding = true">{{ t('wh.makes.addMake') }}</TButton>
      </div>
      <div class="col-md-8 min-w-0">
        <div class="form-label">{{ t('wh.makes.modelsOf', { make: make?.name ?? '' }) }}</div>
        <div class="table-responsive border rounded">
          <table class="table table-vcenter card-table mb-0">
            <thead>
              <tr>
                <th style="width: 38%">{{ t('wh.makes.model') }}</th>
                <th style="width: 34%">{{ t('wh.makes.years') }}</th>
                <th class="text-end" style="width: 12%">{{ t('wh.makes.parts') }}</th>
                <th style="width: 16%"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
              </tr>
            </thead>
            <tbody>
              <template v-for="m in make?.models ?? []" :key="m.id">
                <tr v-if="editing === m.id">
                  <td><TInput v-model="modelForm.name" :aria-label="t('wh.makes.model')" :error="modelForm.errors.name" autofocus /></td>
                  <td>
                    <div class="d-flex gap-1 align-items-start">
                      <TInput v-model="modelForm.year_from" inputmode="numeric" :placeholder="t('wh.makes.from')" :aria-label="t('wh.makes.from')" :error="modelForm.errors.year_from" />
                      <span class="pt-2">–</span>
                      <TInput v-model="modelForm.year_to" inputmode="numeric" :placeholder="t('wh.makes.now')" :aria-label="t('wh.makes.to')" :error="modelForm.errors.year_to" />
                    </div>
                  </td>
                  <td class="text-end tb-num">{{ m.parts }}</td>
                  <td class="text-end"><TButton size="sm" variant="main" :loading="modelForm.processing" @click="saveModel">{{ t('wh.save') }}</TButton></td>
                </tr>
                <tr v-else>
                  <td class="fw-medium">{{ m.name }}</td>
                  <td class="tb-num">{{ yearsText(m.year_from, m.year_to) }}</td>
                  <td class="text-end tb-num">{{ m.parts }}</td>
                  <td class="text-end"><TIconButton size="sm" :icon="IconPencil" :label="t('wh.makes.editModel', { name: m.name })" @click="edit(m)" /></td>
                </tr>
              </template>
              <tr v-if="make && !make.models.length">
                <td colspan="4" class="text-secondary">{{ t('wh.makes.empty') }}</td>
              </tr>
              <tr v-if="make">
                <td><TInput v-model="newForm.name" :placeholder="t('wh.makes.model')" :aria-label="t('wh.makes.model')" :error="newForm.errors.name" /></td>
                <td>
                  <div class="d-flex gap-1 align-items-start">
                    <TInput v-model="newForm.year_from" inputmode="numeric" :placeholder="t('wh.makes.from')" :aria-label="t('wh.makes.from')" :error="newForm.errors.year_from" />
                    <span class="pt-2">–</span>
                    <TInput v-model="newForm.year_to" inputmode="numeric" :placeholder="t('wh.makes.now')" :aria-label="t('wh.makes.to')" :error="newForm.errors.year_to" />
                  </div>
                </td>
                <td />
                <td class="text-end"><TButton size="sm" variant="main" :loading="newForm.processing" :disabled="!newForm.name.trim()" @click="addModel">{{ t('wh.add') }}</TButton></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <template #footer="{ close }">
      <TButton @click="close">{{ t('wh.close') }}</TButton>
    </template>
  </TModal>
</template>
