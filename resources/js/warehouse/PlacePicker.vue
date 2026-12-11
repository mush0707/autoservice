<script setup lang="ts">
/**
 * The place picker (D1, D3, B3 — B-PICKER-1…13): one control, two modes as a segmented choice — «Բջիջ» (a cell by its code,
 * «a0312» finds A-03-12, or picked in the tree) and «Նկարագրված տեղ» (the description library's autocomplete, most used
 * first, «+ Ավելացնել նոր «…»» for a new text that joins the library only when the stock change is saved). «Ծառից» turns
 * the picker's body into the tree (rows and racks only open, a cell's label picks it — B-PLACES-7, B-PICKER-7); no third
 * layer. Each mode keeps its input while the person switches (B-PICKER-10). The kit's TAutocomplete carries the debounce,
 * the stale answers and the keyboard (B-AUTO-*, B-PICKER-5).
 */
import { computed, ref, watch } from 'vue'
import { IconBox, IconMapPin, IconSitemap, IconSearch } from '@tabler/icons-vue'
import { TAutocomplete, TButton, TSegmented, TTree, type AcItem, type AcSource, type SegmentedOption, type TreeItem } from '@/ui'
import { useWh } from './useWh'
import type { TreeRow } from './types'

/** `descNew`: the description was typed new («+ Ավելացնել նոր …»), not picked from the library. */
export interface PlaceValue { mode: 'cell' | 'desc'; cell: { id: number; code: string } | null; desc: string; descNew?: boolean }
const props = defineProps<{ tree: TreeRow[] | null; errorCell?: string; errorDesc?: string; idPrefix: string; exclude?: number | null }>()
const model = defineModel<PlaceValue>({ required: true })
const emit = defineEmits<{ 'need-tree': [] }>()
const { t } = useWh()

const modes = computed<SegmentedOption[]>(() => [
  { value: 'cell', label: t('wh.putWin.cell'), icon: IconBox },
  { value: 'desc', label: t('wh.putWin.desc'), icon: IconMapPin },
])
const mode = computed({ get: () => model.value.mode, set: (m: string) => (model.value = { ...model.value, mode: m as PlaceValue['mode'] }) })

async function getJson<T>(url: string, signal: AbortSignal): Promise<T> {
  const r = await fetch(url, { headers: { Accept: 'application/json' }, signal })
  if (!r.ok) throw new Error(String(r.status))
  return (await r.json()) as T
}
const cellSource: AcSource = async (q, signal) => {
  if (!q.trim()) return []
  const d = await getJson<{ data: { id: number; full_code: string }[] }>(`/warehouse/lookup/cells?q=${encodeURIComponent(q)}`, signal)
  return d.data.filter((c) => c.id !== props.exclude).map((c) => ({ value: String(c.id), label: c.full_code }))
}
const descSource: AcSource = async (q, signal) => {
  const d = await getJson<{ data: { id: number; text: string; used_count: number }[] }>(`/warehouse/lookup/descriptions?q=${encodeURIComponent(q)}`, signal)
  return d.data.map((x) => ({ value: String(x.id), label: x.text, hint: t('wh.putWin.used', { n: x.used_count }) }))
}

const cellItem = computed<AcItem | null>({
  get: () => (model.value.cell ? { value: String(model.value.cell.id), label: model.value.cell.code } : null),
  set: (it) => (model.value = { ...model.value, cell: it ? { id: Number(it.value), code: it.label } : null }),
})
const descItem = ref<AcItem | null>(model.value.desc ? { value: 'text', label: model.value.desc } : null)
watch(descItem, (it) => (model.value = { ...model.value, desc: it?.label ?? '', descNew: it?.value === 'new' }))
watch(() => model.value.desc, (d) => {
  if ((descItem.value?.label ?? '') !== d) descItem.value = d ? { value: 'text', label: d } : null
})
function createDesc(label: string) {
  descItem.value = { value: 'new', label }
}

/* «Ծառից»: the tree in the picker's body */
const inTree = ref(false)
const treeRef = ref<InstanceType<typeof TTree> | null>(null)
const nodes = computed<TreeItem[]>(() =>
  (props.tree ?? []).filter((r) => r.is_active).map((r) => ({
    id: `r:${r.id}`,
    label: r.name ?? r.code,
    code: r.code,
    meta: t('wh.nParts', { n: r.parts }),
    children: r.racks.filter((k) => k.is_active).map((k) => ({
      id: `k:${k.id}`,
      label: k.name ?? k.code,
      code: `${r.code}-${k.code}`,
      meta: t('wh.nParts', { n: k.parts }),
      children: k.cells.filter((c) => c.is_active && c.id !== props.exclude).map((c) => ({
        id: `c:${c.id}`,
        label: c.full_code,
        meta: c.parts ? t('wh.nParts', { n: c.parts }) : t('wh.places.empty'),
      })),
    })),
  })),
)
const treePick = computed<string | null>({
  get: () => (model.value.cell ? `c:${model.value.cell.id}` : null),
  set: (id) => {
    if (!id) return
    if (!id.startsWith('c:')) {
      treeRef.value?.toggle(id)
      return
    }
    const cid = Number(id.slice(2))
    const code = (props.tree ?? []).flatMap((r) => r.racks.flatMap((k) => k.cells)).find((c) => c.id === cid)?.full_code ?? ''
    model.value = { ...model.value, cell: { id: cid, code } }
    inTree.value = false
  },
})
function openTree() {
  if (!props.tree) emit('need-tree')
  inTree.value = true
}
</script>

<template>
  <div class="d-flex flex-column gap-3">
    <div>
      <div class="form-label">{{ t('wh.putWin.where') }}</div>
      <TSegmented v-model="mode" :options="modes" :label="t('wh.putWin.where')" />
    </div>
    <template v-if="mode === 'cell'">
      <div v-if="!inTree" class="d-flex gap-2 align-items-start">
        <div class="flex-fill min-w-0">
          <TAutocomplete
            v-model="cellItem"
            :id="`${idPrefix}-cell`"
            :source="cellSource"
            :label="t('wh.putWin.cellCode')"
            placeholder="A-03-12"
            :min-chars="1"
            :error="errorCell"
          />
        </div>
        <TButton class="tb-label-offset" :icon="IconSitemap" @click="openTree">{{ t('wh.putWin.fromTree') }}</TButton>
      </div>
      <div v-else>
        <div class="d-flex align-items-center gap-2 mb-2">
          <div class="form-label m-0 flex-fill">{{ t('wh.putWin.pickCell') }}</div>
          <TButton size="sm" :icon="IconSearch" @click="inTree = false">{{ t('wh.putWin.backToCode') }}</TButton>
        </div>
        <div class="border rounded p-1" style="max-height: 320px; overflow: auto">
          <div v-if="!tree" class="p-3 text-secondary">{{ t('ui.loading') }}</div>
          <TTree v-else ref="treeRef" v-model="treePick" :nodes="nodes" :label="t('wh.putWin.treeLabel')" />
        </div>
        <div v-if="errorCell" class="invalid-feedback d-block">{{ errorCell }}</div>
      </div>
    </template>
    <TAutocomplete
      v-else
      v-model="descItem"
      :id="`${idPrefix}-desc`"
      :source="descSource"
      :label="t('wh.putWin.desc')"
      :placeholder="t('wh.putWin.descPh')"
      can-create
      :error="errorDesc"
      @create="createDesc"
    />
  </div>
</template>
