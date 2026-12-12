<script setup lang="ts">
import { IconBrandWhatsapp, IconChevronDown, IconCircleCheck, IconClock, IconPhone, IconPhoto } from '@tabler/icons-vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { vPress } from '@/ui/press'
import { api } from '../api'
import type { Car, ChatCard, Part, Purpose, ServiceGroup, SiteRequest } from '../api/types'
import { money, telHref } from '../format'
import { useSettings, useSite } from '../useSite'
import CarPic from '../components/CarPic.vue'
import PartOrder from '../components/PartOrder.vue'
import RequestForm from '../components/RequestForm.vue'
import SiteLink from '../components/SiteLink.vue'
import { act, chat } from './store'

/**
 * One structured answer of the assistant (A1–A8): every price, stock, spec and date comes from our data through the client
 * layer, never from the assistant's words (A8, D-PX-986, B-SITE-29). A card's press goes back to the conversation as the
 * visitor's turn (`act`).
 */
const props = defineProps<{ card: ChatCard; last: boolean }>()
const { t, tx } = useSite()
const settings = useSettings()

const PURPOSES: Purpose[] = ['buy', 'test_drive', 'part', 'service', 'question', 'other']
const cars = ref<Car[]>([])
const parts = ref<Part[]>([])
const groups = ref<ServiceGroup[]>([])
const choose = reactive({ budget: 'any', body: 'any', range: 'any' })
const fields = reactive(props.card.type === 'fields' ? { ...props.card.fields } : { make: '', model: '', year: '', part: '', side: '' })
const orderPart = ref<Part | null>(null)

onMounted(async () => {
  const c = props.card
  try {
    if (c.type === 'cars' || c.type === 'compare') cars.value = await Promise.all(c.ids.map((id) => api.cars.get(id)))
    if (c.type === 'parts') parts.value = await Promise.all(c.ids.map((id) => api.parts.get(id)))
    if (c.type === 'order') orderPart.value = await api.parts.get(c.part_id)
    if (c.type === 'services') groups.value = await api.services.list()
  } catch {
    /* the card stays empty; the conversation goes on */
  }
})

const compareRows = computed(() => {
  const [a, b] = cars.value
  if (!a || !b) return []
  const v = (n: number | null, key: string) => (n ? t(key, { n }) : '—')
  return [
    { l: t('site.common.price'), a: a.price ? money(a.price) : t('site.common.onRequest'), b: b.price ? money(b.price) : t('site.common.onRequest') },
    { l: t('site.spec.power'), a: v(a.power_kw, 'site.spec.kw'), b: v(b.power_kw, 'site.spec.kw') },
    { l: t('site.spec.battery'), a: v(a.battery_kwh, 'site.spec.kwh'), b: v(b.battery_kwh, 'site.spec.kwh') },
    { l: t('site.spec.range'), a: v(a.range_km, 'site.spec.km'), b: v(b.range_km, 'site.spec.km') },
    { l: t('site.cars.body'), a: t(`site.body.${a.body}`), b: t(`site.body.${b.body}`) },
  ]
})

// the request's number comes back as the assistant's «done» card; the visitor's side shows nothing for it
const done = (r: SiteRequest) => act({ type: 'requested', number: r.number, kind: r.kind })
const busy = computed(() => chat.pending || !props.last)
</script>

