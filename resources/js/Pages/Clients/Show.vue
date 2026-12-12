<script setup lang="ts">
/** C3, a client's page — interim (AS-020): the props as they are until AS-022 draws it. */
import { computed } from 'vue'
import InterimPage from '@/clients/InterimPage.vue'

const props = defineProps<{ client: { name: string }; cars: unknown; workOrders: unknown; makes: unknown }>()
const title = computed(() => props.client.name)
</script>

<template>
  <InterimPage :title="title" section="clients" :data="props" />
</template>
