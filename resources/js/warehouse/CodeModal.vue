<script setup lang="ts">
/**
 * The main code's window (K1 — D-AS-10, D-AS-11; B-CODE-1…9): the price window's mechanism (B-PRICE-*) for the code. Top:
 * the current code («Կոդ չկա» when the part has none), the new code and «Պահպանել», off while the field is empty, has no
 * letter or digit, or equals the current code ignoring case, spaces and dashes (B-CODE-3). A part without a main code is
 * offered its other codes as one-press choices (B-CODE-8). A code another part of the same brand holds comes back on the
 * field with that part's name and a link to it (B-CODE-4, B-PARTFORM-6). Below: the history, newest first — date and time,
 * who, old → new («—» for the first code), fetched by the page's partial reload when the window opens (`codeHistory`, the
 * row's part named by a header — never the URL, B-BASE-13). A save keeps the window open: «Պահպանված է», the new row lit at
 * the top, one toast; the page's code changes only after the server's answer (B-CODE-6, B-FEEDBACK-1, -8). Without
 * `warehouse.parts.manage` the window only reads (B-CODE-7).
 */
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { IconCheck } from '@tabler/icons-vue'
import { TBadge, TButton, TInput, TModal, useFlash, useToasts } from '@/ui'
import { pressNavigate } from '@/ui/navigate'
import { HIGHLIGHT_HOLD, SKELETON_DELAY } from '@/ui/motion'
import { codeNorm, codeSaveBlock, findHolder, type FoundPart } from './codes'
import { useWh } from './useWh'
import type { CodeChangeRow, CodeHistory } from './types'

export interface CodePart { id: number; name: string; oem_code: string | null; brand: string | null }
const props = defineProps<{ part: CodePart | null; history?: CodeHistory | null }>()
const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ saved: [partId: number] }>()
const { t, name, can } = useWh()
const toasts = useToasts()
const lit = useFlash()
const canEdit = computed(() => can('warehouse.parts.manage'))

/** The rows of this part, kept between the save's page answer (which drops the optional prop) and the next reload. */
const rows = ref<CodeChangeRow[] | null>(null)
const others = ref<{ code: string; type: string }[]>([])
const serverCode = ref<string | null | undefined>(undefined)
watch(
  () => props.history,
  (h) => {
    if (h && props.part && h.part_id === props.part.id) {
      rows.value = h.rows
      others.value = h.others
      serverCode.value = h.oem_code
    }
  },
)
const current = computed(() => (serverCode.value === undefined ? (props.part?.oem_code ?? null) : serverCode.value))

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
    only: ['codeHistory'],
    headers: { 'X-Code-Part': String(id) },
    onFinish: () => {
      loading.value = false
      showLoading.value = false
      if (props.history?.part_id !== id) failed.value = true
      else after?.()
    },
  })
}

const form = useForm({ code: '' })
const savedHold = ref(false)
const holder = ref<FoundPart | null>(null)
let holdTimer: ReturnType<typeof setTimeout> | null = null
watch(open, (o) => {
  if (!o || !props.part) return
  rows.value = null
  others.value = []
  serverCode.value = undefined
  savedHold.value = false
  holder.value = null
  form.defaults({ code: props.part.oem_code ?? '' })
  form.reset()
  form.clearErrors()
  load()
})
// B-FEEDBACK-8: «Պահպանված է» holds until the next edit (the field taking the saved code is not one)
watch(() => form.code, (v) => {
  if (codeNorm(v) !== codeNorm(current.value ?? '')) savedHold.value = false
  holder.value = null
})
onBeforeUnmount(() => {
  if (slow) clearTimeout(slow)
  if (holdTimer) clearTimeout(holdTimer)
})

const block = computed(() => codeSaveBlock(form.code, current.value))
const error = computed(() => {
  if (block.value === 'letters') return t('wh.code.letters')
  if (block.value === 'long') return t('wh.code.long')
  return form.errors.code
})
const dirty = computed(() => canEdit.value && block.value !== 'same' && !(block.value === 'empty' && !current.value))
/** B-CODE-8: a part without its main code may take one of its other codes. */
const offers = computed(() => (current.value ? [] : others.value))

