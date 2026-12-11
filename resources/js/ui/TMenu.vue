<script setup lang="ts">
/** A row's action menu: a bordered «⋯» button (G-UX-03), apart from the row's own press (G-UX-08);
 *  a destructive item in the danger colour. It drops 4 px with a fade (B-ROWACT-10); the first item takes the focus,
 *  ↑ ↓ move, Escape / an outside press / a pick close it (B-ROWACT-6, -8); a pick closes the menu before its window opens
 *  (B-ROWACT-7). */
import { nextTick, ref, type Component } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconDots } from '@tabler/icons-vue'
import { useOutside } from './useOutside'
import { vPress } from './press'

export interface MenuAction { key: string; label: string; icon?: Component; danger?: boolean; disabled?: boolean }
defineProps<{ actions: MenuAction[]; label?: string }>()
const emit = defineEmits<{ select: [key: string] }>()
const { t } = useI18n()
const open = ref(false)
const root = ref<HTMLElement | null>(null)
useOutside(root, open, () => (open.value = false))

async function toggle() {
  open.value = !open.value
  if (open.value) {
    await nextTick()
    root.value?.querySelector<HTMLElement>('.dropdown-item:not(:disabled)')?.focus()
  }
}
function pick(key: string) {
  open.value = false
  emit('select', key)
}
function onKey(e: KeyboardEvent) {
  if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return
  e.preventDefault()
  const items = [...(root.value?.querySelectorAll<HTMLElement>('.dropdown-item:not(:disabled)') ?? [])]
  const i = items.indexOf(document.activeElement as HTMLElement)
  items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus()
}
</script>

<template>
  <div ref="root" class="dropdown position-relative d-inline-block" @click.stop @keydown="onKey">
    <button
      v-press
      type="button"
      class="btn btn-icon btn-sm btn-quiet tb-hit"
      :aria-label="label ?? t('ui.actions')"
      :title="label ?? t('ui.actions')"
      :aria-expanded="open"
      aria-haspopup="menu"
      @click="toggle"
    >
      <IconDots :size="16" />
    </button>
    <Transition name="tb-pop">
      <div v-if="open" class="dropdown-menu dropdown-menu-end show tb-pop end-0" style="min-width: 12rem" role="menu">
        <button
          v-for="a in actions"
          v-press.tint
          :key="a.key"
          type="button"
          role="menuitem"
          class="dropdown-item"
          :class="{ 'text-danger': a.danger }"
          :disabled="a.disabled"
          @click="pick(a.key)"
        >
          <component :is="a.icon" v-if="a.icon" class="dropdown-item-icon" :size="16" aria-hidden="true" />
          {{ a.label }}
        </button>
      </div>
    </Transition>
  </div>
</template>
