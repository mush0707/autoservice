<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { IconCheck, IconTool } from '@tabler/icons-vue'
import { useSite } from '@/site/useSite'
import CarPic from '@/site/components/CarPic.vue'
import SiteLink from '@/site/components/SiteLink.vue'

/** P7 — About: the dealer's text, what we offer, the numbers — placeholders until the owner gives them (D-PX-980). */
defineProps<{ locale: string }>()
const { t, list } = useSite()
const nums = () => [0, 1, 2].map((i) => ({ v: t(`site.about.nums.${i}.v`), l: t(`site.about.nums.${i}.l`) }))
</script>

<template>
  <Head :title="t('site.about.title')" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><span>{{ t('site.about.title') }}</span></nav>
    <div class="about">
      <div class="col g20">
        <span class="dlbig">CHANGAN</span>
        <h1>{{ t('site.about.title') }}</h1>
        <p class="lead">{{ t('site.home.aboutT') }}</p>
        <p><i>{{ t('site.home.aboutT2') }}</i></p>
        <h2>{{ t('site.about.offerH') }}</h2>
        <ul class="ticks"><li v-for="k in list('site.home.ticks')" :key="k"><IconCheck :size="16" stroke="2.5" /><span>{{ k }}</span></li></ul>
      </div>
      <div class="ph2">
        <div class="a"><CarPic :stroke="2" /><span class="plab">{{ t('site.home.photoShow') }}</span></div>
        <div class="b"><IconTool :size="90" stroke="1" /><span class="plab">{{ t('site.common.photo') }} 2</span></div>
      </div>
    </div>
    <div class="sec"><div class="cert">
      <div class="nums"><div v-for="n in nums()" :key="n.l"><b>{{ n.v }}</b><span>{{ n.l }}</span></div></div>
      <span class="sp" />
      <span class="small">{{ t('site.about.cert') }}</span>
      <SiteLink class="pill" to="/request?kind=test_drive">{{ t('site.home.tdBook') }}</SiteLink>
    </div></div>
    <div class="endgap" />
  </div></div>
</template>
