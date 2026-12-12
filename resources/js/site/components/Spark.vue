<script setup lang="ts">
/** The END star without letters for the small places — launcher 64, chat header 40, avatar 28 px (correction 8, D-AS-52). */
withDefaults(defineProps<{ size?: number; err?: boolean }>(), { size: 28, err: false })
</script>

<template>
  <span class="spark" :class="{ err }" :style="{ '--ss': `${size}px` }" aria-hidden="true" />
</template>
