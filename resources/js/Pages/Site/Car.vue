<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { IconBattery2, IconBolt, IconBuildingStore, IconClock, IconMessageCircle, IconPhone, IconRoad, IconSteeringWheel } from '@tabler/icons-vue'
import { computed, ref } from 'vue'
import { vPress } from '@/ui/press'
import { api } from '@/site/api'
import type { Car } from '@/site/api/types'
import { money, telHref } from '@/site/format'
import { useLoad, useSettings, useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import CarCard from '@/site/components/CarCard.vue'
import CarPic from '@/site/components/CarPic.vue'
import LoadView from '@/site/components/LoadView.vue'
import SiteLink from '@/site/components/SiteLink.vue'

/**
 * P3 — a car: the gallery, name, year, four big specs, the price, «Սրահում» or «Կբերենք X–Y օրում»; «Գրանցվել թեստ-դրայվի»
 * (P8 `test_drive`) · «Պատվիրել» (`car_order`, `car_preorder` when on order) · «Զանգել» · «Հարցնել չաթում»; the spec table and
 * the colours. A sold or unpublished car → «Այս մեքենան այլևս վաճառքում չէ» + its model's other cars (410, B-SITE-13).
 */
const props = defineProps<{ locale: string; id: number }>()
const { t, tx } = useSite()
const settings = useSettings()
const car = useLoad<Car, { others: Car[] }>(() => api.cars.get(props.id))
const similar = useLoad(() => api.cars.list({}))
const sim = computed(() => similar.data.value?.data.filter((c) => c.id !== props.id).slice(0, 3) ?? [])
const shot = ref(0)
const colour = ref(0)
const big = computed(() => {
  const c = car.data.value
  if (!c) return []
  return [
    { icon: IconBolt, v: c.power_kw ? t('site.spec.kw', { n: c.power_kw }) : '—', l: t('site.spec.power') },
    { icon: IconBattery2, v: c.battery_kwh ? t('site.spec.kwh', { n: c.battery_kwh }) : '—', l: t('site.spec.battery') },
    { icon: IconSteeringWheel, v: t(`site.drive.${c.drive}`), l: t('site.spec.drive') },
    { icon: IconRoad, v: c.range_km ? t('site.spec.km', { n: c.range_km }) : '—', l: t('site.spec.range') },
  ]
})
const orderKind = computed(() => (car.data.value?.availability === 'on_order' ? 'car_preorder' : 'car_order'))
</script>

<template>
  <Head :title="car.data.value ? `${car.data.value.make} ${car.data.value.model}` : t('site.cars.title')" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><SiteLink to="/cars">{{ t('site.cars.title') }}</SiteLink><span v-if="car.data.value">/</span><span v-if="car.data.value">{{ car.data.value.make }} {{ car.data.value.model }}</span></nav>
    <LoadView :state="car.state.value" :slow="car.slow.value" skeleton="page" @reload="car.reload">
      <template v-if="car.data.value">
        <div class="pp">
          <div class="gal">
            <div class="main"><CarPic :stroke="1.1" /><span class="cnt">{{ shot + 1 }} / {{ car.data.value.photos }}</span></div>
            <div class="th" role="group" :aria-label="t('site.cars.gallery')"><button v-for="i in car.data.value.photos" :key="i" v-press type="button" :class="{ on: shot === i - 1 }" :aria-label="`${t('site.common.photo')} ${i}`" :aria-pressed="shot === i - 1" @click="shot = i - 1"><CarPic :stroke="4" /></button></div>
          </div>
          <div class="col g20">
            <div class="nmr"><h1>{{ car.data.value.make }} {{ car.data.value.model }}</h1><span class="chip yr lg">{{ car.data.value.year }}</span></div>
            <p class="lead">{{ t('site.cars.lead', { body: t(`site.body.${car.data.value.body}`), drive: t(`site.drive.${car.data.value.drive}`) }) }}{{ car.data.value.trim ? ` · ${car.data.value.trim}` : '' }}. {{ tx(car.data.value.description) }}</p>
            <div class="bsp"><div v-for="q in big" :key="q.l"><span class="i"><component :is="q.icon" :size="26" /></span><b>{{ q.v }}</b><span>{{ q.l }}</span></div></div>
            <div class="pbox">
              <span class="small">{{ t('site.common.price') }}</span>
              <span class="pv">{{ car.data.value.price !== null ? money(car.data.value.price) : t('site.common.onRequest') }}</span>
              <span v-if="car.data.value.availability === 'showroom'" class="avail ok"><IconBuildingStore :size="14" />{{ t('site.common.inShowroom') }}</span>
              <span v-else class="avail ord"><IconClock :size="14" />{{ t('site.common.bringDays', { min: car.data.value.lead_days_min, max: car.data.value.lead_days_max }) }}</span>
              <span class="small">{{ t('site.cars.priceNote') }}</span>
            </div>
            <div class="row wrapx">
              <SiteLink class="pill lg" :to="`/request?kind=test_drive&car=${car.data.value.id}`"><IconSteeringWheel :size="20" />{{ t('site.home.tdBook') }}</SiteLink>
              <SiteLink class="pill nv lg" :to="`/request?kind=${orderKind}&car=${car.data.value.id}`">{{ t('site.cars.order') }}</SiteLink>
              <a class="pill ol lg" :href="telHref(settings?.phone ?? '')"><IconPhone :size="20" />{{ t('site.common.call') }}</a>
              <button v-press type="button" class="pill ol lg" @click="openChat({ action: { type: 'about_car', car_id: car.data.value.id }, label: `${car.data.value.make} ${car.data.value.model}` })"><IconMessageCircle :size="20" />{{ t('site.common.askChat') }}</button>
            </div>
          </div>
        </div>
        <div class="sec spw">
          <div class="col g20"><h2>{{ t('site.cars.specH') }}</h2>
            <div v-for="g in car.data.value.specs" :key="g.group.hy" class="spg"><h3>{{ tx(g.group) }}</h3><dl class="spt"><div v-for="r in g.rows" :key="r.name.hy"><dt>{{ tx(r.name) }}</dt><dd>{{ tx(r.value) }}</dd></div></dl></div>
            <span class="small">{{ t('site.cars.specNote') }}</span>
          </div>
          <div class="col g20"><h2>{{ t('site.cars.colorsH') }}</h2>
            <div class="cpic"><CarPic :stroke="1.4" /></div>
            <div class="sw" role="radiogroup" :aria-label="t('site.cars.colorsH')"><button v-for="(o, i) in car.data.value.colours" :key="o.hex" v-press type="button" role="radio" :aria-checked="colour === i" :class="{ on: colour === i }" @click="colour = i"><i :style="{ background: o.hex }" />{{ tx(o.name) }}</button></div>
            <span class="small">{{ t('site.cars.colorsNote') }}</span>
          </div>
        </div>
        <div class="sec"><h2>{{ t('site.cars.similar') }}</h2><div class="sp20" /><div class="g3"><CarCard v-for="c in sim" :key="c.id" :car="c" /></div></div>
      </template>
      <template #other>
        <div class="errp">
          <span class="code">{{ car.state.value === 'gone' ? 410 : 404 }}</span>
          <h1>{{ t('site.cars.goneH') }}</h1>
          <p class="lead">{{ t('site.cars.goneP') }}</p>
          <div v-if="car.gone.value?.others.length" class="g3 full"><CarCard v-for="c in car.gone.value.others" :key="c.id" :car="c" /></div>
          <SiteLink class="pill" to="/cars">{{ t('site.cars.all') }}</SiteLink>
        </div>
      </template>
    </LoadView>
    <div class="endgap" />
  </div></div>
</template>
