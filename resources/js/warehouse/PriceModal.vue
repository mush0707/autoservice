<script setup lang="ts">
/**
 * The sale price's window (E2 — D-AS-3, D-AS-8; B-PRICE-1…8). Top: the current price, the new price field and «Պահպանել»,
 * off while the number is empty, not whole drams or the same as now (B-PRICE-3, B-STOCK-11's pattern). Below: the history,
 * newest first — date and time as the clock says, who, old → new («—» for the first price); empty: «Գինը դեռ չի փոխվել».
 * The history comes with the page's partial reload when the window opens (`priceHistory`, the row's part named by a header —
 * never the URL, B-BASE-13). A save keeps the window open: «Պահպանված է» in the button, the new row lit at the top, one
 * toast; the price on the page changes only after the server's answer (B-PRICE-5, B-FEEDBACK-1, -8). Without
 * `warehouse.prices.manage` the window only reads (B-PRICE-7).
 */
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { IconCheck } from '@tabler/icons-vue'
import { TButton, TInput, TModal, useFlash, useToasts } from '@/ui'
import { formatMoney } from '@/ui/logic/money'
import { HIGHLIGHT_HOLD, SKELETON_DELAY } from '@/ui/motion'
import { parsePrice, priceSaveBlock } from './entry'
import { useWh } from './useWh'
import type { PriceChangeRow, PriceHistory } from './types'

const props = defineProps<{ part: { id: number; name: string; sale_price: number } | null; history?: PriceHistory | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ saved: [partId: number] }>()
const { t, can } = useWh()
const toasts = useToasts()
const lit = useFlash()
const canEdit = computed(() => can('warehouse.prices.manage'))

/** The rows of this part, kept between the save's page answer (which drops the optional prop) and the next reload. */
const rows = ref<PriceChangeRow[] | null>(null)
const serverPrice = ref<number | null>(null)
watch(
  () => props.history,
  (h) => {
    if (h && props.part && h.part_id === props.part.id) {
      rows.value = h.rows
      serverPrice.value = h.sale_price
    }
  },
)
const current = computed(() => serverPrice.value ?? props.part?.sale_price ?? 0)

const loading = ref(false)
const showLoading = ref(false)
const failed = ref(false)
let slow: ReturnType<typeof setTimeout> | null = null
function load(after?: () => void) {
  if (!props.part) return
  const id = props.part.id
  loading.value = true
  failed.value = false
  if (slow) clearTimeout(slow)
  slow = setTimeout(() => (showLoading.value = loading.value), SKELETON_DELAY)
  router.reload({
    only: ['priceHistory'],
    headers: { 'X-Price-Part': String(id) },
    onFinish: () => {
      loading.value = false
      showLoading.value = false
      if (props.history?.part_id !== id) failed.value = true
      else after?.()
    },
  })
}

const form = useForm({ price: '' })
const savedHold = ref(false)
let holdTimer: ReturnType<typeof setTimeout> | null = null
watch(open, (o) => {
  if (!o || !props.part) return
  rows.value = null
  serverPrice.value = null
  savedHold.value = false
  form.defaults({ price: props.part.sale_price ? String(props.part.sale_price) : '' })
  form.reset()
  form.clearErrors()
  load()
})
// B-FEEDBACK-8: «Պահպանված է» holds until the next edit (the field taking the saved price is not one)
watch(() => form.price, (v) => {
  if (parsePrice(v) !== serverPrice.value) savedHold.value = false
})
onBeforeUnmount(() => {
  if (slow) clearTimeout(slow)
  if (holdTimer) clearTimeout(holdTimer)
})

const block = computed(() => priceSaveBlock(form.price, current.value))
const error = computed(() => (block.value === 'invalid' ? t('wh.price.invalid') : form.errors.price))
const dirty = computed(() => canEdit.value && block.value !== 'same' && !(block.value === 'empty' && !current.value))

function save() {
  if (!props.part || block.value || form.processing) return
  const id = props.part.id
  const drams = parsePrice(form.price) as number
  form.transform(() => ({ price: drams })).put(`/warehouse/parts/${id}/price`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (pg) => {
      const change = (pg.props.flash as { id?: number } | null)?.id ?? null
      toasts.show('success', t('wh.price.saved', { name: props.part!.name, price: formatMoney(drams) }))
      serverPrice.value = drams
      emit('saved', id)
      form.defaults({ price: String(drams) })
      form.reset()
      savedHold.value = true
      if (holdTimer) clearTimeout(holdTimer)
      holdTimer = setTimeout(() => (savedHold.value = false), HIGHLIGHT_HOLD)
      load(() => change && void nextTick(() => lit.flash([change])))
    },
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.price.title', { name: part?.name ?? '' })" :dirty="dirty" :close-on-outside="!canEdit" :persistent="form.processing">
    <div class="d-flex flex-column gap-3">
      <div>
        <div class="form-label">{{ t('wh.price.current') }}</div>
        <div class="h2 m-0 tb-num">{{ current ? formatMoney(current) : '—' }}</div>
      </div>
      <form v-if="canEdit" id="tb-price-form" novalidate style="max-width: 300px" @submit.prevent="save">
        <TInput
          v-model="form.price"
          id="price-new"
          inputmode="numeric"
          :label="t('wh.price.new')"
          :error="error"
          :hint="block === 'same' && !savedHold ? t('wh.price.same') : undefined"
          autofocus
        >
          <template #append><span class="px-2">֏</span></template>
        </TInput>
      </form>

      <div>
        <h4 class="mb-2">{{ t('wh.price.historyTitle') }}</h4>
        <div v-if="rows === null && showLoading" class="text-secondary" role="status">
          <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" />{{ t('wh.price.loading') }}
        </div>
        <div v-else-if="rows === null && failed" class="d-flex align-items-center gap-2 text-danger" role="alert">
          {{ t('wh.price.loadError') }}
          <TButton size="sm" @click="load()">{{ t('wh.retry') }}</TButton>
        </div>
        <div v-else-if="rows && !rows.length" class="text-secondary">{{ t('wh.price.empty') }}</div>
        <div v-else-if="rows" class="table-responsive" style="max-height: 320px">
          <table class="table table-sm table-vcenter mb-0" :aria-label="t('wh.price.historyTitle')">
            <thead>
              <tr>
                <th>{{ t('wh.price.when') }}</th>
                <th>{{ t('wh.price.who') }}</th>
                <th class="text-end">{{ t('wh.price.what') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in rows" :key="r.id" :class="lit.cls(r.id)">
                <td class="tb-num text-nowrap">{{ r.at }}</td>
                <td>{{ r.who }}</td>
                <td class="text-end tb-num text-nowrap">
                  <span class="text-secondary">{{ r.old === null ? '—' : formatMoney(r.old) }}</span> → <span class="fw-medium">{{ formatMoney(r.new) }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.close') }}</TButton>
      <TButton v-if="canEdit" variant="main" type="submit" form="tb-price-form" :loading="form.processing" :disabled="!!block" :icon="savedHold ? IconCheck : undefined">
        {{ savedHold ? t('wh.saved') : t('wh.save') }}
      </TButton>
    </template>
  </TModal>
</template>
