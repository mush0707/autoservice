<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Head } from '@inertiajs/vue3'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TCard } from '@/ui'
const { t } = useI18n()
</script>

<template>
  <Head :title="t('nav.home')" />
  <PageHeader :title="t('page.homeTitle')" :crumbs="[{ label: t('app.name') }]" />
  <div class="page-body">
    <div class="container-xl">
      <TCard>
        <p class="mb-0">{{ t('page.homeText') }}</p>
      </TCard>
    </div>
  </div>
</template>
