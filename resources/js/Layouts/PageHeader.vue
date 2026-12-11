<script setup lang="ts">
/** Tabler's page header: the breadcrumb, the title (with its state beside it — the slot `badge`), an optional line under
 *  it (`sub`), the actions (B-HEADER-1). `mono`: a title that is a number or a code (an order's «P-0007» — AS-009).
 *  B-LAYOUT-11 (AS-012): the breadcrumb is one line; when the header's whole row is too short for it, only its parent
 *  stands as a back link («‹ Պահեստ»). The title's column takes its content's width first, so the actions wrap under the
 *  title before they squeeze it. */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link } from '@inertiajs/vue3'
import { IconChevronLeft } from '@tabler/icons-vue'
import { backCrumb, crumbsFit, type Crumb } from '@/ui/fit'
export type { Crumb }
const props = defineProps<{ title: string; crumbs?: Crumb[]; sub?: string; mono?: boolean }>()
const { t } = useI18n()

const row = ref<HTMLElement | null>(null)
const main = ref<HTMLElement | null>(null)
const measure = ref<HTMLElement | null>(null)
const fits = ref(true)
const back = computed(() => backCrumb(props.crumbs))
const compact = computed(() => !fits.value && !!back.value)
/** The room is the row's whole width less the title column's own padding: the width the crumbs get when the actions
 *  have wrapped under the title. */
function check() {
  if (!row.value || !main.value || !measure.value) return
  const cs = getComputedStyle(main.value)
  const room = row.value.clientWidth - (parseFloat(cs.paddingLeft) || 0) - (parseFloat(cs.paddingRight) || 0)
  fits.value = crumbsFit(measure.value.scrollWidth, room)
}
let ro: ResizeObserver | null = null
onMounted(() => {
  check()
  if (typeof ResizeObserver !== 'undefined' && row.value) {
    ro = new ResizeObserver(check)
    ro.observe(row.value)
    // the path's own width changes too (a late web font, a text size): the measured copy is max-content
    if (measure.value) ro.observe(measure.value)
  }
})
onBeforeUnmount(() => ro?.disconnect())
watch(() => props.crumbs, () => requestAnimationFrame(check), { deep: true })
</script>

<template>
  <div class="page-header d-print-none">
    <div class="container-xl">
      <div ref="row" class="row g-2 align-items-center tb-header-row">
        <div ref="main" class="col tb-header-main">
          <template v-if="crumbs?.length">
            <!-- the whole path, measured unseen on one line (B-LAYOUT-11) -->
            <div class="tb-crumbs-probe" aria-hidden="true">
              <ol ref="measure" class="breadcrumb breadcrumb-arrows tb-crumbs tb-crumbs-measure">
                <li v-for="(c, i) in crumbs" :key="i" class="breadcrumb-item" :class="{ active: !c.to }">{{ c.label }}</li>
              </ol>
            </div>
            <Link v-if="compact && back" :href="back.to" class="tb-crumb-back tb-hit mb-1" :aria-label="t('nav.backTo', { label: back.label })">
              <IconChevronLeft :size="16" aria-hidden="true" />{{ back.label }}
            </Link>
            <ol v-else class="breadcrumb breadcrumb-arrows tb-crumbs mb-1" aria-label="breadcrumb">
              <li v-for="(c, i) in crumbs" :key="i" class="breadcrumb-item" :class="{ active: !c.to }" :aria-current="!c.to ? 'page' : undefined">
                <Link v-if="c.to" :href="c.to">{{ c.label }}</Link>
                <template v-else>{{ c.label }}</template>
              </li>
            </ol>
          </template>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <h2 class="page-title" :class="{ 'font-monospace': mono }">{{ title }}</h2>
            <slot name="badge" />
          </div>
          <div v-if="sub" class="text-secondary mt-1 tb-header-sub">{{ sub }}</div>
        </div>
        <div v-if="$slots.actions" class="col-auto ms-auto d-print-none">
          <div class="btn-list"><slot name="actions" /></div>
        </div>
      </div>
    </div>
  </div>
</template>
