<script setup lang="ts">
/**
 * A tree for rows → racks → cells (B-TREE-*, B-PLACES-*): each node with its count (and a code in mono).
 * Keyboard: ↑ ↓ move between the visible nodes, → opens / ← closes, Home / End, Enter chooses (B-TREE-5); closing a
 * branch that holds the focus brings it to the parent (B-TREE-6). `storageKey` remembers the open branches in this
 * browser (B-PLACES-5); unknown ids are ignored.
 */
import { nextTick, ref, watch, type Component } from 'vue'
import TTreeNode from './TTreeNode.vue'

/** `meta`: the count with its word («4 մաս», «դատարկ» — B-PLACES-2), drawn in place of the bare `count`; `muted`: a switched-off place. */
export interface TreeItem { id: string; label: string; count?: number; meta?: string; muted?: boolean; code?: string; icon?: Component; children?: TreeItem[] }

const props = defineProps<{ nodes: TreeItem[]; label: string; defaultExpanded?: string[]; storageKey?: string }>()
const selected = defineModel<string | null>({ default: null })
const root = ref<HTMLElement | null>(null)

function load(): Set<string> {
  if (props.storageKey) {
    try {
      const raw = localStorage.getItem(`tb.tree.${props.storageKey}`)
      if (raw) return new Set(JSON.parse(raw) as string[])
    } catch {
      /* storage may be off: the tree still works */
    }
  }
  return new Set(props.defaultExpanded ?? [])
}
const expanded = ref(load())
watch(expanded, (s) => {
  if (!props.storageKey) return
  try {
    localStorage.setItem(`tb.tree.${props.storageKey}`, JSON.stringify([...s]))
  } catch {
    /* ignore */
  }
})

/** The parent's id of `id`, or null at the top. */
function parentOf(id: string, ns: TreeItem[] = props.nodes, parent: string | null = null): string | null | undefined {
  for (const n of ns) {
    if (n.id === id) return parent
    const p = n.children ? parentOf(id, n.children, n.id) : undefined
    if (p !== undefined) return p
  }
  return undefined
}

function toggle(id: string) {
  const s = new Set(expanded.value)
  const closing = s.has(id)
  if (closing) s.delete(id)
  else s.add(id)
  expanded.value = s
  if (closing) {
    // B-TREE-6: the focus inside a closed branch goes to its parent
    const active = document.activeElement as HTMLElement | null
    const own = root.value?.querySelector<HTMLElement>(`[data-id="${CSS.escape(id)}"]`)
    if (active && own && active !== own && own.closest('li')?.contains(active)) void nextTick(() => own.focus())
  }
}
function expandAll(on: boolean) {
  const all = new Set<string>()
  const walk = (ns: TreeItem[]) => ns.forEach((n) => n.children?.length && (all.add(n.id), walk(n.children)))
  if (on) walk(props.nodes)
  expanded.value = all
}
function onKey(e: KeyboardEvent) {
  if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(e.key)) {
    if (e.key === 'ArrowLeft') {
      const id = (document.activeElement as HTMLElement | null)?.dataset.id
      const node = id ? findNode(id) : null
      // ← on a closed node (or a leaf) goes to its parent
      if (id && node && !(node.children?.length && expanded.value.has(id))) {
        const p = parentOf(id)
        if (p) {
          e.preventDefault()
          root.value?.querySelector<HTMLElement>(`[data-id="${CSS.escape(p)}"]`)?.focus()
        }
      }
    }
    return
  }
  const items = [...(root.value?.querySelectorAll<HTMLElement>('[role=treeitem]') ?? [])]
  if (!items.length) return
  e.preventDefault()
  const i = items.indexOf(document.activeElement as HTMLElement)
  const next = e.key === 'Home' ? 0 : e.key === 'End' ? items.length - 1 : Math.min(items.length - 1, Math.max(0, i + (e.key === 'ArrowDown' ? 1 : -1)))
  items[next]?.focus()
}
function findNode(id: string, ns: TreeItem[] = props.nodes): TreeItem | null {
  for (const n of ns) {
    if (n.id === id) return n
    const f = n.children ? findNode(id, n.children) : null
    if (f) return f
  }
  return null
}
/** Opens the branches above `id` (a place reached by a link or found by its code — B-PLACES-3, -9); its own branch stays as it is. */
function reveal(id: string) {
  const s = new Set(expanded.value)
  for (let p = parentOf(id); p; p = parentOf(p)) s.add(p)
  expanded.value = s
}
defineExpose({ expandAll, toggle, reveal })
</script>

<template>
  <ul ref="root" class="tb-tree" role="tree" :aria-label="label" @keydown="onKey">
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
