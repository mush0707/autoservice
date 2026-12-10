<script setup lang="ts">
/** A tree for rows → racks → cells: each node with its count (and a code in mono); ← → close / open, Enter chooses. */
import { ref, type Component } from 'vue'
import TTreeNode from './TTreeNode.vue'

export interface TreeItem { id: string; label: string; count?: number; code?: string; icon?: Component; children?: TreeItem[] }

const props = defineProps<{ nodes: TreeItem[]; label: string; defaultExpanded?: string[] }>()
const selected = defineModel<string | null>({ default: null })
const expanded = ref(new Set(props.defaultExpanded ?? []))

function toggle(id: string) {
  const s = new Set(expanded.value)
  if (s.has(id)) s.delete(id)
  else s.add(id)
  expanded.value = s
}
function expandAll(on: boolean) {
  const all = new Set<string>()
  const walk = (ns: TreeItem[]) => ns.forEach((n) => n.children?.length && (all.add(n.id), walk(n.children)))
  if (on) walk(props.nodes)
  expanded.value = all
}
defineExpose({ expandAll, toggle })
</script>

<template>
  <ul class="tb-tree" role="tree" :aria-label="label">
    <TTreeNode
      v-for="n in nodes"
      :key="n.id"
      :node="n"
      :depth="1"
      :selected="selected"
      :expanded="expanded"
      @select="selected = $event"
      @toggle="toggle"
    />
  </ul>
</template>
