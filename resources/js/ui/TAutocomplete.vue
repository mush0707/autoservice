<script setup lang="ts">
/** An async search field: debounced, stale answers dropped, a keyboard cursor (↑ ↓ Enter Esc), and the
 *  «+ Ավելացնել նոր …» row when the typed text is not found (emits `create`); `createLabel` names that row by the thing
 *  it makes («+ Նոր պահեստամաս «…»» — B-AUTO-11). An item with `disabled` is greyed with its reason and never picked; its
 *  `action` (the way to fix it) runs on a press or Enter and emits `action` (B-AUTO-12). An empty field's answer stands
 *  under `emptyHeading` («Վերջինները» — the part search's 10 latest, D-AS-27); «Ոչինչ չի գտնվել» only after a typed query
 *  found nothing, and an empty field with nothing to offer draws no list (B-AUTO-2). */
import { computed, onBeforeUnmount, ref, toRef, useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconSearch, IconX } from '@tabler/icons-vue'
import { useAutocomplete, type AcItem, type AcSource } from './logic/autocomplete'
import { useOutside } from './useOutside'
import TField from './TField.vue'
import { AUTOCOMPLETE_DEBOUNCE } from './motion'

const props = withDefaults(
  defineProps<{
    source: AcSource
    label?: string
    hint?: string
    error?: string
    placeholder?: string
    required?: boolean
    /** Offer «+ Ավելացնել նոր «text»» when the text is not found; pressing it emits `create`. */
    canCreate?: boolean
    /** The create row's words for the typed text (B-AUTO-11); «+ Ավելացնել նոր «…»» when not given. */
    createLabel?: (q: string) => string
    debounceMs?: number
    minChars?: number
    /** The small heading over what an empty field offers, so it is not read as a search result (B-AUTO-2). */
    emptyHeading?: string
    id?: string
  }>(),
  { canCreate: false, debounceMs: AUTOCOMPLETE_DEBOUNCE, minChars: 0 },
)
const model = defineModel<AcItem | null>({ default: null })
const emit = defineEmits<{ create: [label: string]; action: [item: AcItem] }>()
const { t } = useI18n()
const uid = props.id ?? useId()

const ac = useAutocomplete({ source: props.source, canCreate: toRef(props, 'canCreate'), debounceMs: props.debounceMs, minChars: props.minChars })
const text = ref(model.value?.label ?? '')
watch(model, (m) => {
  text.value = m?.label ?? ''
})

const root = ref<HTMLElement | null>(null)
// the layer stands only while the list is drawn: an empty field with nothing to offer leaves Escape to its window (B-AUTO-2)
useOutside(root, ac.shown, () => {
  ac.close()
  text.value = model.value?.label ?? ''
})

function onInput(e: Event) {
  text.value = (e.target as HTMLInputElement).value
  ac.search(text.value)
}
function onFocus() {
  if (!ac.shown.value) ac.search(model.value ? '' : text.value)
}
function pickItem(item: AcItem) {
  if (item.disabled) {
    // B-AUTO-12: never picked; its way to be fixed, if it has one, closes the list and is the parent's
    if (!item.action) return
    ac.close()
    emit('action', item)
    return
  }
  model.value = item
  text.value = item.label
  ac.close()
}
function pickCreate() {
  const label = ac.query.value.trim()
  ac.close()
  emit('create', label)
}
function onKey(e: KeyboardEvent) {
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    e.preventDefault()
    ac.move(e.key === 'ArrowDown' ? 1 : -1)
  } else if (e.key === 'Enter') {
    const c = ac.current()
    if (!c) return
    e.preventDefault()
    if (c.kind === 'item') pickItem(c.item)
    else pickCreate()
  } else if (e.key === 'Escape' && ac.shown.value) {
    e.preventDefault()
    ac.close()
    text.value = model.value?.label ?? ''
  }
}
function clear() {
  model.value = null
  text.value = ''
  ac.search('')
}
const activeId = computed(() => (ac.shown.value && ac.cursor.value >= 0 ? `${uid}-opt-${ac.cursor.value}` : undefined))
onBeforeUnmount(ac.dispose)
defineExpose({ ac })
</script>

