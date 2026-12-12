<script setup lang="ts">
import { IconMapPin } from '@tabler/icons-vue'
import { computed } from 'vue'
import { telHref } from '../format'
import { useSettings, useSite } from '../useSite'

/** The map's block (P1, P7): a drawn placeholder with the pin and the card; «Երթուղի» opens the map's point (D-PX-980). */
const { t, tx } = useSite()
const settings = useSettings()
const route = computed(() => (settings.value ? `https://www.google.com/maps/dir/?api=1&destination=${settings.value.map.lat},${settings.value.map.lng}` : '#'))
</script>

<template>
  <section class="map" data-b="map" :aria-label="t('site.home.mapH')">
    <svg class="m" viewBox="0 0 1440 420" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <g fill="var(--blk)"><rect x="40" y="30" width="220" height="130" /><rect x="300" y="30" width="260" height="130" /><rect x="600" y="30" width="160" height="130" /><rect x="800" y="30" width="300" height="130" /><rect x="1140" y="30" width="260" height="130" /><rect x="40" y="200" width="220" height="190" /><rect x="300" y="200" width="160" height="190" /><rect x="500" y="200" width="260" height="80" /><rect x="800" y="200" width="140" height="190" /><rect x="980" y="200" width="420" height="190" /><rect x="500" y="310" width="260" height="80" /></g>
      <g stroke="currentColor" stroke-width="22" fill="none"><path d="M0 180H1440" /><path d="M780 0V420" /></g>
      <g stroke="currentColor" stroke-width="10" fill="none"><path d="M280 0V420" /><path d="M580 0V180" /><path d="M1120 0V180" /><path d="M480 180V420" /><path d="M960 180V420" /><path d="M480 295H780" /></g>
      <path d="M0 420 C300 360 500 400 700 340 S1100 300 1440 360" stroke="#9fc3e0" stroke-width="16" fill="none" opacity=".55" />
    </svg>
    <span class="pin"><svg width="44" height="56" viewBox="0 0 24 30" aria-hidden="true"><path d="M12 29s-10-9.5-10-17a10 10 0 0 1 20 0c0 7.5-10 17-10 17z" fill="#dd0b14" /><circle cx="12" cy="12" r="4" fill="#fff" /></svg></span>
    <div class="mcard">
      <b>{{ settings?.name }}</b>
      <span>{{ tx(settings?.address) }}</span>
      <a :href="telHref(settings?.phone ?? '')"><b>{{ settings?.phone }}</b></a>
      <a :href="route" target="_blank" rel="noopener" class="rowsm"><IconMapPin :size="16" />{{ t('site.common.route') }}</a>
      <span class="small">{{ t('site.home.mapPh') }}</span>
    </div>
  </section>
</template>
