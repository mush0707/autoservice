<script setup lang="ts">
/**
 * A line's price in whole drams, edited in its row (S3, S4 — B-WORK-20, B-WORK-5, -8): digits only (B-FIELD-8 — the refusal is the
 * field's border, the server's words under it on a refusal), «֏» a fixed suffix; it commits when the person leaves it or
 * presses Enter and the value changed (`commit`), never per key. `error`: the server's refusal (G-UX-05).
 */
import { ref, watch } from 'vue'
import { vDigits } from '@/ui'

const props = defineProps<{ value: number; label: string; error?: string; small?: boolean }>()
const emit = defineEmits<{ commit: [price: number] }>()
const text = ref(String(props.value))
watch(() => props.value, (v) => (text.value = String(v)))
function commit() {
  const n = text.value.replace(/\D/g, '')
  if (n === '') {
    text.value = String(props.value)
    return
  }
  if (Number(n) !== props.value) emit('commit', Number(n))
}
</script>

<template>
  <div>
    <div class="input-group flex-nowrap tb-price-in ms-auto" :class="{ 'input-group-sm': small }">
      <input
        v-model="text"
        v-digits
        class="form-control tb-num text-end"
        :class="{ 'is-invalid': error }"
        inputmode="numeric"
        :aria-label="label"
        :aria-invalid="!!error || undefined"
        @blur="commit"
        @keydown.enter.prevent="($event.target as HTMLInputElement).blur()"
      />
      <span class="input-group-text">֏</span>
    </div>
    <div v-if="error" class="invalid-feedback d-block text-end" role="alert">{{ error }}</div>
  </div>
</template>
