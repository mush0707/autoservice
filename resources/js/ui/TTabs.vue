<script setup lang="ts">
/** Tabler's tabs; ← → move between tabs. The panel is the default slot. */
import { nextTick, ref, useId } from 'vue'
import { moveChoice } from './logic/segmented'

export interface TabItem { key: string; label: string; count?: number; disabled?: boolean }
const props = defineProps<{ tabs: TabItem[]; label: string }>()
const model = defineModel<string>({ required: true })
const uid = useId()
const list = ref<HTMLElement | null>(null)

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
          <span v-if="tab.count !== undefined" class="badge bg-secondary-lt ms-2 tb-num">{{ tab.count }}</span>
        </button>
      </li>
    </ul>
    <div :id="`${uid}-panel`" role="tabpanel" :aria-labelledby="`${uid}-tab-${model}`" class="pt-3">
      <slot :active="model" />
    </div>
  </div>
</template>
