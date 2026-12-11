<script setup lang="ts">
/**
 * The library's sections on a desktop (C1, C2 — the approved design's card beside the list): «Բոլոր բաժինները» and the
 * twelve sections with their counts; the chosen section opens its kinds. A choice is the list's filter (the URL, through
 * the page's `useListQuery` — B-FILTER-28); each item is a real link (a new tab keeps working — B-PRESS-10).
 * «Խմբագրել տեսակները» turns the card into the section's editor: its names, its kinds renamed, reordered by dragging
 * their handle (or ↑ ↓ on the handle — B-KEY), a new kind added; one «Պահպանել» sends the changes, the guard keeps them
 * from being lost (B-GUARD-2 through the page's `useUnsavedGuard`).
 */
import { computed, ref } from 'vue'
import { IconGripVertical, IconPencil, IconPlus } from '@tabler/icons-vue'
import { TButton, TInput, useToasts, useUnsavedGuard, vPress } from '@/ui'
import { kindsOrder, pick, reorder } from './logic'
import { AllIcon, sectionIcon } from './icons'
import { send } from './useVisitState'
import { useWh } from './useWh'
import type { Kind, Section } from './types'

const props = defineProps<{ sections: Section[]; section: number | null; kind: number | null; canEdit: boolean; hrefOf: (section: number | null, kind: number | null) => string }>()
const emit = defineEmits<{ pick: [section: number | null, kind: number | null] }>()
const { t, en } = useWh()
const toasts = useToasts()

const count = (s: Section) => s.kinds.reduce((a, k) => a + k.parts, 0)
const all = computed(() => props.sections.reduce((a, s) => a + count(s), 0))
const chosen = computed(() => props.sections.find((s) => s.id === props.section) ?? null)

/* ── the editor (C1) ── */
interface Draft { id: number | null; name_hy: string; name_en: string; parts: number }
const editing = ref(false)
const secHy = ref('')
const secEn = ref('')
const kinds = ref<Draft[]>([])
const newKind = ref('')
const saving = ref(false)
const errors = ref<Record<string, string>>({})
/** A refusal of a kind's rename or a new kind: shown under the kinds, not on the section's name fields. */
const kindErrors = ref<string[]>([])
const draftOf = (k: Kind): Draft => ({ id: k.id, name_hy: k.name_hy, name_en: k.name_en, parts: k.parts })
function startEdit() {
  const s = chosen.value
  if (!s) return
  secHy.value = s.name_hy
  secEn.value = s.name_en
  kinds.value = s.kinds.map(draftOf)
  newKind.value = ''
  errors.value = {}
  editing.value = true
}
const dirty = computed(() => {
  const s = chosen.value
  if (!editing.value || !s) return false
  if (secHy.value !== s.name_hy || secEn.value !== s.name_en || newKind.value.trim()) return true
  return kinds.value.some((k, i) => k.id !== s.kinds[i]?.id || k.name_hy !== s.kinds[i]?.name_hy || k.name_en !== s.kinds[i]?.name_en)
})
const guard = useUnsavedGuard(dirty)

/* dragging by the handle; ↑ ↓ on the handle move the kind too */
const dragFrom = ref<number | null>(null)
const over = ref<number | null>(null)
function onDrop(i: number) {
  if (dragFrom.value !== null) kinds.value = reorder(kinds.value, dragFrom.value, i)
  dragFrom.value = over.value = null
}
function onHandleKey(e: KeyboardEvent, i: number) {
  const to = e.key === 'ArrowUp' ? i - 1 : e.key === 'ArrowDown' ? i + 1 : null
  if (to === null || to < 0 || to >= kinds.value.length) return
  e.preventDefault()
  kinds.value = reorder(kinds.value, i, to)
  requestAnimationFrame(() => document.querySelector<HTMLElement>(`[data-kind-handle="${to}"]`)?.focus())
}
function addKind() {
  const name = newKind.value.trim()
  if (!name) return
  kinds.value.push({ id: null, name_hy: name, name_en: name, parts: 0 })
  newKind.value = ''
}

/** One «Պահպանել»: the section's names, each renamed kind, each new kind, then the order — stopping at the first refusal. */
async function save() {
  const s = chosen.value
  if (!s) return
  addKind()
  saving.value = true
  errors.value = {}
  kindErrors.value = []
  let stage: 'section' | 'kinds' = 'section'
  try {
    if (secHy.value !== s.name_hy || secEn.value !== s.name_en) await send('put', `/warehouse/sections/${s.id}`, { name_hy: secHy.value, name_en: secEn.value })
    stage = 'kinds'
    for (const k of kinds.value) {
      const was = s.kinds.find((x) => x.id === k.id)
      if (was && (was.name_hy !== k.name_hy || was.name_en !== k.name_en)) await send('put', `/warehouse/kinds/${k.id}`, { name_hy: k.name_hy, name_en: k.name_en })
    }
    // a new kind keeps the id the server gave it: a second «Պահպանել» after a refusal never sends it again
    for (const k of kinds.value.filter((x) => x.id === null)) k.id = (await send('post', `/warehouse/sections/${s.id}/kinds`, { name_hy: k.name_hy, name_en: k.name_en })).flash?.id ?? null
    const order = kindsOrder(kinds.value, (chosen.value ?? s).kinds.map((k) => k.id))
    if (order) await send('put', `/warehouse/sections/${s.id}/kinds/order`, { ids: order })
    guard.release()
    editing.value = false
    toasts.show('success', t('wh.kinds.saved'))
  } catch (e) {
    const got = (e ?? {}) as Record<string, string>
    if (stage === 'section') errors.value = got
    else kindErrors.value = Object.values(got)
  } finally {
    saving.value = false
  }
}
function cancel() {
  editing.value = false
}
function go(e: MouseEvent, section: number | null, kind: number | null) {
  if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return
  e.preventDefault()
  emit('pick', section, kind)
}
const kindLabel = (k: { name_hy: string; name_en: string }) => pick(k, en.value)
</script>

