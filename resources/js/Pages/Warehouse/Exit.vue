<script setup lang="ts">
/** W1–W5, the warehouse's «Ելք» — interim (AS-021): the props as they are until AS-023 draws it. */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import InterimPage from '@/clients/InterimPage.vue'

const props = defineProps<{
  tab: string
  counts: unknown
  requests: unknown
  sales: unknown
  returns: unknown
  writeOffs: unknown
  damaged: unknown
  reasons: unknown
  sale?: unknown
  partPlaces?: unknown
  clientOptions?: unknown
}>()
const { t } = useI18n()
const title = computed(() => t('page.exitTitle'))
</script>

<template>
  <InterimPage :title="title" section="warehouse" :data="props" />
</template>
