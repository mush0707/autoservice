<script setup lang="ts">
/** A bordered icon-only button (G-UX-03, G-UX-16, G-UX-18); its label is its tooltip and aria-label. 44 px on a phone,
 *  a small one keeps an invisible 44 px hit area on touch (G-UX-01, B-ICON-1). It presses like a button (B-PRESS-1). */
import type { Component } from 'vue'
import { vPress } from './press'

withDefaults(
  defineProps<{
    icon: Component
    label: string
    variant?: 'secondary' | 'danger'
    size?: 'sm' | 'md'
    disabled?: boolean
    type?: 'button' | 'submit'
  }>(),
  { variant: 'secondary', size: 'md', type: 'button' },
)
</script>

<template>
  <button
    v-press
    :type="type"
    class="btn btn-icon"
    :class="[variant === 'danger' ? 'btn-outline-danger' : 'btn-quiet', { 'btn-sm tb-hit': size === 'sm' }]"
    :aria-label="label"
    :title="label"
    :disabled="disabled"
  >
    <component :is="icon" :size="size === 'sm' ? 16 : 18" stroke-width="1.75" aria-hidden="true" />
  </button>
</template>
