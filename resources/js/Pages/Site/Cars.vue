<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { IconAdjustmentsHorizontal, IconChevronDown, IconInfoCircle, IconMessageCircle } from '@tabler/icons-vue'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { vPress } from '@/ui/press'
import { api } from '@/site/api'
import type { Body, CarFilters, Drive, Make } from '@/site/api/types'
import { useLoad, useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import CarCard from '@/site/components/CarCard.vue'
import LoadView from '@/site/components/LoadView.vue'
import SiteLink from '@/site/components/SiteLink.vue'

/**
 * P2 — Cars: the filters make → model, year, price, body, drive, «Սրահում» live in the address (B-SITE-9); the cards; only
 * published and not sold, «Սրահում» first (B-SITE-13). An empty result: «Այս ընտրությամբ մեքենա չկա» + «Մաքրել ֆիլտրերը» +
 * «Հարցնել չաթում».
 */
const props = defineProps<{ locale: string; query: Record<string, string> }>()
const { t, href } = useSite()
const BODIES: Body[] = ['crossover', 'sedan', 'suv', 'hatchback']
const DRIVES: Drive[] = ['fwd', 'rwd', 'awd']
const makes = ref<Make[]>([])
onMounted(() => api.makes().then((m) => (makes.value = m)).catch(() => {}))

const num = (v?: string) => (v && /^\d+$/.test(v) ? Number(v) : undefined)
const filters = computed<CarFilters>(() => ({
  make: num(props.query.make),
  model: num(props.query.model),
  year: num(props.query.year),
  price_from: num(props.query.price_from),
  price_to: num(props.query.price_to),
  body: props.query.body ? (props.query.body.split(',') as Body[]) : undefined,
  drive: props.query.drive ? (props.query.drive.split(',') as Drive[]) : undefined,
  showroom: props.query.showroom === '1',
  page: num(props.query.page),
}))
const cars = useLoad(() => api.cars.list(filters.value), [() => props.query])

// the panel's draft — applied with «Կիրառել» (the design's filter panel)
const draft = reactive({ make: '', model: '', year: '', from: '', to: '', body: [] as string[], drive: [] as string[], showroom: false })
function fromQuery() {
  const q = props.query
  Object.assign(draft, {
    make: q.make ?? '', model: q.model ?? '', year: q.year ?? '', from: q.price_from ?? '', to: q.price_to ?? '',
    body: q.body ? q.body.split(',') : [], drive: q.drive ? q.drive.split(',') : [], showroom: q.showroom === '1',
  })
}
watch(() => props.query, fromQuery, { immediate: true })
const models = computed(() => makes.value.find((m) => String(m.id) === draft.make)?.models ?? [])
const open = ref(false)
const active = computed(() => Object.keys(props.query).filter((k) => k !== 'page').length)
const years = Array.from({ length: 6 }, (_, i) => new Date().getFullYear() - i)

function visit(q: Record<string, string>) {
  router.get(href('/cars'), q, { preserveState: true, preserveScroll: true, replace: true })
}
function apply() {
  const q: Record<string, string> = {}
  const digits = (v: string) => v.replace(/\D/g, '')
  if (draft.make) q.make = draft.make
  if (draft.model) q.model = draft.model
  if (draft.year) q.year = draft.year
  if (digits(draft.from)) q.price_from = digits(draft.from)
  if (digits(draft.to)) q.price_to = digits(draft.to)
  if (draft.body.length) q.body = draft.body.join(',')
  if (draft.drive.length) q.drive = draft.drive.join(',')
  if (draft.showroom) q.showroom = '1'
  open.value = false
  visit(q)
}
const clear = () => visit({})
const page = (p: number) => visit({ ...props.query, page: String(p) })
const pages = computed(() => (cars.data.value ? Math.ceil(cars.data.value.total / cars.data.value.per_page) : 1))
</script>

<template>
  <Head :title="t('site.cars.title')" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><span>{{ t('site.cars.title') }}</span></nav>
    <div class="row between wrapx"><h1>{{ t('site.cars.title') }}</h1><span v-if="cars.data.value">{{ t('site.common.shownCars', { n: cars.data.value.total }) }}</span></div>
    <div class="sp20" />
    <div class="fbar"><button v-press type="button" class="pill ol sm" :aria-expanded="open" aria-controls="car-filters" @click="open = !open"><IconAdjustmentsHorizontal :size="16" />{{ t('site.common.filters') }}{{ active ? ` · ${active}` : '' }}</button></div>
    <div class="cat">
      <form id="car-filters" class="flt" :class="{ open }" @submit.prevent="apply">
        <div class="fh"><span>{{ t('site.common.filters') }}</span><button v-if="active" type="button" @click="clear">{{ t('site.common.reset') }}</button></div>
        <label class="lbl">{{ t('site.common.make') }}<span class="sel"><select v-model="draft.make" class="in" @change="draft.model = ''"><option value="">{{ t('site.common.any') }}</option><option v-for="m in makes" :key="m.id" :value="String(m.id)">{{ m.name }}</option></select><IconChevronDown :size="12" /></span></label>
        <label class="lbl">{{ t('site.common.model') }}<span class="sel"><select v-model="draft.model" class="in" :disabled="!models.length"><option value="">{{ t('site.common.anyModel') }}</option><option v-for="m in models" :key="m.id" :value="String(m.id)">{{ m.name }}</option></select><IconChevronDown :size="12" /></span></label>
        <label class="lbl">{{ t('site.common.year') }}<span class="sel"><select v-model="draft.year" class="in"><option value="">{{ t('site.common.anyYear') }}</option><option v-for="y in years" :key="y" :value="String(y)">{{ y }}</option></select><IconChevronDown :size="12" /></span></label>
        <div class="lbl">{{ t('site.common.price') }}<div class="pr2"><input v-model="draft.from" class="in" inputmode="numeric" :placeholder="t('site.common.priceFrom')" :aria-label="t('site.common.priceFrom')" /><input v-model="draft.to" class="in" inputmode="numeric" :placeholder="t('site.common.priceTo')" :aria-label="t('site.common.priceTo')" /></div></div>
        <fieldset class="lbl nob"><legend>{{ t('site.cars.body') }}</legend><div class="cbx"><label v-for="b in BODIES" :key="b"><input v-model="draft.body" type="checkbox" :value="b" />{{ t(`site.body.${b}`) }}</label></div></fieldset>
        <fieldset class="lbl nob"><legend>{{ t('site.cars.drive') }}</legend><div class="cbx"><label v-for="d in DRIVES" :key="d"><input v-model="draft.drive" type="checkbox" :value="d" />{{ t(`site.drive.${d}`) }}</label></div></fieldset>
        <label class="chk"><input v-model="draft.showroom" type="checkbox" />{{ t('site.common.onlyShowroom') }}</label>
        <button v-press type="submit" class="pill full">{{ t('site.common.apply') }}</button>
      </form>
      <div class="col g20">
        <div class="note"><IconInfoCircle :size="16" /><span>{{ t('site.cars.note') }}</span></div>
        <LoadView :state="cars.state.value" :slow="cars.slow.value" @reload="cars.reload">
          <div v-if="cars.data.value?.data.length" class="g3"><CarCard v-for="c in cars.data.value.data" :key="c.id" :car="c" /></div>
          <div v-else class="empty">
            <h3>{{ t('site.cars.empty') }}</h3><p>{{ t('site.cars.emptyP') }}</p>
            <div class="row wrapx"><button v-press type="button" class="pill" @click="clear">{{ t('site.cars.clear') }}</button><button v-press type="button" class="pill ol" @click="openChat({ action: { type: 'purpose', purpose: 'buy' }, label: t('site.chat.p.buy') })"><IconMessageCircle :size="16" />{{ t('site.common.askChat') }}</button></div>
          </div>
          <nav v-if="pages > 1" class="pag" :aria-label="t('site.common.page', { n: '' })"><button v-for="p in pages" :key="p" v-press type="button" :class="{ on: p === cars.data.value?.page }" :aria-current="p === cars.data.value?.page ? 'page' : undefined" :aria-label="t('site.common.page', { n: p })" @click="page(p)">{{ p }}</button></nav>
        </LoadView>
      </div>
    </div>
    <div class="endgap" />
  </div></div>
</template>
