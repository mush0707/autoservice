<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconChevronRight } from '@tabler/icons-vue'
import type { TreeItem } from './TTree.vue'

const props = defineProps<{ node: TreeItem; depth: number; selected: string | null; expanded: Set<string> }>()
const emit = defineEmits<{ select: [id: string]; toggle: [id: string] }>()
const { t } = useI18n()
const hasKids = computed(() => !!props.node.children?.length)
const isOpen = computed(() => props.expanded.has(props.node.id))

function onKey(e: KeyboardEvent) {
  if (e.key === 'ArrowRight' && hasKids.value && !isOpen.value) {
    e.preventDefault()
    emit('toggle', props.node.id)
  } else if (e.key === 'ArrowLeft' && hasKids.value && isOpen.value) {
    e.preventDefault()
    emit('toggle', props.node.id)
  }
}
</script>

<template>
  <li role="none">
    <button
      type="button"
      class="tb-tree-row"
      :class="{ 'is-selected': selected === node.id }"
      role="treeitem"
      :aria-level="depth"
      :aria-selected="selected === node.id"
      :aria-expanded="hasKids ? isOpen : undefined"
      :data-id="node.id"
      @click="emit('select', node.id)"
      @keydown="onKey"
    >
      <span
        v-if="hasKids"
        class="tb-tree-toggle"
        :class="{ 'is-open': isOpen }"
        :title="isOpen ? t('ui.collapse') : t('ui.expand')"
        @click.stop="emit('toggle', node.id)"
      >
        <IconChevronRight :size="16" aria-hidden="true" />
      </span>
      <span v-else class="tb-tree-toggle" aria-hidden="true" />
      <component :is="node.icon" v-if="node.icon" :size="18" stroke-width="1.75" class="text-secondary" aria-hidden="true" />
      <span class="flex-fill text-truncate">{{ node.label }}</span>
      <code v-if="node.code" class="tb-code">{{ node.code }}</code>
      <span v-if="node.count !== undefined" class="badge bg-secondary-lt tb-num">{{ node.count }}</span>
    </button>
    <ul v-if="hasKids && isOpen" class="tb-tree" role="group">
      <TTreeNode
        v-for="c in node.children"
        :key="c.id"
        :node="c"
        :depth="depth + 1"
        :selected="selected"
        :expanded="expanded"
        @select="emit('select', $event)"
        @toggle="emit('toggle', $event)"
      />
    </ul>
  </li>
</template>