<template>
  <div class="m-card">
    <div v-if="card.type === 'purpose' || card.type === 'chips'" class="chips">
      <template v-if="card.type === 'purpose'">
        <button v-for="p in PURPOSES" :key="p" v-press type="button" class="qc" :disabled="busy" @click="act({ type: 'purpose', purpose: p }, t(`site.chat.p.${p}`))">{{ t(`site.chat.p.${p}`) }}</button>
      </template>
      <template v-else>
        <button v-for="c in card.chips" :key="c.label" v-press type="button" class="qc" :disabled="busy" @click="act(c.action, c.label)">{{ c.label }}</button>
      </template>
    </div>

    <form v-else-if="card.type === 'car_pick'" class="fc" @submit.prevent="act({ type: 'choose', ...choose }, t('site.chat.show'))">
      <div class="fr">
        <label class="lbl">{{ t('site.chat.budget') }}<span class="sel"><select v-model="choose.budget" class="in"><option v-for="k in ['10', '15', '20', 'any']" :key="k" :value="k">{{ t(`site.chat.budgets.${k}`) }}</option></select><IconChevronDown :size="12" /></span></label>
        <label class="lbl">{{ t('site.chat.bodyL') }}<span class="sel"><select v-model="choose.body" class="in"><option value="any">{{ t('site.common.any') }}</option><option v-for="b in ['crossover', 'sedan', 'suv', 'hatchback']" :key="b" :value="b">{{ t(`site.body.${b}`) }}</option></select><IconChevronDown :size="12" /></span></label>
        <label class="lbl">{{ t('site.chat.rangeL') }}<span class="sel"><select v-model="choose.range" class="in"><option v-for="k in ['400', '600', 'any']" :key="k" :value="k">{{ t(`site.chat.ranges.${k}`) }}</option></select><IconChevronDown :size="12" /></span></label>
      </div>
      <button v-press type="submit" class="pill sm" :disabled="busy">{{ t('site.chat.show') }}</button>
    </form>

    <template v-else-if="card.type === 'cars'">
      <div v-for="c in cars" :key="c.id" class="mini">
        <span class="pic"><CarPic :stroke="5" /></span>
        <span class="col">
          <span class="nm">{{ c.make }} {{ c.model }} · {{ c.year }}</span>
          <b>{{ c.price !== null ? money(c.price) : t('site.common.onRequest') }}</b>
          <span class="small">{{ c.availability === 'showroom' ? t('site.common.inShowroom') : t('site.common.bringDays', { min: c.lead_days_min, max: c.lead_days_max }) }}</span>
          <span class="acts">
            <SiteLink class="pill ol sm" :to="`/car/${c.id}`">{{ t('site.common.look') }}</SiteLink>
            <button v-press type="button" class="pill sm" :disabled="chat.pending" @click="act({ type: 'test_drive', car_id: c.id }, t('site.chat.tdShort'))">{{ t('site.chat.tdShort') }}</button>
          </span>
        </span>
      </div>
    </template>

    <div v-else-if="card.type === 'compare'" class="cmpt" role="table">
      <div class="hd" role="row"><span /><b v-for="c in cars" :key="c.id">{{ c.model }}</b></div>
      <div v-for="r in compareRows" :key="r.l" role="row"><span>{{ r.l }}</span><span>{{ r.a }}</span><span>{{ r.b }}</span></div>
    </div>

    <form v-else-if="card.type === 'fields'" class="fc" @submit.prevent="act({ type: 'fields', fields: { ...fields } }, t('site.chat.confirm'))">
      <span class="fh">{{ t('site.chat.fieldsH') }}</span>
      <div class="fr">
        <label class="lbl">{{ t('site.common.make') }}<input v-model="fields.make" class="in" /></label>
        <label class="lbl">{{ t('site.common.model') }}<input v-model="fields.model" class="in" /></label>
        <label class="lbl">{{ t('site.common.year') }}<input v-model="fields.year" class="in" inputmode="numeric" /></label>
      </div>
      <div class="fr2">
        <label class="lbl">{{ t('site.chat.fPart') }}<input v-model="fields.part" class="in" /></label>
        <label class="lbl">{{ t('site.chat.fSide') }}<input v-model="fields.side" class="in" /></label>
      </div>
      <button v-press type="submit" class="pill sm" :disabled="busy">{{ t('site.chat.confirm') }}</button>
    </form>

    <template v-else-if="card.type === 'parts'">
      <div v-for="p in parts" :key="p.id" class="mini">
        <span class="pic"><IconPhoto :size="28" stroke="1" /></span>
        <span class="col">
          <span class="nm">{{ tx(p.name) }}</span>
          <span class="small mono">{{ p.code }}</span>
          <b>{{ money(p.price) }}</b>
          <span v-if="p.in_stock" class="avail ok"><IconCircleCheck :size="14" />{{ t('site.common.inStock') }}</span>
          <span v-else class="avail ord"><IconClock :size="14" />{{ t('site.common.bringDays', { min: settings?.parts_days.min ?? 7, max: settings?.parts_days.max ?? 14 }) }}</span>
          <span class="acts">
            <SiteLink class="pill ol sm" :to="`/parts/${p.id}`">{{ t('site.common.look') }}</SiteLink>
            <button v-press type="button" class="pill sm" :disabled="chat.pending" @click="act({ type: 'order', part_id: p.id }, t('site.chat.order'))">{{ t('site.chat.order') }}</button>
          </span>
        </span>
      </div>
      <span class="small">{{ t('site.common.exactFit') }}</span>
    </template>

    <PartOrder v-else-if="card.type === 'order' && orderPart" :part="orderPart" compact :conversation="chat.conversation" @done="done" />

    <div v-else-if="card.type === 'services'" class="chips">
      <template v-for="g in groups" :key="g.id">
        <button v-for="s in g.services" :key="s.id" v-press type="button" class="qc" :disabled="busy" @click="act({ type: 'service', service_id: s.id }, tx(s.name))">{{ tx(s.name) }}</button>
      </template>
    </div>

    <div v-else-if="card.type === 'booking'" class="fc">
      <span class="fh">{{ t('site.chat.bookH') }}</span>
      <RequestForm :kind="card.kind" :car-id="card.car_id ?? null" :service-id="card.service_id ?? null" compact :conversation="chat.conversation" @done="done" />
    </div>

    <div v-else-if="card.type === 'done'" class="fc ok" role="status">
      <b>{{ t('site.chat.doneH') }} · <span class="num">{{ card.number }}</span></b>
      <span>{{ t('site.chat.doneNext') }}</span>
    </div>

    <div v-else-if="card.type === 'whatsapp'" class="fc">
      <span class="fh">{{ t('site.chat.waH') }}</span>
      <span class="small">{{ t('site.chat.waP') }}</span>
      <div class="wsum">{{ card.text }}</div>
      <div class="fr2">
        <a class="pill wa ol sm" :href="telHref(settings?.phone ?? '')"><IconPhone :size="16" />{{ t('site.chat.waCall') }}</a>
        <a class="pill wa sm" :href="`https://wa.me/${(settings?.whatsapp ?? '').replace(/\D/g, '')}?text=${encodeURIComponent(card.text)}`" target="_blank" rel="noopener"><IconBrandWhatsapp :size="16" />{{ t('site.chat.waWrite') }}</a>
      </div>
    </div>

    <div v-else-if="card.type === 'cap'" class="fc">
      <b>{{ t('site.chat.capH') }}</b>
      <span class="small">{{ t('site.chat.capP') }}</span>
      <a class="call" :href="telHref(settings?.phone ?? '')"><IconPhone :size="20" />{{ settings?.phone }}</a>
      <a class="pill wa sm" :href="`https://wa.me/${(settings?.whatsapp ?? '').replace(/\D/g, '')}`" target="_blank" rel="noopener"><IconBrandWhatsapp :size="16" />WhatsApp</a>
    </div>
  </div>
</template>
