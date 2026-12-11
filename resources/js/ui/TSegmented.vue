<script setup lang="ts">
/** PX-22: a row of choice chips is one track (Tabler's nav-segmented); the chosen one is a raised pill that slides
 *  to the new choice (--motion-base, none with reduced motion — B-TABS-7); the labels never move; counts stay inside
 *  each option; too wide → scrolls in its track. An option presses with a tint (B-PRESS-2). */
import { nextTick, onBeforeUnmount, onMounted, ref, watch, type Component } from 'vue'
import { moveChoice } from './logic/segmented'
import { vPress } from './press'

/** `alert`: the count is a state to act on (the low-stock tab's number) — an amber badge with it, never colour alone. */
export interface SegmentedOption { value: string; label: string; count?: number; icon?: Component; disabled?: boolean; alert?: boolean }

const props = defineProps<{ options: SegmentedOption[]; label: string; size?: 'sm' | 'md' }>()
const model = defineModel<string>({ required: true })

const track = ref<HTMLElement | null>(null)
const pill = ref({ x: 0, w: 0, ready: false })

function measure() {
  const el = track.value?.querySelector<HTMLElement>('.nav-link.active')
  if (!el) {
    pill.value = { x: 0, w: 0, ready: false }
    return
  }
  pill.value = { x: el.offsetLeft, w: el.offsetWidth, ready: true }
}

function choose(v: string) {
  const o = props.options.find((x) => x.value === v)
  if (!o || o.disabled || v === model.value) return
  model.value = v
}

function onKey(e: KeyboardEvent) {
  const next = moveChoice(props.options, model.value, e.key)
  if (next === null) return
  e.preventDefault()
  choose(next)
  void nextTick(() => {
    const btn = track.value?.querySelector<HTMLElement>(`[data-value="${CSS.escape(next)}"]`)
    btn?.focus()
    btn?.scrollIntoView?.({ block: 'nearest', inline: 'nearest' })
  })
}

let ro: ResizeObserver | null = null
onMounted(() => {
  measure()
  if (typeof ResizeObserver !== 'undefined' && track.value) {
    ro = new ResizeObserver(measure)
    ro.observe(track.value)
  }
})
onBeforeUnmount(() => ro?.disconnect())
watch(() => [model.value, props.options], () => void nextTick(measure), { deep: true })
</script>

<template>
  <div ref="track" class="nav nav-segmented tb-seg" :class="{ 'nav-sm': size === 'sm' }" role="radiogroup" :aria-label="label" @keydown="onKey">
    <span
      v-show="pill.ready"
      class="tb-seg-pill"
      aria-hidden="true"
      :style="{ width: `${pill.w}px`, transform: `translateX(${pill.x}px)` }"
    />
    <button
      v-for="o in options"
      v-press.tint
      :key="o.value"
      type="button"
      role="radio"
      class="nav-link"
      :class="{ active: o.value === model }"
      :data-value="o.value"
      :aria-checked="o.value === model"
      :tabindex="o.value === model ? 0 : -1"
      :disabled="o.disabled"
      @click="choose(o.value)"
    >
      <component :is="o.icon" v-if="o.icon" class="nav-link-icon" :size="18" stroke-width="1.75" aria-hidden="true" />
      <span>{{ o.label }}</span>
      <span v-if="o.count !== undefined" :class="o.alert ? 'badge bg-orange text-orange-fg ms-1' : 'tb-seg-count'">{{ o.count }}</span>
    </button>
  </div>
</template>
