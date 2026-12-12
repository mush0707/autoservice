<script setup lang="ts">
import { IconAlertTriangle, IconChevronDown, IconSend } from '@tabler/icons-vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { vPress } from '@/ui/press'
import { api, fieldErrors } from '../api'
import type { Car, DayPart, RequestKind, ServiceGroup, SiteRequest } from '../api/types'
import { telHref, today } from '../format'
import { useSettings, useSite } from '../useSite'

/**
 * A visitor's request (P8; P9's last step; the chat's booking — A4): name, phone (required, normalised as the clients'),
 * the day and part of the day where a time is asked (Q3 (a)), a message. One press sends once (B-BASE-12); a refusal
 * stands on its field (G-UX-05, B-SITE-15); a lost connection keeps what was typed and offers «Փորձել նորից» or the phone.
 */
const props = withDefaults(
  defineProps<{
    kind: RequestKind
    carId?: number | null
    serviceId?: number | null
    partId?: number | null
    quantity?: number | null
    withService?: boolean
    compact?: boolean
    conversation?: string | null
  }>(),
  { carId: null, serviceId: null, partId: null, quantity: null, withService: false, compact: false, conversation: null },
)
const emit = defineEmits<{ done: [request: SiteRequest]; busy: [boolean] }>()
const { t, tx } = useSite()
const settings = useSettings()

const form = reactive({
  name: '',
  phone: '',
  day: '',
  day_part: '' as DayPart | '',
  message: '',
  car_id: props.carId ? String(props.carId) : '',
  service_id: props.serviceId ? String(props.serviceId) : '',
})
const errors = ref<Record<string, string>>({})
const pending = ref(false)
const failed = ref(false)
const cars = ref<Car[]>([])
const groups = ref<ServiceGroup[]>([])

const needsDay = computed(() => props.kind === 'test_drive' || props.kind === 'service_booking' || (props.kind === 'part_order' && props.withService))
const needsCar = computed(() => ['test_drive', 'car_order', 'car_preorder'].includes(props.kind) && !props.carId)
const needsService = computed(() => props.kind === 'service_booking' && !props.serviceId)
const uid = Math.random().toString(36).slice(2, 8)

onMounted(() => {
  if (needsCar.value) api.cars.list({ page: 1 }).then(async (p) => {
    const rest = p.total > p.per_page ? (await api.cars.list({ page: 2 })).data : []
    cars.value = [...p.data, ...rest]
  }).catch(() => {})
  if (needsService.value) api.services.list().then((g) => (groups.value = g)).catch(() => {})
})

async function submit() {
  if (pending.value) return
  pending.value = true
  emit('busy', true)
  failed.value = false
  errors.value = {}
  try {
    const r = await api.requests.create({
      kind: props.kind,
      name: form.name.trim(),
      phone: form.phone,
      car_id: form.car_id ? Number(form.car_id) : null,
      service_id: form.service_id ? Number(form.service_id) : null,
      part_id: props.partId,
      quantity: props.quantity,
      with_service: props.withService,
      day: needsDay.value ? form.day || null : null,
      day_part: needsDay.value ? form.day_part || null : null,
      message: form.message.trim() || null,
      conversation_id: props.conversation,
    })
    emit('done', r)
  } catch (e) {
    const f = fieldErrors(e)
    if (f) errors.value = f
    else failed.value = true
  } finally {
    pending.value = false
    emit('busy', false)
  }
}
const id = (f: string) => `rq-${uid}-${f}`
/** G-UX-05: a refusal whose field this form does not draw (in this mode) is said in the form's alert. */
const DRAWN = computed(() => ['name', 'phone', 'quantity', ...(needsDay.value ? ['day', 'day_part'] : []), ...(needsCar.value ? ['car_id'] : []), ...(needsService.value ? ['service_id'] : []), ...(props.compact ? [] : ['message'])])
const loose = computed(() => Object.entries(errors.value).filter(([k]) => !DRAWN.value.includes(k)).map(([, v]) => v))
</script>

