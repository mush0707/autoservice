<script setup lang="ts">
import { ref, watchEffect } from 'vue'

const props = defineProps<{ label: string; hint?: string; disabled?: boolean; indeterminate?: boolean }>()
const model = defineModel<boolean>({ default: false })
const el = ref<HTMLInputElement | null>(null)
watchEffect(() => {
  if (el.value) el.value.indeterminate = !!props.indeterminate
})
</script>

<template>
  <label class="form-check" :class="{ 'opacity-50': disabled }">
    <input ref="el" v-model="model" class="form-check-input" type="checkbox" :disabled="disabled" />
    <span class="form-check-label">{{ label }}</span>
    <span v-if="hint" class="form-check-description">{{ hint }}</span>
  </label>
</template>
