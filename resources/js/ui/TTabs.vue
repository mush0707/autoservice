<script setup lang="ts">
/** Tabler's tabs (B-TABS-*); ← → / Home / End move between tabs. The panel is the default slot: its new content fades
 *  in 4 px (--motion-base, never remounted), the old one leaves at once — never a slide between tabs (B-TABS-6). A tab presses with a tint. */
import { nextTick, ref, useId, watch } from 'vue'
import { moveChoice } from './logic/segmented'
import { vPress } from './press'
import { arrive } from './motion'

/** `alert`: a count that needs a look (the requests waiting — B-EXIT-18), in a filled orange badge (AS-023). */
export interface TabItem { key: string; label: string; count?: number; disabled?: boolean; alert?: boolean }
const props = defineProps<{ tabs: TabItem[]; label: string }>()
const model = defineModel<string>({ required: true })
const uid = useId()
const list = ref<HTMLElement | null>(null)
const panel = ref<HTMLElement | null>(null)
// B-TABS-6: the new content arrives (a fade, 4 px) without remounting what the page keeps mounted (B-TABS-4)
watch(model, () => void nextTick(() => arrive(panel.value)))

function onKey(e: KeyboardEvent) {
  if (e.key === 'ArrowUp' || e.key === 'ArrowDown') return
  const next = moveChoice(props.tabs.map((t) => ({ value: t.key, disabled: t.disabled })), model.value, e.key)
  if (next === null) return
  e.preventDefault()
  model.value = next
  void nextTick(() => list.value?.querySelector<HTMLElement>(`[data-key="${CSS.escape(next)}"]`)?.focus())
}
</script>

<template>
  <div>
    <ul ref="list" class="nav nav-tabs" role="tablist" :aria-label="label" @keydown="onKey">
      <li v-for="tab in tabs" :key="tab.key" class="nav-item" role="presentation">
        <button
          :id="`${uid}-tab-${tab.key}`"
          v-press.tint
          type="button"
          role="tab"
          class="nav-link"
          :class="{ active: tab.key === model }"
          :data-key="tab.key"
          :aria-selected="tab.key === model"
          :aria-controls="`${uid}-panel`"
          :tabindex="tab.key === model ? 0 : -1"
          :disabled="tab.disabled"
          @click="model = tab.key"
        >
          {{ tab.label }}
          <span v-if="tab.count !== undefined" class="badge ms-2 tb-num" :class="tab.alert ? 'bg-orange text-orange-fg' : 'bg-secondary-lt'">{{ tab.count }}</span>
        </button>
      </li>
    </ul>
    <div :id="`${uid}-panel`" role="tabpanel" :aria-labelledby="`${uid}-tab-${model}`" class="pt-3">
      <div ref="panel"><slot :active="model" /></div>
    </div>
  </div>
</template>
