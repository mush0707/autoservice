<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { IconComponents } from '@tabler/icons-vue'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TCard, TButton } from '@/ui'
const { t } = useI18n()
</script>

<template>
  <Head :title="t('nav.home')" />
  <PageHeader :title="t('page.homeTitle')" :crumbs="[{ label: t('app.name') }]" />
  <div class="page-body">
    <div class="container-xl">
      <TCard>
        <p class="mb-3">{{ t('page.homeText') }}</p>
        <TButton variant="main" :icon="IconComponents" @click="router.visit('/ui')">{{ t('page.openKit') }}</TButton>
      </TCard>
    </div>
  </div>
</template>
