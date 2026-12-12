<script setup lang="ts">
/**
 * S3 — a work order's works (B-WORK-20, the approved design D-AS-41, B-WORK-5, -6, B-SERVICE-3): while the order is open, «Ավելացնել
 * աշխատանք» searches the library by a work's name or its group as the person types, grouped, with each price (a work
 * already in the order greyed «արդեն կա» — B-AUTO-12); the last row adds the typed text as a work of its own (its price
 * filled after). Each line: its number, the name with its group («Գրված աշխատանք» for a typed one), the price edited in
 * place (it commits on leaving the field; the library's price under it when they differ), a bordered remove. The footer
 * sums the works. Read-only once the order is closed (B-WORK-12). «Ծառայությունների ցանկ» opens S9 (`services.manage`).
 */
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { IconListDetails, IconPlus, IconSearch, IconTool, IconTrash } from '@tabler/icons-vue'
import { TButton, TEmptyState, TIconButton, TInput, useFlash, useMedia, vPress, PHONE } from '@/ui'
import { splitHit } from '@/warehouse/logic'
import { useCs } from '@/clients/useCs'
import PriceInput from './PriceInput.vue'
import type { LibGroup, WorkOrderView } from '@/clients/types'

const props = defineProps<{ order: WorkOrderView; library: LibGroup[]; editable: boolean; canLib: boolean }>()
const emit = defineEmits<{ openLib: [] }>()
const { t, lib, dram } = useCs()
const phone = useMedia(PHONE)
const flasher = useFlash()

const services = computed(() => props.library.flatMap((g) => g.services.map((s) => ({ ...s, group: g }))))
const groupOf = (serviceId: number | null) => (serviceId ? services.value.find((s) => s.id === serviceId) ?? null : null)
const lines = computed(() =>
  props.order.works.map((w, i) => {
    const s = groupOf(w.service_id)
    return { ...w, n: i + 1, group: w.service_id ? (s ? lib(s.group) : '') : t('cs.service.typedGroup'), listPrice: s && s.price !== w.price ? s.price : null }
  }),
)

/* ── the search (S3): the active works only (B-SERVICE-3) ── */
const q = ref('')
const nq = computed(() => q.value.trim().toLowerCase().replace(/\s+/g, ''))
const inOrder = computed(() => new Set(props.order.works.map((w) => w.service_id).filter(Boolean)))
const found = computed(() => {
  if (!nq.value) return []
  const has = (s: string) => s.toLowerCase().replace(/\s+/g, '').includes(nq.value)
  return props.library
    .map((g) => ({ g, items: g.services.filter((s) => !s.is_archived && (has(s.name_hy) || has(s.name_en) || has(g.name_hy) || has(g.name_en))) }))
    .filter((x) => x.items.length)
})
const add = useForm<{ service_id: number | null; name: string | null; price: number | null }>({ service_id: null, name: null, price: null })
const addErr = computed(() => {
  const e = add.errors as Record<string, string>
  return e.service_id ?? e.name ?? e.price ?? e.status
})
function addService(id: number) {
  if (inOrder.value.has(id) || add.processing) return
  add.service_id = id
  add.name = null
  add.price = null
  post()
}
function addTyped() {
  if (add.processing || !q.value.trim()) return
  add.service_id = null
  add.name = q.value.trim()
  add.price = 0
  post()
}
function post() {
  // async: a line's write never cancels another one in flight (Inertia's sync visits interrupt each other — B-BASE-12)
  add.post(`/service/${props.order.id}/works`, {
    async: true,
    preserveScroll: true,
    preserveState: true,
    onSuccess: (pg) => {
      q.value = ''
      const id = (pg.props.flash as { id?: number } | null)?.id
      if (id) flasher.flash([id])
    },
  })
}

/* ── a line's price and its removal ── */
const lineErr = ref<Record<number, string>>({})
function setPrice(id: number, price: number) {
  router.put(`/service/${props.order.id}/works/${id}`, { price }, {
    async: true,
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      delete lineErr.value[id]
      flasher.flash([id])
    },
    onError: (e) => (lineErr.value = { ...lineErr.value, [id]: e.price ?? Object.values(e)[0] ?? t('cs.service.failed') }),
  })
}
const removing = ref<number | null>(null)
function remove(id: number) {
  if (removing.value) return
  removing.value = id
  router.delete(`/service/${props.order.id}/works/${id}`, { async: true, preserveScroll: true, preserveState: true, onFinish: () => (removing.value = null) })
}
</script>

