<script setup lang="ts">
/** Պատվերներ' interim page (AS-008): the server's props dumped as they are, for the owner and the tests — AS-009 draws the
 *  screen to the approved design (D-AS-14). No behaviour of its own (behaviours.md binds the real screen). */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, usePage } from '@inertiajs/vue3'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TCard } from '@/ui'

const { t } = useI18n()
const page = usePage()
const props = computed(() => {
  const { auth: _auth, locale: _locale, errors: _errors, ...own } = page.props as Record<string, unknown>
  return own
})
</script>

<template>
  <Head :title="t('nav.orders')" />
  <PageHeader :title="t('nav.orders')" :crumbs="[{ label: t('nav.home'), to: '/' }, { label: t('nav.orders'), to: '/orders' }]" />
  <div class="page-body">
    <div class="container-xl">
      <TCard>
        <p class="text-secondary">{{ t('orders.interim') }}</p>
        <pre class="mb-0">{{ JSON.stringify(props, null, 2) }}</pre>
      </TCard>
    </div>
  </div>
</template>