<template>
  <form class="col" :class="compact ? '' : 'g20'" novalidate @submit.prevent="submit">
    <label v-if="needsCar" class="lbl">{{ t('site.req.car') }}
      <span class="sel">
        <select v-model="form.car_id" class="in" :class="{ err: errors.car_id }" :aria-invalid="!!errors.car_id" :aria-describedby="errors.car_id ? id('car') : undefined">
          <option value="">{{ t('site.req.pickCar') }}</option>
          <option v-for="c in cars" :key="c.id" :value="String(c.id)">{{ c.make }} {{ c.model }} · {{ c.year }}</option>
        </select><IconChevronDown :size="12" />
      </span>
      <span v-if="errors.car_id" :id="id('car')" class="ferr">{{ errors.car_id }}</span>
    </label>
    <label v-if="needsService" class="lbl">{{ t('site.req.service') }}
      <span class="sel">
        <select v-model="form.service_id" class="in" :class="{ err: errors.service_id }" :aria-invalid="!!errors.service_id">
          <option value="">{{ t('site.req.pickService') }}</option>
          <optgroup v-for="g in groups" :key="g.id" :label="tx(g.name)">
            <option v-for="s in g.services" :key="s.id" :value="String(s.id)">{{ tx(s.name) }}</option>
          </optgroup>
        </select><IconChevronDown :size="12" />
      </span>
      <span v-if="errors.service_id" class="ferr">{{ errors.service_id }}</span>
    </label>
    <div v-if="needsDay" :class="compact ? 'fr2' : 'f2'">
      <label class="lbl">{{ t('site.req.day') }}
        <input v-model="form.day" type="date" class="in" :min="today()" :class="{ err: errors.day }" :aria-invalid="!!errors.day" :aria-describedby="errors.day ? id('day') : undefined" />
        <span v-if="errors.day" :id="id('day')" class="ferr">{{ errors.day }}</span>
      </label>
      <div class="lbl" role="group" :aria-label="t('site.req.dayPart')">{{ t('site.req.dayPart') }}
        <span class="seg">
          <button v-press type="button" :class="{ on: form.day_part === 'morning' }" :aria-pressed="form.day_part === 'morning'" @click="form.day_part = 'morning'">{{ t('site.req.morning') }}</button>
          <button v-press type="button" :class="{ on: form.day_part === 'afternoon' }" :aria-pressed="form.day_part === 'afternoon'" @click="form.day_part = 'afternoon'">{{ t('site.req.afternoon') }}</button>
        </span>
        <span v-if="errors.day_part" class="ferr">{{ errors.day_part }}</span>
      </div>
    </div>
    <div :class="compact ? 'fr2' : 'f2'">
      <label class="lbl">{{ t('site.req.name') }}
        <input v-model="form.name" class="in" autocomplete="name" maxlength="100" :class="{ err: errors.name }" />
        <span v-if="errors.name" class="ferr">{{ errors.name }}</span>
      </label>
      <label class="lbl">{{ t('site.req.phone') }}
        <input v-model="form.phone" class="in" type="tel" inputmode="tel" autocomplete="tel" :placeholder="t('site.req.phoneHint')" :class="{ err: errors.phone }" :aria-invalid="!!errors.phone" :aria-describedby="errors.phone ? id('phone') : undefined" />
        <span v-if="errors.phone" :id="id('phone')" class="ferr">{{ errors.phone }}</span>
      </label>
    </div>
    <span v-if="errors.quantity" class="ferr">{{ errors.quantity }}</span>
    <label v-if="!compact" class="lbl">{{ t('site.req.message') }}
      <textarea v-model="form.message" class="in ta" maxlength="1000" :class="{ err: errors.message }" />
      <span v-if="errors.message" class="ferr">{{ errors.message }}</span>
    </label>
    <div v-if="loose.length" class="alert" role="alert"><IconAlertTriangle :size="20" /><span>{{ loose.join(' ') }}</span></div>
    <div v-if="failed" class="alert" role="alert">
      <IconAlertTriangle :size="20" />
      <span><b>{{ t('site.req.failH') }}</b><br />{{ t('site.req.failP') }} <a :href="telHref(settings?.phone ?? '')">{{ settings?.phone }}</a></span>
    </div>
    <button v-press type="submit" class="pill" :class="{ full: compact, lg: !compact }" :disabled="pending" :aria-busy="pending">
      <IconSend :size="18" />{{ failed ? t('site.req.retry') : t('site.req.submit') }}
    </button>
    <span v-if="!compact" class="small">{{ t('site.req.consent') }}</span>
  </form>
</template>
