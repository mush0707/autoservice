<script setup lang="ts">
import { IconCircleCheck, IconClock, IconPhoto } from '@tabler/icons-vue'
import type { Part } from '../api/types'
import { money } from '../format'
import { useSite, useSettings } from '../useSite'
import SiteLink from './SiteLink.vue'

/** A part's card (P4): photo (a placeholder when none), name, code, the price, the availability (D-AS-45 Q4). */
defineProps<{ part: Part }>()
const { t, tx } = useSite()
const settings = useSettings()
</script>

<template>
  <SiteLink class="card" :to="`/parts/${part.id}`">
    <div class="pic"><IconPhoto :size="56" stroke="1" /></div>
    <div class="bd">
      <span class="nm">{{ tx(part.name) }}</span>
      <span class="cd">{{ t('site.common.code') }}: {{ part.code }}</span>
      <span v-if="part.in_stock" class="avail ok"><IconCircleCheck :size="14" />{{ t('site.common.inStock') }}</span>
      <span v-else class="avail ord"><IconClock :size="14" />{{ t('site.common.bringDays', { min: settings?.parts_days.min ?? 7, max: settings?.parts_days.max ?? 14 }) }}</span>
      <div class="ft"><span class="prc">{{ money(part.price) }}</span><span class="pill sm">{{ t('site.common.look') }}</span></div>
    </div>
  </SiteLink>
</template>
