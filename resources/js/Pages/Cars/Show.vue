<script setup lang="ts">
/** C6, a car's page — interim (AS-020): the props as they are until AS-022 draws it. */
import { computed } from 'vue'
import InterimPage from '@/clients/InterimPage.vue'

const props = defineProps<{ car: { plate: string | null; vin: string | null; make: string; model: string }; owners: unknown; workOrders: unknown; makes: unknown; clientOptions?: unknown }>()
const title = computed(() => props.car.plate ?? props.car.vin ?? `${props.car.make} ${props.car.model}`)
</script>

<template>
  <InterimPage :title="title" section="clients" :data="props" />
</template>
