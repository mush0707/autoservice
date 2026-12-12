<script setup lang="ts">
import { IconBattery2, IconBolt, IconBuildingStore, IconRoad, IconSteeringWheel } from '@tabler/icons-vue'
import { computed } from 'vue'
import type { Car } from '../api/types'
import { money } from '../format'
import { useSite } from '../useSite'
import CarPic from './CarPic.vue'
import SiteLink from './SiteLink.vue'

/** A car's card (P2, the design's `ccar`): the photo, name + year, up to four specs, the price or «Գինը՝ ըստ հարցման», «Նայել». */
const props = defineProps<{ car: Car }>()
const { t } = useSite()
const specs = computed(() => {
  const c = props.car
  const out: { icon: unknown; text: string }[] = []
  if (c.power_kw) out.push({ icon: IconBolt, text: t('site.spec.kw', { n: c.power_kw }) })
  if (c.battery_kwh) out.push({ icon: IconBattery2, text: t('site.spec.kwh', { n: c.battery_kwh }) })
  out.push({ icon: IconSteeringWheel, text: t(`site.drive.${c.drive}`) })
  if (c.range_km) out.push({ icon: IconRoad, text: t('site.spec.km', { n: c.range_km }) })
  return out.slice(0, 4)
})
</script>

<template>
  <SiteLink class="card ccar" :to="`/car/${car.id}`">
    <div class="pic">
      <CarPic :stroke="1.3" />
      <span v-if="car.availability === 'showroom'" class="chip sh"><IconBuildingStore :size="12" />{{ t('site.common.inShowroom') }}</span>
      <span v-else class="chip ord">{{ t('site.common.bringDays', { min: car.lead_days_min, max: car.lead_days_max }) }}</span>
    </div>
    <div class="bd">
      <div class="nmr"><span class="nm">{{ car.make }} {{ car.model }}</span><span class="chip yr">{{ car.year }}</span></div>
      <ul class="spec">
        <li v-for="s in specs" :key="s.text"><component :is="s.icon" :size="16" /><span>{{ s.text }}</span></li>
      </ul>
      <div class="ft">
        <span v-if="car.price !== null" class="prc">{{ money(car.price) }}</span>
        <span v-else class="prc rq">{{ t('site.common.onRequest') }}</span>
        <span class="pill sm">{{ t('site.common.look') }}</span>
      </div>
    </div>
  </SiteLink>
</template>