function save() {
  if (!props.part || block.value || form.processing) return
  const id = props.part.id
  const code = form.code.trim().replace(/\s+/g, ' ')
  holder.value = null
  form.transform(() => ({ code })).put(`/warehouse/parts/${id}/code`, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (pg) => {
      const change = (pg.props.flash as { id?: number } | null)?.id ?? null
      toasts.show('success', t('wh.code.saved', { name: props.part!.name, code }))
      serverCode.value = code
      emit('saved', id)
      form.defaults({ code })
      form.reset()
      savedHold.value = true
      if (holdTimer) clearTimeout(holdTimer)
      holdTimer = setTimeout(() => (savedHold.value = false), HIGHLIGHT_HOLD)
      load(() => change && void nextTick(() => lit.flash([change])))
    },
    onError: async (e) => {
      // B-CODE-4: the refusal names the holder; the link is found by the code (its brand, not a part that held it once)
      if (e.code && props.part) holder.value = await findHolder(code, props.part.brand, props.part.id)
    },
  })
}
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.code.title', { name: part?.name ?? '' })" :dirty="dirty" :close-on-outside="!canEdit" :persistent="form.processing">
    <div class="d-flex flex-column gap-3">
      <div>
        <div class="form-label">{{ t('wh.code.current') }}</div>
        <div v-if="current" class="h2 m-0 font-monospace user-select-all">{{ current }}</div>
        <TBadge v-else tone="orange">{{ t('wh.code.none') }}</TBadge>
      </div>
      <form v-if="canEdit" id="tb-code-form" class="d-flex flex-column gap-2" novalidate @submit.prevent="save">
        <TInput
          v-model="form.code"
          id="code-new"
          class="font-monospace"
          autocomplete="off"
          :label="current ? t('wh.code.new') : t('wh.code.first')"
          :error="error"
          :hint="block === 'same' && !savedHold ? t('wh.code.same') : t('wh.code.hint')"
          required
          autofocus
        />
        <a
          v-if="holder"
          class="fw-medium"
          :href="`/warehouse/parts/${holder.id}`"
          @click="pressNavigate($event, `/warehouse/parts/${holder.id}`)"
        >{{ t('wh.form.open', { name: name(holder) }) }}</a>
        <div v-if="offers.length" class="d-flex flex-wrap align-items-center gap-2">
          <span class="text-secondary small">{{ t('wh.code.fromOthers') }}</span>
          <TButton v-for="o in offers" :key="o.code" size="sm" @click="form.code = o.code">
            <span class="font-monospace">{{ o.code }}</span><span class="text-secondary ms-1">· {{ t(`wh.codeTypes.${o.type}`) }}</span>
          </TButton>
        </div>
      </form>

      <div>
        <h4 class="mb-2">{{ t('wh.code.historyTitle') }}</h4>
        <div v-if="rows === null && showLoading" class="text-secondary" role="status">
          <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" />{{ t('wh.price.loading') }}
        </div>
        <div v-else-if="rows === null && failed" class="d-flex align-items-center gap-2 text-danger" role="alert">
          {{ t('wh.price.loadError') }}
          <TButton size="sm" @click="load()">{{ t('wh.retry') }}</TButton>
        </div>
        <div v-else-if="rows && !rows.length" class="text-secondary">{{ t('wh.code.empty') }}</div>
        <div v-else-if="rows" class="table-responsive tb-code-history">
          <table class="table table-sm table-vcenter mb-0" :aria-label="t('wh.code.historyTitle')">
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
                <td class="text-end font-monospace">
                  <span class="text-secondary">{{ r.old ?? '—' }}</span> → <span class="fw-medium">{{ r.new }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <template #footer="{ close }">
      <TButton :disabled="form.processing" @click="close">{{ t('wh.close') }}</TButton>
      <TButton v-if="canEdit" variant="main" type="submit" form="tb-code-form" :loading="form.processing" :disabled="!!block" :icon="savedHold ? IconCheck : undefined">
        {{ savedHold ? t('wh.saved') : t('wh.save') }}
      </TButton>
    </template>
  </TModal>
</template>
