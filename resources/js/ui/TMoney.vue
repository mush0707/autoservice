<script setup lang="ts">
/** «12 500 ֏» with tabular figures. */
import { computed } from 'vue'
import { formatMoney } from './logic/money'
const props = withDefaults(defineProps<{ amount: number | string | null; decimals?: number }>(), { decimals: 0 })
const text = computed(() => formatMoney(props.amount, props.decimals))
</script>

<template>
  <span class="tb-money">{{ text }}</span>
</template>
