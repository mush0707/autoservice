<script setup lang="ts">
/** «1–20 of 57» and the pages: first, last, the current ±1, gaps as «…». */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconChevronLeft, IconChevronRight } from '@tabler/icons-vue'
import { pageList } from './logic/table'

const props = defineProps<{ pages: number; total: number; from: number; to: number }>()
const page = defineModel<number>('page', { required: true })
const { t } = useI18n()
const list = computed(() => pageList(page.value, props.pages))
function go(p: number) {
  page.value = Math.min(Math.max(1, p), props.pages)
}
</script>

<template>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <p class="m-0 text-secondary tb-num">{{ t('ui.pageOf', { from, to, total }) }}</p>
    <ul v-if="pages > 1" class="pagination m-0 ms-auto">
      <li class="page-item" :class="{ disabled: page <= 1 }">
        <button type="button" class="page-link" :aria-label="t('ui.prev')" :title="t('ui.prev')" :disabled="page <= 1" @click="go(page - 1)">
          <IconChevronLeft :size="16" />
        </button>
      </li>
      <li v-for="(p, i) in list" :key="p ?? `gap${i}`" class="page-item" :class="{ active: p === page, disabled: p === null }">
        <span v-if="p === null" class="page-link">…</span>
        <button v-else type="button" class="page-link tb-num" :aria-label="t('ui.page', { n: p })" :aria-current="p === page ? 'page' : undefined" @click="go(p)">
          {{ p }}
        </button>
      </li>
      <li class="page-item" :class="{ disabled: page >= pages }">
        <button type="button" class="page-link" :aria-label="t('ui.next')" :title="t('ui.next')" :disabled="page >= pages" @click="go(page + 1)">
          <IconChevronRight :size="16" />
        </button>
      </li>
    </ul>
  </div>
</template>
