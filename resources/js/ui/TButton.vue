<script setup lang="ts">
/** G-UX-17 / PX-24: main = filled in the theme's strongest contrast (one per choice); secondary = bordered;
 *  danger = outlined in the danger colour. Never a borderless text button (G-UX-03). */
import type { Component } from 'vue'

const props = withDefaults(
  defineProps<{
    variant?: 'main' | 'secondary' | 'danger'
    size?: 'sm' | 'md' | 'lg'
    type?: 'button' | 'submit' | 'reset'
    icon?: Component
    loading?: boolean
    disabled?: boolean
    block?: boolean
  }>(),
  { variant: 'secondary', size: 'md', type: 'button' },
)
const cls: Record<string, string> = { main: 'btn-main', secondary: 'btn-quiet', danger: 'btn-outline-danger' }
</script>

<template>
  <button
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
