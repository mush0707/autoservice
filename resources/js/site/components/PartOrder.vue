<script setup lang="ts">
import { IconCircleCheck, IconMinus, IconPlus, IconTool } from '@tabler/icons-vue'
import { computed, ref } from 'vue'
import { vPress } from '@/ui/press'
import type { Part, SiteRequest } from '../api/types'
import { MAX_QUANTITY } from '../api/mock/requests'
import { money } from '../format'
import { useSite } from '../useSite'
import RequestDone from './RequestDone.vue'
import RequestForm from './RequestForm.vue'

/**
 * P9 — a part ordered (D-AS-45 Q1 (a): a request now, the bank later): «Փոխարինենք մեր սերվիսում» with the benefits →
 * «Պահեստամաս + տեղադրում» (a day) or «Միայն պահեստամասը» (pick-up at the service, Q5 (a)) and the quantity → the summary
 * with the part's total (the installation without a price, Q4 (a)) → «Ուղարկել հայտը» → `part_order` H-0001 (B-SITE-17, -18).
 * The same steps in the part's window and inside the chat (A3).
 */
const props = withDefaults(defineProps<{ part: Part; compact?: boolean; conversation?: string | null }>(), { compact: false, conversation: null })
const emit = defineEmits<{ done: [request: SiteRequest]; busy: [boolean] }>()
const { t, tx, list } = useSite()
const step = ref<'offer' | 'sum' | 'done'>('offer')
const withService = ref<boolean | null>(null)
const qty = ref(1)
const done = ref<SiteRequest | null>(null)
const whole = computed(() => props.part.unit !== 'l')
const total = computed(() => Math.round(props.part.price * qty.value))
function setQty(v: number) {
  const n = whole.value ? Math.round(v) : Math.round(v * 10) / 10
  qty.value = Math.min(MAX_QUANTITY, Math.max(whole.value ? 1 : 0.1, Number.isFinite(n) ? n : 1))
}
/** The summary's form is made once and kept: «Հետ» never throws away the name and phone typed (B-NEVER-7). */
const formMade = ref(false)
function toSum() {
  formMade.value = true
  step.value = 'sum'
}
function finish(r: SiteRequest) {
  done.value = r
  step.value = 'done'
  emit('done', r)
}
</script>

<template>
  <div class="col" :class="{ g20: !compact }">
    <template v-if="step === 'offer'">
      <div class="fc ofr">
        <div class="row"><span class="oi"><IconTool :size="22" /></span><b>{{ t('site.order.offerH') }}</b></div>
        <span>{{ t('site.order.offerP') }}</span>
        <div class="bdgs"><span v-for="b in list('site.order.badges')" :key="b" class="bdg"><IconCircleCheck :size="12" />{{ b }}</span></div>
      </div>
      <div class="col" role="radiogroup" :aria-label="t('site.order.offerH')">
        <button v-press type="button" role="radio" class="opt" :class="{ on: withService === true }" :aria-checked="withService === true" @click="withService = true">
          <span><b>{{ t('site.order.both') }}</b><span class="small">{{ t('site.order.bothP') }}</span></span>
        </button>
        <button v-press type="button" role="radio" class="opt" :class="{ on: withService === false }" :aria-checked="withService === false" @click="withService = false">
          <span><b>{{ t('site.order.only') }}</b><span class="small">{{ t('site.order.onlyP') }}</span></span>
        </button>
      </div>
      <div class="row between">
        <span class="lbl">{{ t('site.order.qty') }}</span>
        <span class="stepper">
          <button v-press type="button" class="ib" :aria-label="t('site.order.less')" :disabled="qty <= (whole ? 1 : 0.1)" @click="setQty(qty - (whole ? 1 : 0.5))"><IconMinus :size="16" /></button>
          <input class="in" inputmode="decimal" :value="qty" :aria-label="t('site.order.qty')" @change="setQty(Number(($event.target as HTMLInputElement).value.replace(',', '.')))" />
          <button v-press type="button" class="ib" :aria-label="t('site.order.moreQty')" :disabled="qty >= MAX_QUANTITY" @click="setQty(qty + (whole ? 1 : 0.5))"><IconPlus :size="16" /></button>
        </span>
      </div>
      <button v-press type="button" class="pill full" :disabled="withService === null" @click="toSum">{{ t('site.order.next') }}</button>
    </template>
    <div v-if="formMade" v-show="step === 'sum'" class="col" :class="{ g20: !compact }">
      <div class="fc">
        <span class="fh">{{ t('site.order.sumH') }}</span>
        <div class="oln"><span>{{ tx(part.name) }} × {{ qty }} {{ t(`site.common.units.${part.unit}`) }}</span><b>{{ money(total) }}</b></div>
        <div v-if="withService" class="oln"><span>{{ t('site.order.install') }}</span><b>{{ t('site.order.installPrice') }}</b></div>
        <div v-else class="oln"><span>{{ t('site.order.pickup') }}</span><b>{{ t('site.order.pickupV') }}</b></div>
        <div class="oln tot"><span>{{ t('site.order.total') }}</span><b>{{ money(total) }}</b></div>
        <span class="small">{{ t('site.order.priceKept') }} {{ t('site.order.payLater') }}</span>
      </div>
      <RequestForm kind="part_order" :part-id="part.id" :quantity="qty" :with-service="!!withService" compact :conversation="conversation" @done="finish" @busy="emit('busy', $event)" />
      <button v-press type="button" class="pill ol sm" @click="step = 'offer'">{{ t('site.common.back') }}</button>
    </div>
    <RequestDone v-if="step === 'done' && done && !compact" :request="done" />
  </div>
</template>
