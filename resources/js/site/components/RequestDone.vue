<script setup lang="ts">
import { IconCheck } from '@tabler/icons-vue'
import type { SiteRequest } from '../api/types'
import { useSite } from '../useSite'

/** P8's answer: «Հայտը ընդունված է · H-0001» and what happens next (B-SITE-15). */
defineProps<{ request: SiteRequest; compact?: boolean }>()
const { t } = useSite()
</script>

<template>
  <div :class="compact ? 'fc ok' : 'okc'" role="status">
    <span v-if="!compact" class="big"><IconCheck :size="36" /></span>
    <b>{{ t('site.req.doneH') }} · <span class="num">{{ request.number }}</span></b>
    <span>{{ t('site.req.doneP') }}</span>
  </div>
</template>
