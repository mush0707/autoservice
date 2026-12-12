<script setup lang="ts">
import { TRAIL_BACK, TRAIL_FRONT } from './emblemTrails'
import MMark from './MMark.vue'

/**
 * The assistant's emblem on the home page (D-PX-998, D-AS-52): the cold star; with `play`, the 2 200 ms entrance — the red
 * trail orbits once (behind, then in front), spirals into the centre, the cyan edges shine with it, the core heats red, the
 * «M» appears (B-SITE-11). Without `play`, or under reduced motion, the end state at once (B-SITE-10). The star stays still.
 */
withDefaults(defineProps<{ size?: number; play?: boolean; reduced?: boolean }>(), { size: 300, play: false, reduced: false })
</script>

<template>
  <span class="emb" :class="{ an: play && !reduced, rm: reduced }" :style="{ '--es': `${size}px` }" aria-hidden="true">
    <span class="e-back" v-html="TRAIL_BACK" />
    <span class="e-br"><img class="e-start" src="/site/start.png" alt="" :width="size" :height="size" /><img class="e-end" src="/site/end.png" alt="" :width="size" :height="size" /></span>
    <span class="e-edge" />
    <span class="e-shine"><i /></span>
    <span class="e-front" v-html="TRAIL_FRONT" />
    <span class="e-mark"><MMark /></span>
  </span>
</template>
