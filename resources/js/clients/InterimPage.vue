<script setup lang="ts">
/** The interim page of a Clients / Service / «Ելք» screen (AS-020, AS-021): its header and the props the server gives, as
 *  they are, until AS-022 / AS-023 draw the screen. A notice, not a list's first-run empty state (B-STATE-1, -2 do not apply). */
import { useI18n } from 'vue-i18n'
import { Head } from '@inertiajs/vue3'
import { IconHourglassEmpty } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TCard, TEmptyState } from '@/ui'

defineProps<{ title: string; section: 'clients' | 'service' | 'warehouse'; data: unknown }>()
const { t } = useI18n()
</script>

<template>
  <Head :title="title" />
  <PageHeader :title="title" :crumbs="[{ label: t('nav.home'), to: '/' }, { label: t(`nav.${section}`), to: `/${section}` }, { label: title }]" />
  <div class="page-body">
    <div class="container-xl">
      <TCard>
        <TEmptyState :icon="IconHourglassEmpty" :title="t('page.soon')" :text="t('page.interim')" />
        <pre class="mb-0">{{ JSON.stringify(data, null, 2) }}</pre>
      </TCard>
    </div>
  </div>
</template>