<template>
  <div class="card tb-sec-nav">
    <template v-if="!editing">
      <div class="card-header py-2"><h3 class="card-title">{{ t('wh.parts.sections') }}</h3></div>
      <div class="list-group list-group-flush">
        <a
          v-press.tint
          :href="hrefOf(null, null)"
          class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2"
          :class="{ active: section === null }"
          :aria-current="section === null ? 'true' : undefined"
          @click="go($event, null, null)"
        >
          <component :is="AllIcon" :size="18" class="text-secondary" aria-hidden="true" />
          <span class="flex-fill">{{ t('wh.parts.allSections') }}</span>
          <span class="text-secondary tb-num small">{{ all }}</span>
        </a>
        <template v-for="s in sections" :key="s.id">
          <a
            v-press.tint
            :href="hrefOf(s.id, null)"
            class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2"
            :class="{ active: section === s.id && kind === null }"
            :aria-current="section === s.id && kind === null ? 'true' : undefined"
            :aria-expanded="section === s.id"
            @click="go($event, s.id, null)"
          >
            <component :is="sectionIcon(s.name_en)" :size="18" class="text-secondary" aria-hidden="true" />
            <span class="flex-fill">{{ pick(s, en) }}</span>
            <span class="text-secondary tb-num small">{{ count(s) }}</span>
          </a>
          <template v-if="section === s.id">
            <a
              v-for="k in s.kinds"
              :key="k.id"
              v-press.tint
              :href="hrefOf(s.id, k.id)"
              class="list-group-item list-group-item-action d-flex py-2 tb-kind"
              :class="{ active: kind === k.id }"
              :aria-current="kind === k.id ? 'true' : undefined"
              @click="go($event, s.id, k.id)"
            >
              <span class="flex-fill">{{ kindLabel(k) }}</span>
              <span class="text-secondary tb-num">{{ k.parts }}</span>
            </a>
            <div v-if="canEdit" class="list-group-item tb-kind py-2">
              <TButton size="sm" :icon="IconPencil" @click="startEdit">{{ t('wh.parts.editKinds') }}</TButton>
            </div>
          </template>
        </template>
      </div>
    </template>

    <form v-else novalidate @submit.prevent="save">
      <div class="card-header d-block py-2">
        <TInput v-model="secHy" :label="t('wh.kinds.sectionName')" :error="errors.name_hy" />
        <TInput v-model="secEn" :label="t('wh.kinds.sectionNameEn')" :error="errors.name_en" />
      </div>
      <div class="card-body py-2 d-flex flex-column gap-2">
        <div class="form-label m-0">{{ t('wh.kinds.title') }}</div>
        <div
          v-for="(k, i) in kinds"
          :key="k.id ?? `new-${i}`"
          class="d-flex align-items-center gap-1 tb-kind-row"
          :class="{ 'is-dragging': dragFrom === i, 'is-over': over === i && dragFrom !== i }"
          @dragover.prevent="over = i"
          @drop.prevent="onDrop(i)"
        >
          <button
            v-press
            type="button"
            class="btn btn-icon btn-sm btn-quiet tb-hit"
            draggable="true"
            style="cursor: grab"
            :data-kind-handle="i"
            :aria-label="t('wh.kinds.drag', { name: en ? k.name_en : k.name_hy })"
            :title="t('wh.kinds.drag', { name: en ? k.name_en : k.name_hy })"
            @dragstart="dragFrom = i"
            @dragend="dragFrom = over = null"
            @keydown="onHandleKey($event, i)"
          >
            <IconGripVertical :size="16" />
          </button>
          <input v-if="en" v-model="k.name_en" class="form-control form-control-sm" :aria-label="t('wh.kinds.kindName')" />
          <input v-else v-model="k.name_hy" class="form-control form-control-sm" :aria-label="t('wh.kinds.kindName')" />
          <span class="text-secondary tb-num small text-end" style="min-width: 22px">{{ k.parts }}</span>
        </div>
        <div class="d-flex gap-1 mt-1">
          <input v-model="newKind" class="form-control form-control-sm" :placeholder="t('wh.kinds.newKind')" :aria-label="t('wh.kinds.newKind')" @keydown.enter.prevent="addKind" />
          <TButton size="sm" :icon="IconPlus" @click="addKind">{{ t('wh.add') }}</TButton>
        </div>
        <div v-for="(m, i) in kindErrors" :key="i" class="invalid-feedback d-block" role="alert">{{ m }}</div>
      </div>
      <div class="card-footer d-flex gap-2 justify-content-end py-2">
        <TButton size="sm" :disabled="saving" @click="cancel">{{ t('wh.cancel') }}</TButton>
        <TButton size="sm" type="submit" variant="main" :loading="saving">{{ t('wh.save') }}</TButton>
      </div>
    </form>
  </div>
</template>
