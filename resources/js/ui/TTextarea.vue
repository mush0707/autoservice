<script setup lang="ts">
import { useId } from 'vue'
import TField from './TField.vue'

const props = withDefaults(
  defineProps<{ label?: string; hint?: string; error?: string; placeholder?: string; required?: boolean; disabled?: boolean; rows?: number; id?: string }>(),
  { rows: 3 },
)
const model = defineModel<string>({ default: '' })
const uid = props.id ?? useId()
</script>

<template>
  <TField :id="uid" :label="label" :hint="hint" :error="error" :required="required">
    <textarea
      :id="uid"
      v-model="model"
      class="form-control"
      :class="{ 'is-invalid': error }"
      :rows="rows"
      :placeholder="placeholder"
      :required="required"
      :disabled="disabled"
      :aria-invalid="!!error || undefined"
      :aria-describedby="error ? `${uid}-err` : hint ? `${uid}-hint` : undefined"
    />
  </TField>
</template>