<template>
  <div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
      <h3 class="card-title">{{ t('cs.service.works') }}</h3>
      <span class="badge bg-secondary-lt tb-num">{{ order.works.length }}</span>
      <div class="ms-auto"><TButton v-if="canLib" :icon="IconListDetails" @click="emit('openLib')">{{ t('cs.service.library') }}</TButton></div>
    </div>
    <div v-if="editable" class="card-body border-bottom">
      <TInput v-model="q" :label="t('cs.service.addWork')" type="search" :icon="IconSearch" :placeholder="t('cs.service.workSearch')" autocomplete="off" :error="addErr" class="mb-0" />
      <div v-if="nq" class="dropdown-menu show tb-inline-menu" role="listbox" :aria-label="t('cs.service.addWork')">
        <template v-for="x in found" :key="x.g.id">
          <h6 class="dropdown-header">{{ lib(x.g) }}</h6>
          <button
            v-for="s in x.items"
            :key="s.id"
            v-press.tint
            type="button"
            role="option"
            class="dropdown-item"
            :class="{ disabled: inOrder.has(s.id) }"
            :aria-disabled="inOrder.has(s.id) || undefined"
            @click="addService(s.id)"
          >
            <IconTool :size="18" class="text-secondary flex-shrink-0 mt-1" aria-hidden="true" />
            <span class="flex-fill min-w-0 text-start">{{ splitHit(lib(s), q)[0] }}<mark v-if="splitHit(lib(s), q)[1]" class="px-0">{{ splitHit(lib(s), q)[1] }}</mark>{{ splitHit(lib(s), q)[2] }}</span>
            <span class="tb-num text-secondary text-nowrap flex-shrink-0">{{ inOrder.has(s.id) ? t('cs.service.already') : dram(s.price) }}</span>
          </button>
        </template>
        <div class="dropdown-divider" />
        <button v-press.tint type="button" class="dropdown-item text-primary fw-medium" @click="addTyped">
          <IconPlus :size="18" class="flex-shrink-0 mt-1" aria-hidden="true" /><span class="text-start">{{ t('cs.service.typedWork', { q: q.trim() }) }}</span>
        </button>
      </div>
    </div>
    <TEmptyState v-if="!order.works.length" :title="t('cs.service.noWorks')" :text="editable ? t('cs.service.noWorksText') : undefined" />
    <div v-else-if="!phone" class="table-responsive">
      <table class="table table-vcenter card-table m-0">
        <thead>
          <tr>
            <th class="text-end w-1">#</th>
            <th>{{ t('cs.service.work') }}</th>
            <th class="text-end">{{ t('cs.service.price') }}</th>
            <th v-if="editable" class="w-1"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="w in lines" :key="w.id" :class="flasher.cls(w.id)">
            <td class="text-end tb-num text-secondary">{{ w.n }}</td>
            <td><div class="fw-medium lh-sm tb-cell-text">{{ w.name }}</div><div v-if="w.group" class="text-secondary small">{{ w.group }}</div></td>
            <td class="text-end">
              <template v-if="editable">
                <PriceInput :value="w.price" :label="t('cs.service.price')" :error="lineErr[w.id]" @commit="setPrice(w.id, $event)" />
                <div v-if="w.listPrice !== null" class="text-secondary small tb-num">{{ t('cs.service.listPrice', { price: dram(w.listPrice) }) }}</div>
              </template>
              <span v-else class="tb-num text-nowrap">{{ dram(w.price) }}</span>
            </td>
            <td v-if="editable" class="text-end">
              <TIconButton :icon="IconTrash" :label="t('cs.service.removeLine')" :disabled="removing === w.id" @click="remove(w.id)" />
            </td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2" scope="row" class="text-start">{{ t('cs.service.works') }}</th>
            <td class="text-end tb-num fw-bold text-nowrap">{{ dram(order.totals.works) }}</td>
            <td v-if="editable" />
          </tr>
        </tfoot>
      </table>
    </div>
    <!-- a phone: record rows (B-TABLE-7) — the price field never pushes the row past the screen -->
    <div v-else class="list-group list-group-flush">
      <div v-for="w in lines" :key="w.id" class="list-group-item" :class="flasher.cls(w.id)">
        <div class="d-flex gap-2 align-items-start">
          <div class="flex-fill min-w-0"><div class="fw-medium lh-sm">{{ w.name }}</div><div v-if="w.group" class="text-secondary small">{{ w.group }}</div></div>
          <TIconButton v-if="editable" :icon="IconTrash" :label="t('cs.service.removeLine')" :disabled="removing === w.id" @click="remove(w.id)" />
          <span v-else class="tb-num text-nowrap">{{ dram(w.price) }}</span>
        </div>
        <div v-if="editable" class="mt-2">
          <PriceInput :value="w.price" :label="t('cs.service.price')" :error="lineErr[w.id]" class="tb-price-left" @commit="setPrice(w.id, $event)" />
          <div v-if="w.listPrice !== null" class="text-secondary small tb-num">{{ t('cs.service.listPrice', { price: dram(w.listPrice) }) }}</div>
        </div>
      </div>
      <div class="list-group-item d-flex gap-2 align-items-center">
        <span class="flex-fill fw-bold">{{ t('cs.service.works') }}</span>
        <span class="tb-num fw-bold text-nowrap">{{ dram(order.totals.works) }}</span>
      </div>
    </div>
  </div>
</template>
