<script setup lang="ts">
/** S8, a work order's page — interim (AS-020): the props as they are until AS-022 draws it. */
import { computed } from 'vue'
import InterimPage from '@/clients/InterimPage.vue'

const props = defineProps<{ workOrder: { number: string }; library: unknown }>()
const title = computed(() => props.workOrder.number)
</script>

<template>
  <InterimPage :title="title" section="service" :data="props" />
</template>
