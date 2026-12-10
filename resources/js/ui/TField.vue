<script setup lang="ts">
/** The label, the hint and the error line of one field (G-UX-05: the error says what to do). */
defineProps<{ id: string; label?: string; hint?: string; error?: string; required?: boolean }>()
</script>

<template>
  <div class="mb-3">
    <label v-if="label" class="form-label" :class="{ required }" :for="id">{{ label }}</label>
    <slot />
    <div v-if="error" :id="`${id}-err`" class="invalid-feedback d-block">{{ error }}</div>
    <small v-else-if="hint" :id="`${id}-hint`" class="form-hint">{{ hint }}</small>
  </div>
</template>
