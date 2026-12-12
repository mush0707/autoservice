<script setup lang="ts">
import { pressNavigate } from '@/ui/navigate'
import { vPress } from '@/ui/press'
import { useSite } from '../useSite'

/**
 * A link inside the site: the address in the page's language (B-SITE-1), the pressed state before the page opens
 * (B-BASE-5, `pressNavigate`); a new tab and the keyboard keep working (a real `<a href>`).
 */
const props = defineProps<{ to: string; raw?: boolean }>()
const { href } = useSite()
const target = () => (props.raw ? props.to : href(props.to))
</script>

<template>
  <a v-press :href="target()" @click="pressNavigate($event, target())"><slot /></a>
</template>
