<script setup lang="ts">
/** PX-20: the chip reads the chosen value in place of its name (several → the first + «+N»), with the «on» look;
 *  the name stays in the tooltip and aria-label. G-UX-17: a disclosure is a quiet bordered button with its chevron.
 *  It opens 4 px down with a fade (--motion-fast) and its chevron turns (B-FILTER-4, B-MOTION-5); a single choice commits and
 *  closes, a multiple one stays open (B-FILTER-11); Escape / an outside press close it, focus back on the chip. */
import { computed, nextTick, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconCheck, IconChevronDown } from '@tabler/icons-vue'
import { filterLabel, toggleValue } from './logic/filter'
import { useOutside } from './useOutside'
import { vPress } from './press'
import TBadge, { type BadgeTone } from './TBadge.vue'

export interface FilterChoice { value: string; label: string; count?: number; tone?: BadgeTone }

const props = defineProps<{ name: string; options: FilterChoice[]; multiple?: boolean; align?: 'start' | 'end' }>()
const model = defineModel<string[]>({ default: () => [] })
const { t } = useI18n()

const open = ref(false)
const root = ref<HTMLElement | null>(null)
useOutside(root, open, () => (open.value = false))

const chosenLabels = computed(() => props.options.filter((o) => model.value.includes(o.value)).map((o) => o.label))
const lbl = computed(() => filterLabel(props.name, chosenLabels.value))

function pick(v: string) {
  if (props.multiple) {
    model.value = toggleValue(model.value, v, props.options.map((o) => o.value))
  } else {
    model.value = model.value[0] === v ? [] : [v]
    open.value = false
  }
}
// B-FILTER-13: on open the focus goes to the chosen option (or the first); ↑ ↓ move between options.
watch(open, async (o) => {
  if (!o) return
  await nextTick()
  const items = root.value?.querySelectorAll<HTMLElement>('[role=option]')
  ;(root.value?.querySelector<HTMLElement>('[role=option][aria-selected=true]') ?? items?.[0])?.focus()
})
function onKey(e: KeyboardEvent) {
  if (!open.value || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return
  e.preventDefault()
  const items = [...(root.value?.querySelectorAll<HTMLElement>('.tb-pop .dropdown-item') ?? [])]
  const i = items.indexOf(document.activeElement as HTMLElement)
  items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus()
}
function clear() {
  model.value = []
  open.value = false
}
</script>

<template>
  <div ref="root" class="dropdown d-inline-block position-relative" @keydown="onKey">
    <button
      v-press
      type="button"
      class="btn btn-quiet tb-filter"
      :class="{ 'is-on': lbl.on }"
      :title="lbl.aria"
      :aria-label="lbl.aria"
      :aria-expanded="open"
      aria-haspopup="listbox"
      @click="open = !open"
    >
      <span class="text-truncate" style="max-width: 16rem">{{ lbl.text }}</span>
      <span v-if="lbl.more" class="tb-filter-more">{{ lbl.more }}</span>
      <IconChevronDown :size="16" class="ms-1 tb-chevron" :class="{ 'is-open': open }" aria-hidden="true" />
    </button>
    <Transition name="tb-pop">
      <div v-if="open" class="dropdown-menu tb-pop show" :class="{ 'end-0': align === 'end' }" role="listbox" :aria-multiselectable="multiple || undefined" :aria-label="name">
        <button
          v-for="o in options"
          v-press.tint
          :key="o.value"
          type="button"
          role="option"
          class="dropdown-item d-flex align-items-center gap-2"
          :aria-selected="model.includes(o.value)"
          @click="pick(o.value)"
        >
          <span style="width: 16px" class="d-inline-flex"><IconCheck v-if="model.includes(o.value)" :size="16" /></span>
          <span class="flex-fill"><TBadge v-if="o.tone" :tone="o.tone">{{ o.label }}</TBadge><template v-else>{{ o.label }}</template></span>
          <span v-if="o.count !== undefined" class="text-secondary tb-num">{{ o.count }}</span>
        </button>
        <template v-if="model.length">
          <div class="dropdown-divider" />
          <button type="button" class="dropdown-item text-secondary" @click="clear">{{ t('ui.clear') }}</button>
        </template>
      </div>
    </Transition>
  </div>
</template>
