<script setup lang="ts">
/**
 * A row or a rack: new or renamed (A3, A4 — the approved design's 480 px window). The code is letters and digits; the full
 * code shows as it is typed («A-07»); a code taken in its row, or a change that would relabel stock, comes back on the
 * code field with the reason (G-UX-05, B-PLACES-12).
 */
import { computed, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { TButton, TInput, TModal, TSelect, useToasts } from '@/ui'
import { useWh } from './useWh'
import type { TreeRow } from './types'

export type LevelTarget =
  | { kind: 'row'; row: TreeRow | null }
  | { kind: 'rack'; rowId: number | null; rack: { id: number; code: string; name: string | null } | null }
const props = defineProps<{ target: LevelTarget | null; rows: TreeRow[] }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ saved: [id: number | null] }>()
const { t } = useWh()
const toasts = useToasts()

const form = useForm({ row_id: '', code: '', name: '' })
watch(open, (o) => {
  if (!o || !props.target) return
  const x = props.target
  form.defaults(
    x.kind === 'row'
      ? { row_id: '', code: x.row?.code ?? '', name: x.row?.name ?? '' }
      : { row_id: x.rowId ? String(x.rowId) : String(props.rows[0]?.id ?? ''), code: x.rack?.code ?? '', name: x.rack?.name ?? '' },
  )
  form.reset()
  form.clearErrors()
})
const isRow = computed(() => props.target?.kind === 'row')
const editing = computed(() => (props.target?.kind === 'row' ? !!props.target.row : !!props.target?.rack))
const title = computed(() => {
  const x = props.target
  if (!x) return ''
  if (x.kind === 'row') return x.row ? t('wh.level.editRow', { code: x.row.code }) : t('wh.level.newRow')
  const row = props.rows.find((r) => r.id === x.rowId)
  return x.rack ? t('wh.level.editRack', { code: `${row?.code ?? ''}-${x.rack.code}` }) : t('wh.level.newRack')
})
const rowOptions = computed(() => props.rows.map((r) => ({ value: String(r.id), label: `${r.code}${r.name ? ' · ' + r.name : ''}` })))
const fullCode = computed(() => {
  const code = form.code.trim().toUpperCase()
  if (isRow.value || !code) return code
  return `${props.rows.find((r) => String(r.id) === form.row_id)?.code ?? ''}-${code}`
})
function save() {
  const x = props.target
  if (!x) return
  const opts = {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (pg: { props: Record<string, unknown> }) => {
      toasts.show('success', t('wh.saved'))
      form.defaults()
      open.value = false
      emit('saved', (pg.props.flash as { id?: number } | null)?.id ?? null)
    },
  }
  form.transform((d) => ({ code: d.code.trim(), name: d.name.trim() || null }))
  if (x.kind === 'row') {
    if (x.row) form.put(`/warehouse/rows/${x.row.id}`, opts)
    else form.post('/warehouse/rows', opts)
  } else if (x.rack) form.put(`/warehouse/racks/${x.rack.id}`, opts)
  else form.post(`/warehouse/rows/${form.row_id}/racks`, opts)
}
</script>

<template>
  <TModal v-model:open="open" size="sm" :title="title" :dirty="form.isDirty" :close-on-outside="false" :persistent="form.processing">
    <form id="tb-level-form" class="d-flex flex-column gap-1" novalidate @submit.prevent="save">
      <TSelect v-if="!isRow" v-model="form.row_id" :options="rowOptions" :label="t('wh.level.row')" :disabled="editing" required />
      <div class="row g-3">
        <div class="col-5">
          <TInput v-model="form.code" :label="t('wh.level.code')" :error="form.errors.code" :hint="fullCode ? `${t('wh.level.fullCode')} ${fullCode}` : undefined" required autofocus />
        </div>
        <div class="col-7"><TInput v-model="form.name" :label="t('wh.level.name')" :error="form.errors.name" /></div>
      </div>
      <div class="form-hint">{{ isRow ? t('wh.level.rowHint') : t('wh.level.rackHint') }}</div>
    </form>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-level-form" :loading="form.processing" :disabled="!form.code.trim()">{{ editing ? t('wh.save') : t('wh.add') }}</TButton>
    </template>
  </TModal>
</template>
