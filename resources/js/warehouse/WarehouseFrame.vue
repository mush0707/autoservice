<script setup lang="ts">
/**
 * The warehouse page's frame (the approved design, AS-003): the breadcrumb, the title «Պահեստ» and the tab's actions,
 * then its tabs — Պահեստամասեր · Տեղեր · Քիչ մնացորդ (the count of low parts in amber) and, for one who answers the
 * requests, «Ելք» with the requests waiting (AS-023, B-EXIT-18) — drawn as a segmented track; a tab shows only to one who
 * holds its page's key.
 * Each tab is its own URL (B-TABS-3, B-PAGE-1): the pill moves at once, the page opens after the 150 ms pressed state
 * (B-NAV-2, B-PRESS-4); the frame stays, the content fades in (B-PAGE-7, B-TABS-6). The header's main action takes its
 * own full-width row on a phone (B-HEADER-3).
 */
import { computed, ref, watch } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import PageHeader from '@/Layouts/PageHeader.vue'
import { TSegmented, afterPress, type SegmentedOption } from '@/ui'
import { useWh } from './useWh'

export type WhTab = 'parts' | 'places' | 'low' | 'exit'
const props = defineProps<{ tab: WhTab; lowCount: number | null; title?: string }>()
const { t, can } = useWh()
const page = usePage()

const URLS: Record<WhTab, string> = { parts: '/warehouse', places: '/warehouse/places', low: '/warehouse/low-stock', exit: '/warehouse/exit' }
const exitN = computed(() => (page.props.exitRequests as number | null | undefined) ?? 0)
const tabs = computed<SegmentedOption[]>(() => [
  ...(can('warehouse.view')
    ? [
        { value: 'parts', label: t('wh.tabs.parts') },
        { value: 'places', label: t('wh.tabs.places') },
        { value: 'low', label: t('wh.tabs.low'), count: (props.lowCount ?? 0) > 0 ? (props.lowCount ?? 0) : undefined, alert: true },
      ]
    : []),
  ...(can('warehouse.exit') ? [{ value: 'exit', label: t('ex.title'), count: exitN.value > 0 ? exitN.value : undefined, alert: true }] : []),
])
const chosen = ref<string>(props.tab)
watch(() => props.tab, (v) => (chosen.value = v))
watch(chosen, (v) => {
  if (v !== props.tab) afterPress(() => router.visit(URLS[v as WhTab]))
})
</script>

<template>
  <Head :title="title ?? t('wh.title')" />
  <PageHeader :title="t('wh.title')" :crumbs="[{ label: t('nav.home'), to: '/admin' }, { label: t('wh.title') }]">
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
