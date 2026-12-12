<script setup lang="ts">
/** A car's photo placeholder — the design's drawn silhouette until the real photos come (D-AS-44, M1). */
withDefaults(defineProps<{ stroke?: number }>(), { stroke: 2.5 })
</script>

<template>
  <svg class="carpic" viewBox="0 0 600 220" fill="none" stroke="currentColor" :stroke-width="stroke" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M40 160 C40 130 60 118 100 112 L190 100 C230 66 290 48 360 48 C430 48 470 70 510 100 C545 106 565 120 565 150 L565 165 L500 165 M420 165 L190 165 M110 165 L40 165 Z" />
    <circle cx="150" cy="165" r="38" /><circle cx="150" cy="165" r="16" /><circle cx="460" cy="165" r="38" /><circle cx="460" cy="165" r="16" />
    <path d="M212 100 C245 76 290 64 348 62 L356 100 Z" /><path d="M374 62 C420 64 455 78 486 100 L374 100 Z" />
    <path d="M60 128 h34 M530 118 h28 M300 120 h30" />
  </svg>
</template>
