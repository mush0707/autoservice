<script setup lang="ts">
/** A section that has no screens yet (warehouse, orders, service, clients): the shell and the kit only (TR-699). */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { IconComponents, IconHourglassEmpty } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TButton, TCard, TEmptyState } from '@/ui'

const props = defineProps<{ section: 'warehouse' | 'orders' | 'service' | 'clients' }>()
const { t } = useI18n()
const name = computed(() => t(`nav.${props.section}`))
</script>

<template>
  <Head :title="name" />
  <PageHeader :title="name" :crumbs="[{ label: t('nav.home'), to: '/' }, { label: name }]" />
  <div class="page-body">
    <div class="container-xl">
      <TCard>
        <TEmptyState :icon="IconHourglassEmpty" :title="t('page.soon')" :text="t('page.soonText', { name })">
          <TButton :icon="IconComponents" @click="router.visit('/ui')">{{ t('page.openKit') }}</TButton>
        </TEmptyState>
      </TCard>
    </div>
  </div>
</template>
