<script setup lang="ts">
/** One surface (PX-18): a header, the body, a footer. `flush` lets a table or a list run edge to edge. */
defineProps<{ title?: string; subtitle?: string; flush?: boolean }>()
</script>

<template>
  <div class="card">
    <div v-if="title || $slots.actions" class="card-header">
      <div>
        <h3 v-if="title" class="card-title">{{ title }}</h3>
        <div v-if="subtitle" class="card-subtitle">{{ subtitle }}</div>
      </div>
      <div v-if="$slots.actions" class="card-actions"><slot name="actions" /></div>
    </div>
    <slot v-if="flush" />
    <div v-else class="card-body"><slot /></div>
    <div v-if="$slots.footer" class="card-footer"><slot name="footer" /></div>
  </div>
</template>
