<script setup lang="ts">
/**
 * Add cells to a rack (A5, B-GENERATOR-1…7 — the approved design's window): one cell by its code, or several «Սկսած … Մինչև»
 * (1–12 by default, at most 200). The preview names the codes that will be made and crosses out the ones that exist; the
 * main button says the real number («Ավելացնել 4 բջիջ») and is off when nothing is new. The server checks again and names
 * any code skipped meanwhile (its `flash`).
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconInfoCircle } from '@tabler/icons-vue'
import { TButton, TInput, TModal, TSegmented, useToasts, type SegmentedOption } from '@/ui'
import { MAX_CELLS, cellsPlan, codesText } from './logic'
import { useWh } from './useWh'
import type { TreeRack } from './types'

const props = defineProps<{ rack: TreeRack | null; rackCode: string }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ saved: [created: string[]] }>()
const { t } = useWh()
const toasts = useToasts()

const mode = ref<'one' | 'many'>('many')
const modes = computed<SegmentedOption[]>(() => [
  { value: 'one', label: t('wh.cells.one') },
  { value: 'many', label: t('wh.cells.many') },
])
const form = useForm({ code: '', from: '1', to: '12' })
watch(open, (o) => {
  if (!o) return
  mode.value = 'many'
  form.defaults({ code: '', from: '1', to: '12' })
  form.reset()
  form.clearErrors()
})
const existing = computed(() => (props.rack?.cells ?? []).map((c) => c.code))
const plan = computed(() =>
  mode.value === 'many'
    ? cellsPlan(props.rackCode, existing.value, form.from, form.to)
    : form.code.trim()
      ? (() => {
          const code = form.code.trim().toUpperCase()
          const exists = existing.value.some((c) => c.toUpperCase() === code)
          const full = `${props.rackCode}-${code}`
          return { codes: [{ code, full, exists }], fresh: exists ? [] : [full], existing: exists ? [full] : [], error: null }
        })()
      : { codes: [], fresh: [], existing: [], error: null },
)
const previewNote = computed(() =>
  [plan.value.existing.length ? t('wh.cells.skip', { codes: codesText(plan.value.existing) }) : '', t('wh.cells.willAdd', { n: plan.value.fresh.length })].filter(Boolean).join(' '),
)
const rangeError = computed(() => (plan.value.error === 'many' ? t('wh.cells.tooMany', { max: MAX_CELLS }) : plan.value.error === 'range' ? t('wh.cells.range') : undefined))
function save() {
  if (!props.rack || !plan.value.fresh.length) return
  form
    .transform((d) => (mode.value === 'one' ? { code: d.code.trim() } : { from: Number(d.from), to: Number(d.to) }))
    .post(`/warehouse/racks/${props.rack.id}/cells`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: (pg) => {
        const f = pg.props.flash as { type?: 'success' | 'warning'; message?: string; created?: string[] } | null
        if (f?.message) toasts.show(f.type ?? 'success', f.message)
        open.value = false
        emit('saved', f?.created ?? [])
      },
    })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.cells.title')" :dirty="form.isDirty" :close-on-outside="false" :persistent="form.processing">
    <form id="tb-cells-form" class="d-flex flex-column gap-3" novalidate @submit.prevent="save">
      <div class="text-secondary">{{ t('wh.cells.lead', { code: rackCode, name: rack?.name ? ` · ${rack.name}` : '', n: rack?.cells.length ?? 0 }) }}</div>
      <TSegmented v-model="mode" :options="modes" :label="t('wh.cells.title')" />
      <TInput v-if="mode === 'one'" v-model="form.code" :label="t('wh.cells.code')" :error="form.errors.code" autofocus />
      <div v-else class="row g-3">
        <div class="col-6"><TInput v-model="form.from" inputmode="numeric" :label="t('wh.cells.from')" :error="form.errors.from" /></div>
        <div class="col-6"><TInput v-model="form.to" inputmode="numeric" :label="t('wh.cells.to')" :error="rangeError || form.errors.to" /></div>
      </div>
      <div v-if="plan.codes.length">
        <div class="form-label">{{ t('wh.cells.preview') }}</div>
        <div class="d-flex flex-wrap gap-1">
          <span
            v-for="c in plan.codes"
            :key="c.full"
            class="badge font-monospace"
            :class="c.exists ? 'bg-secondary-lt text-decoration-line-through' : 'bg-green-lt'"
          >{{ c.full }}</span>
        </div>
      </div>
      <div v-if="plan.codes.length" class="alert alert-info mb-0 d-flex gap-2" role="status">
        <IconInfoCircle :size="20" class="flex-shrink-0" />
        <div>{{ previewNote }}</div>
      </div>
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-cells-form" :loading="form.processing" :disabled="!plan.fresh.length">{{ t('wh.cells.ok', { n: plan.fresh.length }) }}</TButton>
    </template>
  </TModal>
</template>
