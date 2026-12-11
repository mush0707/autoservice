<script setup lang="ts">
/** A section that has no screens yet (service, clients — routes/web.php; the orders have their own since AS-008): its empty state with no action. Not a
 *  list's first-run empty state, so B-STATE-1, -2's «its one action» does not apply; the kit's page /ui, the action it
 *  had, is reached by its address only (D-AS-2). */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head } from '@inertiajs/vue3'
import { IconHourglassEmpty } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TCard, TEmptyState } from '@/ui'

const props = defineProps<{ section: 'service' | 'clients' }>()
const { t } = useI18n()
const name = computed(() => t(`nav.${props.section}`))
</script>

<template>
  <Head :title="name" />
  <PageHeader :title="name" :crumbs="[{ label: t('nav.home'), to: '/' }, { label: name }]" />
  <div class="page-body">
    <div class="container-xl">
      <TCard>
        <TEmptyState :icon="IconHourglassEmpty" :title="t('page.soon')" :text="t('page.soonText', { name })" />
      </TCard>
    </div>
  </div>
</template>
