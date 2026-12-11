<script setup lang="ts">
/**
 * The warehouse page's frame (the approved design, AS-003): the breadcrumb, the title «Պահեստ» and the tab's actions,
 * then its three tabs — Պահեստամասեր · Տեղեր · Քիչ մնացորդ (the count of low parts in amber) — drawn as a segmented track.
 * Each tab is its own URL (B-TABS-3, B-PAGE-1): the pill moves at once, the page opens after the 150 ms pressed state
 * (B-NAV-2, B-PRESS-4); the frame stays, the content fades in (B-PAGE-7, B-TABS-6). The header's main action takes its
 * own full-width row on a phone (B-HEADER-3).
 */
import { computed, ref, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TSegmented, afterPress, type SegmentedOption } from '@/ui'
import { useWh } from './useWh'

export type WhTab = 'parts' | 'places' | 'low'
const props = defineProps<{ tab: WhTab; lowCount: number }>()
const { t } = useWh()

const URLS: Record<WhTab, string> = { parts: '/warehouse', places: '/warehouse/places', low: '/warehouse/low-stock' }
const tabs = computed<SegmentedOption[]>(() => [
  { value: 'parts', label: t('wh.tabs.parts') },
  { value: 'places', label: t('wh.tabs.places') },
  { value: 'low', label: t('wh.tabs.low'), count: props.lowCount > 0 ? props.lowCount : undefined, alert: true },
])
const chosen = ref<string>(props.tab)
watch(() => props.tab, (v) => (chosen.value = v))
watch(chosen, (v) => {
  if (v !== props.tab) afterPress(() => router.visit(URLS[v as WhTab]))
})
</script>

<template>
  <Head :title="t('wh.title')" />
  <PageHeader :title="t('wh.title')" :crumbs="[{ label: t('nav.home'), to: '/' }, { label: t('wh.title') }]">
    <template v-if="$slots.actions" #actions><slot name="actions" /></template>
  </PageHeader>
  <div class="page-body">
    <div class="container-xl">
      <div class="tb-wh-tabs mb-3">
        <TSegmented v-model="chosen" :options="tabs" :label="t('wh.tabs.label')" />
      </div>
      <slot />
    </div>
  </div>
</template>
