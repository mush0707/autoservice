<script setup lang="ts">
/** S1, the work orders' list — interim (AS-020): the props as they are until AS-022 draws it. */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import InterimPage from '@/clients/InterimPage.vue'

const props = defineProps<{ filters: unknown; workOrders: unknown; statuses: unknown; library: unknown; makes: unknown; clientOptions?: unknown }>()
const { t } = useI18n()
const title = computed(() => t('nav.service'))
</script>

<template>
  <InterimPage :title="title" section="service" :data="props" />
</template>
