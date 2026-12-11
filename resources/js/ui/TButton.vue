<script setup lang="ts">
/** G-UX-17 / PX-24: main = filled in the theme's strongest contrast (one per choice); secondary = bordered;
 *  danger = outlined in the danger colour. Never a borderless text button (G-UX-03, B-BUTTON-1).
 *  It presses to 0.97 (v-press, B-PRESS-1); while `loading` it keeps its width, shows its spinner and takes no
 *  second press (B-BUTTON-6, B-BASE-12). */
import type { Component } from 'vue'
import { vPress } from './press'

const props = withDefaults(
  defineProps<{
    /** `attention`: outlined in orange — «needs a look», never a main action (B-REMAIN-1). */
    variant?: 'main' | 'secondary' | 'danger' | 'attention'
    size?: 'sm' | 'md' | 'lg'
    type?: 'button' | 'submit' | 'reset'
    icon?: Component
    loading?: boolean
    disabled?: boolean
    block?: boolean
  }>(),
  { variant: 'secondary', size: 'md', type: 'button' },
)
const cls: Record<string, string> = { main: 'btn-main', secondary: 'btn-quiet', danger: 'btn-outline-danger', attention: 'btn-outline-orange' }
</script>

<template>
  <button
    v-press
    :type="props.type"
    class="btn"
    :class="[cls[props.variant], { 'btn-sm': size === 'sm', 'btn-lg': size === 'lg', 'btn-loading': loading, 'w-100': block }]"
    :disabled="disabled || loading"
    :aria-busy="loading || undefined"
  >
    <component :is="icon" v-if="icon" class="icon" :size="18" stroke-width="1.75" aria-hidden="true" />
    <slot />
  </button>
</template>
