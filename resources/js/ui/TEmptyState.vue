<script setup lang="ts">
import type { Component } from 'vue'
import { IconInbox } from '@tabler/icons-vue'
defineProps<{ title: string; text?: string; icon?: Component }>()
</script>

<template>
  <div class="empty">
    <div class="empty-icon"><component :is="icon ?? IconInbox" :size="40" stroke-width="1.5" aria-hidden="true" /></div>
    <p class="empty-title">{{ title }}</p>
    <p v-if="text" class="empty-subtitle text-secondary">{{ text }}</p>
    <div v-if="$slots.default" class="empty-action"><slot /></div>
  </div>
</template>
