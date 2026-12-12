<script setup lang="ts">
import { IconChevronDown, IconSearch } from '@tabler/icons-vue'
import { router } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import { afterPress } from '@/ui/motion'
import { vPress } from '@/ui/press'
import { api } from '../api'
import type { Make } from '../api/types'
import { useSite } from '../useSite'

/**
 * The quick car search in the assistant's bubble (P1, D-PX-995 — selects only): make · model · year · price from–to ·
 * «Սրահում» · «Փնտրել» → the cars' page filtered (B-SITE-13).
 */
withDefaults(defineProps<{ tail?: boolean }>(), { tail: false })
const { t, href } = useSite()
const makes = ref<Make[]>([])
const make = ref('')
const model = ref('')
const year = ref('')
const from = ref('')
const to = ref('')
const showroom = ref(true)
const years = Array.from({ length: 6 }, (_, i) => new Date().getFullYear() - i)
const models = computed(() => makes.value.find((m) => String(m.id) === make.value)?.models ?? [])
onMounted(() => api.makes().then((m) => (makes.value = m)).catch(() => {}))

/** «16 900 000» or «16900000» → digits; anything else is left out. */
const digits = (v: string) => v.replace(/\D/g, '')

function search() {
  const q = new URLSearchParams()
  if (make.value) q.set('make', make.value)
  if (model.value) q.set('model', model.value)
  if (year.value) q.set('year', year.value)
  if (digits(from.value)) q.set('price_from', digits(from.value))
  if (digits(to.value)) q.set('price_to', digits(to.value))
  if (showroom.value) q.set('showroom', '1')
  const s = q.toString()
  afterPress(() => router.visit(href('/cars') + (s ? `?${s}` : '')))
}
</script>

<template>
  <form class="scard" @submit.prevent="search">
    <svg v-if="tail" class="btl" viewBox="0 0 26 22" aria-hidden="true"><path d="M0 0 C8 2 16 10 26 22 C16 16 8 14 0 14 Z" /></svg>
    <span class="sct">{{ t('site.home.searchT') }}</span>
    <div class="fr">
      <span class="sel">
        <select v-model="make" class="in" :aria-label="t('site.common.make')" @change="model = ''">
          <option value="">{{ t('site.common.make') }}: {{ t('site.common.any') }}</option>
          <option v-for="m in makes" :key="m.id" :value="String(m.id)">{{ m.name }}</option>
        </select><IconChevronDown :size="12" />
      </span>
      <span class="sel">
        <select v-model="model" class="in" :aria-label="t('site.common.model')" :disabled="!models.length">
          <option value="">{{ t('site.common.anyModel') }}</option>
          <option v-for="m in models" :key="m.id" :value="String(m.id)">{{ m.name }}</option>
        </select><IconChevronDown :size="12" />
      </span>
      <span class="sel">
        <select v-model="year" class="in" :aria-label="t('site.common.year')">
          <option value="">{{ t('site.common.anyYear') }}</option>
          <option v-for="y in years" :key="y" :value="String(y)">{{ y }}</option>
        </select><IconChevronDown :size="12" />
      </span>
    </div>
    <div class="pr2">
      <input v-model="from" class="in" inputmode="numeric" :placeholder="t('site.common.priceFrom')" :aria-label="t('site.common.priceFrom')" />
      <input v-model="to" class="in" inputmode="numeric" :placeholder="t('site.common.priceTo')" :aria-label="t('site.common.priceTo')" />
    </div>
    <div class="row between">
      <label class="chk"><input v-model="showroom" type="checkbox" />{{ t('site.common.inShowroom') }}</label>
      <button v-press type="submit" class="pill sm"><IconSearch :size="16" />{{ t('site.common.search') }}</button>
    </div>
  </form>
</template>
