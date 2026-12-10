<script setup lang="ts">
/** Tabler's page header: the breadcrumb, the title, the actions. */
import { Link } from '@inertiajs/vue3'
export interface Crumb { label: string; to?: string }
defineProps<{ title: string; crumbs?: Crumb[] }>()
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
          <h2 class="page-title">{{ title }}</h2>
        </div>
        <div v-if="$slots.actions" class="col-auto ms-auto d-print-none">
          <div class="btn-list"><slot name="actions" /></div>
        </div>
      </div>
    </div>
  </div>
</template>
