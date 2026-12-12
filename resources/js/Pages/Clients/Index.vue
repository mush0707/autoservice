<script setup lang="ts">
/** C1, the clients' list — interim (AS-020): the props as they are until AS-022 draws it. */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import InterimPage from '@/clients/InterimPage.vue'

const props = defineProps<{ filters: unknown; clients: unknown; makes: unknown }>()
const { t } = useI18n()
const title = computed(() => t('nav.clients'))
</script>

<template>
  <InterimPage :title="title" section="clients" :data="props" />
</template>
