<script setup lang="ts">
/** A bordered icon-only button (G-UX-03, G-UX-16, G-UX-18); its label is its tooltip and aria-label. 44 px on a phone. */
import type { Component } from 'vue'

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
    :type="type"
    class="btn btn-icon"
    :class="[variant === 'danger' ? 'btn-outline-danger' : 'btn-quiet', { 'btn-sm': size === 'sm' }]"
    :aria-label="label"
    :title="label"
    :disabled="disabled"
  >
    <component :is="icon" :size="size === 'sm' ? 16 : 18" stroke-width="1.75" aria-hidden="true" />
  </button>
</template>
