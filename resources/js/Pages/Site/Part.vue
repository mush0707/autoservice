<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { IconCircleCheck, IconClock, IconMessageCircle, IconPhoto, IconShoppingCart } from '@tabler/icons-vue'
import { computed, ref } from 'vue'
import { vPress } from '@/ui/press'
import { api } from '@/site/api'
import type { Part, SiteRequest } from '@/site/api/types'
import { money } from '@/site/format'
import { useLoad, useSettings, useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import LoadView from '@/site/components/LoadView.vue'
import PartCard from '@/site/components/PartCard.vue'
import PartOrder from '@/site/components/PartOrder.vue'
import SiteLink from '@/site/components/SiteLink.vue'
import SiteModal from '@/site/components/SiteModal.vue'

/**
 * P5 — a part: photos, name, codes (and the old ones), «Նշված է այս մոդելների համար», the price, the availability;
 * «Պատվիրել» → P9's window (B-SITE-17); «Հարցնել չաթում» (A3 with the part). A part that lost its price or was archived →
 * 410 with the search (B-SITE-14).
 */
const props = defineProps<{ locale: string; id: number }>()
const { t, tx, href } = useSite()
const settings = useSettings()
const part = useLoad<Part>(() => api.parts.get(props.id))
const similar = useLoad(() => api.parts.list({}))
const sim = computed(() => {
  const p = part.data.value
  return similar.data.value?.data.filter((x) => p && x.id !== p.id && x.section_id === p.section_id).slice(0, 3) ?? []
})
const ordering = ref(false)
const busy = ref(false)
const sent = ref<SiteRequest | null>(null)
const q = ref('')
</script>

<template>
  <Head :title="part.data.value ? tx(part.data.value.name) : t('site.parts.title')" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><SiteLink to="/parts">{{ t('site.parts.title') }}</SiteLink><span v-if="part.data.value">/</span><span v-if="part.data.value">{{ tx(part.data.value.name) }}</span></nav>
    <LoadView :state="part.state.value" :slow="part.slow.value" skeleton="page" @reload="part.reload">
      <template v-if="part.data.value">
        <div class="pp">
          <div class="gal"><div class="main"><IconPhoto :size="96" stroke="1" /></div></div>
          <div class="col g20">
            <h1>{{ tx(part.data.value.name) }}</h1>
            <dl class="kv">
              <dt>{{ t('site.common.code') }}</dt><dd>{{ part.data.value.code }}</dd>
              <template v-if="part.data.value.old_codes.length"><dt>{{ t('site.parts.oldCodes') }}</dt><dd>{{ part.data.value.old_codes.join(', ') }}</dd></template>
            </dl>
            <div class="pbox">
              <span class="small">{{ t('site.common.price') }}</span>
              <span class="pv">{{ money(part.data.value.price) }}</span>
              <span v-if="part.data.value.in_stock" class="avail ok"><IconCircleCheck :size="14" />{{ t('site.common.inStock') }}</span>
              <span v-else class="avail ord"><IconClock :size="14" />{{ t('site.common.bringDays', { min: settings?.parts_days.min ?? 7, max: settings?.parts_days.max ?? 14 }) }}</span>
            </div>
            <div class="row wrapx">
              <button v-press type="button" class="pill lg" @click="ordering = true"><IconShoppingCart :size="20" />{{ t('site.parts.order') }}</button>
              <button v-press type="button" class="pill ol lg" @click="openChat({ action: { type: 'about_part', part_id: part.data.value.id }, label: tx(part.data.value.name) })"><IconMessageCircle :size="20" />{{ t('site.common.askChat') }}</button>
            </div>
            <span class="small">{{ t('site.parts.svcNote') }}</span>
            <div class="col"><h3>{{ t('site.parts.models') }}</h3>
              <ul class="mlist"><li v-for="m in part.data.value.models" :key="m.model"><b>{{ m.make }} {{ m.model }}</b><span>{{ m.years }}</span></li></ul>
            </div>
            <div class="note"><span>{{ t('site.common.exactFit') }}</span></div>
          </div>
        </div>
        <div v-if="sim.length" class="sec"><h2>{{ t('site.parts.similar') }}</h2><div class="sp20" /><div class="g3"><PartCard v-for="p in sim" :key="p.id" :part="p" /></div></div>
        <SiteModal :open="ordering" :title="t('site.order.title')" :busy="busy" @close="ordering = false">
          <PartOrder :part="part.data.value" @done="sent = $event" />
        </SiteModal>
      </template>
      <template #other>
        <div class="errp">
          <span class="code">{{ part.state.value === 'gone' ? 410 : 404 }}</span>
          <h1>{{ t('site.parts.goneH') }}</h1>
          <p class="lead">{{ t('site.parts.goneP') }}</p>
          <form class="searchrow" role="search" :action="href('/parts')" method="get">
            <input v-model="q" name="q" class="in" type="search" :placeholder="t('site.parts.q')" :aria-label="t('site.parts.qLabel')" />
            <button v-press type="submit" class="pill">{{ t('site.common.search') }}</button>
          </form>
        </div>
      </template>
    </LoadView>
    <div class="endgap" />
  </div></div>
</template>
