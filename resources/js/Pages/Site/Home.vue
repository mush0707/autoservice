<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { IconBattery2, IconBolt, IconCheck, IconChevronLeft, IconChevronRight, IconPackage, IconRoad, IconSteeringWheel, IconTool, IconArmchair } from '@tabler/icons-vue'
import { computed, ref } from 'vue'
import { vPress } from '@/ui/press'
import { api } from '@/site/api'
import type { Car } from '@/site/api/types'
import { onceThisVisit, useEnvironment, useLoad, useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import CarCard from '@/site/components/CarCard.vue'
import CarPic from '@/site/components/CarPic.vue'
import Emblem from '@/site/components/Emblem.vue'
import LoadView from '@/site/components/LoadView.vue'
import SearchCard from '@/site/components/SearchCard.vue'
import SiteLink from '@/site/components/SiteLink.vue'
import SiteMap from '@/site/components/SiteMap.vue'

/**
 * P1 — Home (scenarios.md; the design's home, corrections 1–10): the cars' slider with the emblem and its car search; the
 * entrance plays once a visit (B-SITE-10, -11), reduced motion → the end state; «Մեքենաներ» — the first three published
 * cars + «Ավելին»; «Changan-ը Հայաստանում»; the short blocks; the map. Each block is marked `data-b` for the assistant's
 * glide (B-SITE-12).
 */
defineProps<{ locale: string; query: Record<string, string> }>()
const { t, tx, list } = useSite()
const { device, reduced } = useEnvironment()
const cars = useLoad(() => api.cars.list({}))
const first = computed<Car[]>(() => cars.data.value?.data.slice(0, 3) ?? [])
const slides = computed<Car[]>(() => cars.data.value?.data.slice(0, 4) ?? [])
const slide = ref(0)
const car = computed(() => slides.value[slide.value] ?? null)
const go = (d: number) => (slide.value = (slide.value + d + slides.value.length) % slides.value.length)
// B-SITE-10: once a visit, never on a return, a resize or a re-render (B-MOTION-23)
const play = onceThisVisit('site.entrance')
const tiles = [
  { to: '/parts', key: 'parts', text: 'site.home.tParts', icon: IconPackage },
  { to: '/accessories', key: 'acc', text: 'site.home.tAcc', icon: IconArmchair },
  { to: '/services', key: 'services', text: 'site.home.tSvcs', icon: IconTool },
]
const heroSpecs = computed(() => {
  const c = car.value
  if (!c) return []
  return [
    c.power_kw && { icon: IconBolt, v: t('site.spec.kw', { n: c.power_kw }), l: t('site.spec.power') },
    c.battery_kwh && { icon: IconBattery2, v: t('site.spec.kwh', { n: c.battery_kwh }), l: t('site.spec.battery') },
    c.range_km && { icon: IconRoad, v: t('site.spec.km', { n: c.range_km }), l: t('site.spec.range') },
    { icon: IconSteeringWheel, v: t(`site.drive.${c.drive}`), l: t('site.spec.drive') },
  ].filter(Boolean).slice(0, 3) as { icon: unknown; v: string; l: string }[]
})
</script>

<template>
  <Head title="" />
  <section class="hero" data-b="hero" :aria-label="t('site.nav.cars')" aria-roledescription="carousel">
    <div class="art"><CarPic :stroke="1.6" /></div>
    <div class="in-h"><div class="wrap">
      <div v-if="car" :key="car.id" class="slide" :aria-label="t('site.home.slide', { n: slide + 1, total: slides.length })">
        <span class="kick"><i />{{ t(car.availability === 'showroom' ? 'site.home.kick' : 'site.home.kickOrder', { year: car.year }) }}</span>
        <h1>{{ car.make }} {{ car.model }}</h1>
        <p class="lead">{{ tx(car.description) }}</p>
        <div class="hspec"><div v-for="s in heroSpecs" :key="s.l"><component :is="s.icon" :size="26" /><span><b>{{ s.v }}</b><span>{{ s.l }}</span></span></div></div>
        <div class="row wrapx">
          <SiteLink class="pill lg" :to="`/car/${car.id}`">{{ t('site.common.look') }}</SiteLink>
          <SiteLink class="pill wh lg" :to="`/request?kind=test_drive&car=${car.id}`"><IconSteeringWheel :size="18" />{{ t('site.home.tdBook') }}</SiteLink>
        </div>
      </div>
      <h1 v-else class="vh">{{ t('site.nav.cars') }}</h1>
    </div></div>
    <template v-if="slides.length > 1">
      <button v-press type="button" class="arr l" :aria-label="t('site.common.prev')" @click="go(-1)"><IconChevronLeft :size="22" /></button>
      <button v-press type="button" class="arr r" :aria-label="t('site.common.next')" @click="go(1)"><IconChevronRight :size="22" /></button>
      <div class="dots"><button v-for="(s, i) in slides" :key="s.id" v-press type="button" :class="{ on: i === slide }" :aria-label="t('site.home.slide', { n: i + 1, total: slides.length })" :aria-current="i === slide" @click="slide = i"><i /></button></div>
    </template>
    <div v-if="device === 'd'" class="gdh"><div class="wrap"><div class="gdhz">
      <div class="ebub" :class="{ an: play && !reduced }"><SearchCard tail /></div>
      <button v-press type="button" class="gemb" :aria-label="t('site.guide.open')" @click="openChat()"><Emblem :size="320" :play="play" :reduced="reduced" /></button>
    </div></div></div>
  </section>
  <section v-if="device !== 'd'" class="gdm" :aria-label="t('site.chat.name')"><div class="wrap">
    <button v-press type="button" class="gemb" :aria-label="t('site.guide.open')" @click="openChat()"><Emblem :size="device === 'm' ? 150 : 200" :play="play" :reduced="reduced" /></button>
    <div class="ebub" :class="{ an: play && !reduced }" :style="{ width: '100%' }"><SearchCard /></div>
  </div></section>

  <section class="sec" data-b="cars"><div class="wrap">
    <div class="row between wrapx"><h2>{{ t('site.nav.cars') }}</h2></div>
    <div class="sp20" />
    <LoadView :state="cars.state.value" :slow="cars.slow.value" @reload="cars.reload">
      <div class="g3"><CarCard v-for="c in first" :key="c.id" :car="c" /></div>
      <div class="more"><SiteLink class="pill ol" to="/cars">{{ t('site.common.more') }}</SiteLink></div>
    </LoadView>
  </div></section>

  <section class="sec" data-b="about"><div class="wrap about">
    <div class="ph2">
      <div class="a"><CarPic :stroke="2" /><span class="plab">{{ t('site.home.photoShow') }}</span></div>
      <div class="b"><IconTool :size="90" stroke="1" /><span class="plab">{{ t('site.common.photo') }} 2</span></div>
    </div>
    <div class="col g20">
      <span class="dlbig">CHANGAN</span>
      <h2>{{ t('site.home.aboutH') }}</h2>
      <p class="lead">{{ t('site.home.aboutT') }}</p>
      <ul class="ticks"><li v-for="k in list('site.home.ticks')" :key="k"><IconCheck :size="16" stroke="2.5" /><span>{{ k }}</span></li></ul>
      <p><i>{{ t('site.home.aboutT2') }}</i></p>
      <div class="row wrapx"><SiteLink class="pill nv" to="/about">{{ t('site.nav.about') }}</SiteLink><SiteLink class="pill ol" to="/request?kind=test_drive">{{ t('site.home.tdBook') }}</SiteLink></div>
    </div>
  </div></section>

  <section class="sec" data-b="tiles"><div class="wrap">
    <h2>{{ t('site.home.moreH') }}</h2>
    <div class="sp20" />
    <div class="g3">
      <SiteLink v-for="v in tiles" :key="v.key" class="card svc" :to="v.to">
        <span class="si"><component :is="v.icon" :size="26" /></span>
        <h3>{{ t(`site.nav.${v.key}`) }}</h3>
        <p>{{ t(v.text) }}</p>
        <b class="go">{{ t('site.home.tGo') }} →</b>
      </SiteLink>
    </div>
  </div></section>
  <div class="endgap" />
  <SiteMap />
</template>
