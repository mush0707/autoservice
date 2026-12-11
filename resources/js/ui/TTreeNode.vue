<script setup lang="ts">
/**
 * One node of TTree. Expanding and choosing are two controls (B-TREE-1, -2): the bordered chevron opens / closes the
 * branch and never chooses; the label chooses (or opens the node's page). The chevron turns 90° in --motion-base; a
 * small branch (≤ 8 children) fades into its final space, a larger one appears at once — never a height animation
 * (B-TREE-10…12). The label presses with a tint (B-PRESS-2).
 */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconChevronRight } from '@tabler/icons-vue'
import type { TreeItem } from './TTree.vue'
import { vPress } from './press'

const props = defineProps<{ node: TreeItem; depth: number; selected: string | null; expanded: Set<string> }>()
const emit = defineEmits<{ select: [id: string]; toggle: [id: string] }>()
const { t } = useI18n()
const hasKids = computed(() => !!props.node.children?.length)
const isOpen = computed(() => props.expanded.has(props.node.id))
/** B-TREE-11: only a small branch fades in. */
const SMALL_BRANCH = 8
const branchName = computed(() => ((props.node.children?.length ?? 0) <= SMALL_BRANCH ? 'tb-branch' : 'tb-none'))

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
    <div class="tb-tree-line">
      <button
        v-if="hasKids"
        v-press
        type="button"
        class="tb-tree-toggle tb-hit"
        :class="{ 'is-open': isOpen }"
        tabindex="-1"
        :aria-label="isOpen ? t('ui.collapse') : t('ui.expand')"
        :title="isOpen ? t('ui.collapse') : t('ui.expand')"
        @click="emit('toggle', node.id)"
      >
        <IconChevronRight :size="16" aria-hidden="true" />
      </button>
      <span v-else class="tb-tree-toggle is-leaf" aria-hidden="true" />
      <button
        v-press.tint
        type="button"
        class="tb-tree-row"
        :class="{ 'is-selected': selected === node.id, 'text-secondary': node.muted }"
        role="treeitem"
        :aria-level="depth"
        :aria-selected="selected === node.id"
        :aria-expanded="hasKids ? isOpen : undefined"
        :data-id="node.id"
        @click="emit('select', node.id)"
        @keydown="onKey"
      >
        <component :is="node.icon" v-if="node.icon" :size="18" stroke-width="1.75" class="text-secondary" aria-hidden="true" />
        <span class="flex-fill text-truncate">{{ node.label }}</span>
        <code v-if="node.code" class="tb-code">{{ node.code }}</code>
        <span v-if="node.meta" class="small text-secondary text-nowrap tb-num">{{ node.meta }}</span>
        <span v-else-if="node.count !== undefined" class="badge bg-secondary-lt tb-num">{{ node.count }}</span>
      </button>
    </div>
    <Transition :name="branchName">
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
    </Transition>
  </li>
</template>
