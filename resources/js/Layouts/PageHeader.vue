<script setup lang="ts">
/** Tabler's page header: the breadcrumb, the title (with its state beside it — the slot `badge`), an optional line under
 *  it (`sub`), the actions (B-HEADER-1). `mono`: a title that is a number or a code (an order's «P-0007» — AS-009). */
import { Link } from '@inertiajs/vue3'
export interface Crumb { label: string; to?: string }
defineProps<{ title: string; crumbs?: Crumb[]; sub?: string; mono?: boolean }>()
</script>

<template>
  <div class="page-header d-print-none">
    <div class="container-xl">
      <div class="row g-2 align-items-center">
        <div class="col">
          <ol v-if="crumbs?.length" class="breadcrumb breadcrumb-arrows mb-1" aria-label="breadcrumb">
            <li v-for="(c, i) in crumbs" :key="i" class="breadcrumb-item" :class="{ active: !c.to }" :aria-current="!c.to ? 'page' : undefined">
              <Link v-if="c.to" :href="c.to">{{ c.label }}</Link>
              <template v-else>{{ c.label }}</template>
            </li>
          </ol>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <h2 class="page-title" :class="{ 'font-monospace': mono }">{{ title }}</h2>
            <slot name="badge" />
          </div>
          <div v-if="sub" class="text-secondary mt-1">{{ sub }}</div>
        </div>
        <div v-if="$slots.actions" class="col-auto ms-auto d-print-none">
          <div class="btn-list"><slot name="actions" /></div>
        </div>
      </div>
    </div>
  </div>
</template>
