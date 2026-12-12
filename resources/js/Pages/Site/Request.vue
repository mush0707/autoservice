<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/site/api'
import type { RequestKind, SiteRequest } from '@/site/api/types'
import { useSite } from '@/site/useSite'
import RequestDone from '@/site/components/RequestDone.vue'
import RequestForm from '@/site/components/RequestForm.vue'
import SiteLink from '@/site/components/SiteLink.vue'

/**
 * P8 — a request: its kind and what it is about come in the address (`kind`, `car`, `service`); the form beside «Ինչ կլինի
 * հետո»; sent → «Հայտը ընդունված է · H-0001» (B-SITE-15). Nothing on the site writes a client or a work order.
 */
const props = defineProps<{ locale: string; query: Record<string, string> }>()
const { t, list } = useSite()
const KINDS: RequestKind[] = ['test_drive', 'car_order', 'car_preorder', 'service_booking', 'question']
const kind = computed<RequestKind>(() => (KINDS.includes(props.query.kind as RequestKind) ? (props.query.kind as RequestKind) : 'question'))
const carId = computed(() => (/^\d+$/.test(props.query.car ?? '') ? Number(props.query.car) : null))
const serviceId = computed(() => (/^\d+$/.test(props.query.service ?? '') ? Number(props.query.service) : null))
const about = ref('')
onMounted(() => {
  if (carId.value) api.cars.get(carId.value).then((c) => (about.value = `${c.make} ${c.model} · ${c.year}`)).catch(() => {})
})
const done = ref<SiteRequest | null>(null)
</script>

<template>
  <Head :title="t(`site.req.kinds.${kind}`)" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><span>{{ t('site.req.title') }}</span></nav>
    <h1>{{ t(`site.req.kinds.${kind}`) }}</h1>
    <div class="sp20" />
    <div class="two">
      <div v-if="done" class="col g20">
        <RequestDone :request="done" />
        <div class="row wrapx"><SiteLink class="pill" to="/">{{ t('site.common.toHome') }}</SiteLink><button type="button" class="pill ol" @click="done = null">{{ t('site.req.newReq') }}</button></div>
      </div>
      <div v-else class="fcard">
        <p v-if="about" class="lead"><b>{{ t('site.req.about') }}:</b> {{ about }}</p>
        <RequestForm :kind="kind" :car-id="carId" :service-id="serviceId" @done="done = $event" />
      </div>
      <aside class="next">
        <h3>{{ t('site.req.nextH') }}</h3>
        <ol class="steps"><li v-for="(s, i) in list('site.req.next')" :key="s"><span class="n">{{ i + 1 }}</span><span>{{ s }}</span></li></ol>
      </aside>
    </div>
    <div class="endgap" />
  </div></div>
</template>
