<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { IconAdjustmentsHorizontal, IconChevronDown, IconInfoCircle, IconMessageCircle, IconSearch } from '@tabler/icons-vue'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { vPress } from '@/ui/press'
import { api } from '@/site/api'
import type { Make, PartFilters, Section, SectionKind } from '@/site/api/types'
import { useLoad, useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import LoadView from '@/site/components/LoadView.vue'
import PartCard from '@/site/components/PartCard.vue'
import SiteLink from '@/site/components/SiteLink.vue'

/**
 * P4 — Parts `/parts` and Accessories `/accessories` (the same page, its own sections): filters make → model, section →
 * kind, a search by name or code (an old code finds its part); every part with a sale price, not archived, its availability
 * (D-AS-45 Q4, B-SITE-14); the quiet line «Ճշգրիտ համապատասխանությունը հաստատում ենք վաճառքից առաջ».
 */
const props = defineProps<{ locale: string; query: Record<string, string>; section: SectionKind }>()
const { t, tx, href } = useSite()
const makes = ref<Make[]>([])
const sections = ref<Section[]>([])
onMounted(() => {
  api.makes().then((m) => (makes.value = m)).catch(() => {})
  api.sections().then((s) => (sections.value = s.filter((x) => x.kind === props.section))).catch(() => {})
})
const base = computed(() => (props.section === 'accessories' ? '/accessories' : '/parts'))
const title = computed(() => t(props.section === 'accessories' ? 'site.parts.accTitle' : 'site.parts.title'))
const num = (v?: string) => (v && /^\d+$/.test(v) ? Number(v) : undefined)
const filters = computed<PartFilters>(() => ({
  section: props.section,
  make: num(props.query.make),
  model: num(props.query.model),
  section_id: num(props.query.section_id),
  kind_id: num(props.query.kind_id),
  q: props.query.q,
  page: num(props.query.page),
}))
const parts = useLoad(() => api.parts.list(filters.value), [() => props.query])

const draft = reactive({ make: '', model: '', section_id: '', kind_id: '', q: '' })
watch(() => props.query, (q) => Object.assign(draft, { make: q.make ?? '', model: q.model ?? '', section_id: q.section_id ?? '', kind_id: q.kind_id ?? '', q: q.q ?? '' }), { immediate: true })
const models = computed(() => makes.value.find((m) => String(m.id) === draft.make)?.models ?? [])
const kinds = computed(() => sections.value.find((s) => String(s.id) === draft.section_id)?.kinds ?? [])
const open = ref(false)
const active = computed(() => Object.keys(props.query).filter((k) => k !== 'page').length)

function visit(q: Record<string, string>) {
  router.get(href(base.value), q, { preserveState: true, preserveScroll: true, replace: true })
}
function apply() {
  const q = Object.fromEntries(Object.entries(draft).map(([k, v]) => [k, v.trim()]).filter(([, v]) => v)) as Record<string, string>
  open.value = false
  visit(q)
}
const clear = () => visit({})
const page = (p: number) => visit({ ...props.query, page: String(p) })
const pages = computed(() => (parts.data.value ? Math.ceil(parts.data.value.total / parts.data.value.per_page) : 1))
</script>

<template>
  <Head :title="title" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><span>{{ title }}</span></nav>
    <div class="row between wrapx"><h1>{{ title }}</h1><span v-if="parts.data.value">{{ t('site.common.shownParts', { n: parts.data.value.total }) }}</span></div>
    <div class="sp20" />
    <form class="searchrow" role="search" @submit.prevent="apply">
      <input v-model="draft.q" class="in" type="search" maxlength="100" :placeholder="t('site.parts.q')" :aria-label="t('site.parts.qLabel')" />
      <button v-press type="submit" class="pill"><IconSearch :size="16" /><span class="hide-m">{{ t('site.common.search') }}</span></button>
    </form>
    <div class="sp20" />
    <div class="fbar"><button v-press type="button" class="pill ol sm" :aria-expanded="open" aria-controls="part-filters" @click="open = !open"><IconAdjustmentsHorizontal :size="16" />{{ t('site.common.filters') }}{{ active ? ` · ${active}` : '' }}</button></div>
    <div class="cat">
      <form id="part-filters" class="flt" :class="{ open }" @submit.prevent="apply">
        <div class="fh"><span>{{ t('site.common.filters') }}</span><button v-if="active" type="button" @click="clear">{{ t('site.common.reset') }}</button></div>
        <label class="lbl">{{ t('site.common.make') }}<span class="sel"><select v-model="draft.make" class="in" @change="draft.model = ''"><option value="">{{ t('site.common.any') }}</option><option v-for="m in makes" :key="m.id" :value="String(m.id)">{{ m.name }}</option></select><IconChevronDown :size="12" /></span></label>
        <label class="lbl">{{ t('site.common.model') }}<span class="sel"><select v-model="draft.model" class="in" :disabled="!models.length"><option value="">{{ t('site.common.anyModel') }}</option><option v-for="m in models" :key="m.id" :value="String(m.id)">{{ m.name }}</option></select><IconChevronDown :size="12" /></span></label>
        <label class="lbl">{{ t('site.parts.section') }}<span class="sel"><select v-model="draft.section_id" class="in" @change="draft.kind_id = ''"><option value="">{{ t('site.common.any') }}</option><option v-for="s in sections" :key="s.id" :value="String(s.id)">{{ tx(s.name) }}</option></select><IconChevronDown :size="12" /></span></label>
        <label class="lbl">{{ t('site.parts.kind') }}<span class="sel"><select v-model="draft.kind_id" class="in" :disabled="!kinds.length"><option value="">{{ t('site.common.any') }}</option><option v-for="k in kinds" :key="k.id" :value="String(k.id)">{{ tx(k.name) }}</option></select><IconChevronDown :size="12" /></span></label>
        <button v-press type="submit" class="pill full">{{ t('site.common.apply') }}</button>
      </form>
      <div class="col g20">
        <div class="note"><IconInfoCircle :size="16" /><span>{{ t('site.common.exactFit') }}</span></div>
        <LoadView :state="parts.state.value" :slow="parts.slow.value" @reload="parts.reload">
          <div v-if="parts.data.value?.data.length" class="g3"><PartCard v-for="p in parts.data.value.data" :key="p.id" :part="p" /></div>
          <div v-else class="empty">
            <h3>{{ t('site.parts.empty') }}</h3><p>{{ t('site.parts.emptyP') }}</p>
            <div class="row wrapx"><button v-press type="button" class="pill" @click="clear">{{ t('site.cars.clear') }}</button><button v-press type="button" class="pill ol" @click="openChat({ action: { type: 'purpose', purpose: 'part' }, label: t('site.chat.p.part') })"><IconMessageCircle :size="16" />{{ t('site.common.askChat') }}</button></div>
          </div>
          <nav v-if="pages > 1" class="pag" :aria-label="title"><button v-for="p in pages" :key="p" v-press type="button" :class="{ on: p === parts.data.value?.page }" :aria-current="p === parts.data.value?.page ? 'page' : undefined" :aria-label="t('site.common.page', { n: p })" @click="page(p)">{{ p }}</button></nav>
        </LoadView>
      </div>
    </div>
    <div class="endgap" />
  </div></div>
</template>