<template>
  <TField :id="uid" :label="label" :hint="hint" :error="error" :required="required">
    <div ref="root" class="position-relative">
      <div class="input-icon">
        <span class="input-icon-addon"><IconSearch :size="18" stroke-width="1.75" /></span>
        <input
          :id="uid"
          :value="text"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': error, 'pe-5': model }"
          role="combobox"
          autocomplete="off"
          aria-autocomplete="list"
          :aria-expanded="ac.shown.value"
          :aria-controls="`${uid}-list`"
          :aria-activedescendant="activeId"
          :aria-invalid="!!error || undefined"
          :placeholder="placeholder"
          @input="onInput"
          @focus="onFocus"
          @keydown="onKey"
        />
        <button
          v-if="model"
          type="button"
          class="btn btn-icon btn-sm btn-quiet position-absolute top-50 translate-middle-y tb-field-x"
          :aria-label="t('ui.clear')"
          :title="t('ui.clear')"
          @click="clear"
        >
          <IconX :size="14" />
        </button>
      </div>
      <Transition name="tb-pop">
        <div v-if="ac.shown.value" :id="`${uid}-list`" class="dropdown-menu tb-pop show" role="listbox" :aria-label="ac.offered.value ? emptyHeading : undefined">
          <div v-if="ac.loading.value" class="dropdown-item text-secondary" aria-live="polite">{{ t('ui.loading') }}</div>
          <div v-else-if="ac.error.value" class="dropdown-item text-danger">{{ t('ui.loadError') }}</div>
          <template v-else>
            <div v-if="emptyHeading && ac.offered.value" class="dropdown-header" role="presentation">{{ emptyHeading }}</div>
            <button
              v-for="(it, i) in ac.items.value"
              :id="`${uid}-opt-${i}`"
              :key="it.value"
              type="button"
              role="option"
              tabindex="-1"
              class="dropdown-item d-flex flex-column align-items-start"
              :class="{ 'is-cursor': ac.cursor.value === i, active: model?.value === it.value, 'tb-ac-off': it.disabled }"
              :aria-selected="ac.cursor.value === i"
              :aria-disabled="it.disabled ? true : undefined"
              @mousedown.prevent
              @mouseenter="ac.cursor.value = i"
              @click="pickItem(it)"
            >
              <!-- `item`: a page draws a found row its own way (the order's part search: the code, «Կոդ չկա», the models — B-AUTO-13) -->
              <slot name="item" :item="it">
                <span class="tb-ac-label">{{ it.label }}</span>
                <small v-if="it.hint" class="text-secondary">{{ it.hint }}</small>
                <small v-if="it.disabled" class="d-flex flex-wrap align-items-center gap-2 mt-1">
                  <span class="badge bg-orange-lt">{{ it.disabled }}</span>
                  <span v-if="it.action" class="text-primary text-decoration-underline">{{ it.action }}</span>
                </small>
              </slot>
            </button>
            <div v-if="ac.nothingFound.value" class="dropdown-item text-secondary">{{ t('ui.nothingFound') }}</div>
            <button
              v-if="ac.createRow.value"
              :id="`${uid}-opt-${ac.items.value.length}`"
              type="button"
              role="option"
              tabindex="-1"
              class="dropdown-item tb-create d-flex align-items-center gap-2"
              :class="{ 'is-cursor': ac.cursor.value === ac.items.value.length }"
              :aria-selected="ac.cursor.value === ac.items.value.length"
              @mousedown.prevent
              @mouseenter="ac.cursor.value = ac.items.value.length"
              @click="pickCreate"
            >
              {{ createLabel ? createLabel(ac.query.value.trim()) : t('ui.addNew', { q: ac.query.value.trim() }) }}
            </button>
          </template>
        </div>
      </Transition>
    </div>
  </TField>
</template>
