<script setup lang="ts">
/** PX-20: the chip reads the chosen value in place of its name (several → the first + «+N»), with the «on» look;
 *  the name stays in the tooltip and aria-label. G-UX-17: a disclosure is a quiet bordered button with its chevron. */
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconCheck, IconChevronDown } from '@tabler/icons-vue'
import { filterLabel, toggleValue } from './logic/filter'
import { useOutside } from './useOutside'

export interface FilterChoice { value: string; label: string; count?: number }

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
function clear() {
  model.value = []
  open.value = false
}
</script>

<template>
  <div ref="root" class="dropdown d-inline-block position-relative">
    <button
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
      <IconChevronDown :size="16" class="ms-1" aria-hidden="true" />
    </button>
    <div v-if="open" class="dropdown-menu tb-pop show" :class="{ 'end-0': align === 'end' }" role="listbox" :aria-multiselectable="multiple || undefined" :aria-label="name">
      <button
        v-for="o in options"
        :key="o.value"
        type="button"
        role="option"
        class="dropdown-item d-flex align-items-center gap-2"
        :aria-selected="model.includes(o.value)"
        @click="pick(o.value)"
      >
        <span style="width: 16px" class="d-inline-flex"><IconCheck v-if="model.includes(o.value)" :size="16" /></span>
        <span class="flex-fill">{{ o.label }}</span>
        <span v-if="o.count !== undefined" class="text-secondary tb-num">{{ o.count }}</span>
      </button>
      <template v-if="model.length">
        <div class="dropdown-divider" />
        <button type="button" class="dropdown-item text-secondary" @click="clear">{{ t('ui.clear') }}</button>
      </template>
    </div>
  </div>
</template>
