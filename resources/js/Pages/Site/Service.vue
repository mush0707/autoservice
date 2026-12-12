<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { api } from '@/site/api'
import type { Service, SiteRequest } from '@/site/api/types'
import { money, telHref } from '@/site/format'
import { useLoad, useSettings, useSite } from '@/site/useSite'
import LoadView from '@/site/components/LoadView.vue'
import RequestDone from '@/site/components/RequestDone.vue'
import RequestForm from '@/site/components/RequestForm.vue'
import SiteLink from '@/site/components/SiteLink.vue'

/** P6 — a service: its name, group and price; «Գրանցվել» → P8 kind `service_booking` beside it (B-SITE-19). */
const props = defineProps<{ locale: string; id: number }>()
const { t, tx } = useSite()
const settings = useSettings()
const svc = useLoad<Service>(() => api.services.get(props.id))
const groups = useLoad(() => api.services.list())
const others = computed(() => groups.data.value?.flatMap((g) => g.services).filter((s) => s.id !== props.id).slice(0, 3) ?? [])
const done = ref<SiteRequest | null>(null)
</script>

<template>
  <Head :title="svc.data.value ? tx(svc.data.value.name) : t('site.svc.title')" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><SiteLink to="/services">{{ t('site.svc.title') }}</SiteLink></nav>
    <LoadView :state="svc.state.value" :slow="svc.slow.value" skeleton="page" @reload="svc.reload">
      <div v-if="svc.data.value" class="two">
        <div class="col g20">
          <h1>{{ tx(svc.data.value.name) }}</h1>
          <div class="pbox"><span class="small">{{ t('site.svc.priceH') }}</span><span class="pv">{{ svc.data.value.from ? t('site.common.from', { price: money(svc.data.value.price) }) : money(svc.data.value.price) }}</span><span class="small">{{ t('site.cars.priceNote') }}</span></div>
          <p class="lead">{{ t('site.svc.lead') }}</p>
        </div>
        <div class="side">
          <h3>{{ t('site.svc.side') }}</h3>
          <span>{{ t('site.svc.sideP') }}</span>
          <div class="fc">
            <RequestDone v-if="done" :request="done" compact />
            <RequestForm v-else kind="service_booking" :service-id="svc.data.value.id" compact @done="done = $event" />
          </div>
          <span>{{ t('site.svc.orCall') }}</span>
          <a class="tel" :href="telHref(settings?.phone ?? '')">{{ settings?.phone }}</a>
        </div>
      </div>
      <template #other><div class="errp"><span class="code">404</span><h1>{{ t('site.state.e404H') }}</h1><SiteLink class="pill" to="/services">{{ t('site.svc.title') }}</SiteLink></div></template>
    </LoadView>
    <div v-if="others.length" class="sec"><h2>{{ t('site.svc.other') }}</h2><div class="sp20" /><div class="g3"><SiteLink v-for="s in others" :key="s.id" class="card svc" :to="`/services/${s.id}`"><h3>{{ tx(s.name) }}</h3><span class="prc">{{ money(s.price) }}</span></SiteLink></div></div>
    <div class="endgap" />
  </div></div>
</template>
