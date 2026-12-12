<script setup lang="ts">
/**
 * The CSV import (C7) in three steps — the files, the dry run, the apply (the approved design's wide window; B-IMPORT-*
 * as amended by AS-003 and AS-017). The files are the person's (B-IMPORT-2, AS-017): one `.csv` per kind — Պահեստամասեր,
 * Նյութեր, Աքսեսուարներ — each its `TFileDrop` (a drop on a desktop / tablet, the button everywhere — B-FILE-1) with
 * «Ներբեռնել նմուշ» beside it (B-IMPORT-9); at least one file to go on. A refusal of the server stands under its kind
 * (B-FILE-3, G-UX-05). The check sends the files; the server keeps them under a token and runs the import in one
 * transaction rolled back, reporting new, updated, unchanged and the errors (each with its file, row and what to fix);
 * «Կիրառել N տող» sends only the token — the same files, never others (B-IMPORT-5); the rows with errors are left out and
 * named, the rest go in (B-IMPORT-4 as amended). «Հետ» or leaving drops the checked files on the server; leaving a checked,
 * not applied import asks the guard first (B-IMPORT-7). The result's step and counts fade in (B-IMPORT-8).
 */
import { computed, reactive, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { IconDownload } from '@tabler/icons-vue'
import { PHONE, TButton, TFileDrop, TModal, TSteps, useMedia, useToasts, vPress } from '@/ui'
import { IMPORT_KINDS, canCheck, checkData, kindOfFile, noFiles, oversized, sampleUrl, splitErrors, type ImportKind } from './importFiles'
import { useWh } from './useWh'
import type { ImportReport } from './types'

const open = defineModel<boolean>('open', { default: false })
const { t } = useWh()
const toasts = useToasts()
const phone = useMedia(PHONE)

type Step = 'files' | 'report' | 'done'
const stepNow = ref<Step>('files')
const report = ref<ImportReport | null>(null)
const files = reactive(noFiles())
const errors = ref<Record<string, string | undefined>>({})
const processing = ref(false)
const refused = computed(() => splitErrors(errors.value))

watch(open, (o) => {
  if (o) {
    stepNow.value = 'files'
    report.value = null
    Object.assign(files, noFiles())
    errors.value = {}
  } else if (stepNow.value === 'report') {
    discard()
  }
})
/** A file chosen again or removed: its kind's refusal goes with the old file. */
for (const k of IMPORT_KINDS) watch(() => files[k], () => (errors.value = { ...errors.value, [k]: undefined }))

const visit = { preserveScroll: true, preserveState: true }
function check() {
  if (!canCheck(files) || processing.value) return
  const big = oversized(files)
  if (big.length) {
    errors.value = Object.fromEntries(big.map((k) => [k, t('wh.import.tooBig', { kind: kindLabel(k) })]))
    return
  }
  processing.value = true
  errors.value = {}
  router.post('/warehouse/import', checkData(files), {
    ...visit,
    forceFormData: true,
    onSuccess: (p) => {
      report.value = (p.props.flash as { report?: ImportReport } | null)?.report ?? null
      stepNow.value = 'report'
    },
    onError: (e) => (errors.value = e),
    onFinish: () => (processing.value = false),
  })
}
function apply() {
  if (!report.value?.token || processing.value) return
  processing.value = true
  router.post('/warehouse/import', { apply: true, token: report.value.token }, {
    ...visit,
    onSuccess: (p) => {
      const r = (p.props.flash as { report?: ImportReport } | null)?.report ?? null
      report.value = r
      stepNow.value = 'done'
      if (r) toasts.show(r.errors.length ? 'warning' : 'success', t('wh.import.done'), t('wh.import.doneText', counts(r)))
    },
    onError: (e) => (errors.value = e),
    onFinish: () => (processing.value = false),
  })
}
/** The checked files leave the server: back to the files, or the window closed before the apply (B-IMPORT-5, -7). */
function discard() {
  const token = report.value?.token
  if (token) router.delete(`/warehouse/import/${token}`, { ...visit, only: ['flash'] })
}
function back() {
  discard()
  report.value = null
  errors.value = {}
  stepNow.value = 'files'
}

const counts = (r: ImportReport) => ({ new: r.new, updated: r.updated, unchanged: r.unchanged, errors: r.errors.length })
const toApply = computed(() => (report.value ? report.value.new + report.value.updated : 0))
const stats = computed(() =>
  report.value
    ? [
        { label: t('wh.import.stat.new'), n: report.value.new, cls: 'text-green' },
        { label: t('wh.import.stat.updated'), n: report.value.updated, cls: 'text-blue' },
        { label: t('wh.import.stat.unchanged'), n: report.value.unchanged, cls: '' },
        { label: t('wh.import.stat.errors'), n: report.value.errors.length, cls: report.value.errors.length ? 'text-red' : '' },
      ]
    : [],
)
const steps = computed(() =>
  (['files', 'report', 'done'] as const).map((s, i) => ({ key: s, label: t(`wh.import.s${i + 1}`), current: stepNow.value === s })),
)
const kindLabel = (k: ImportKind) => t(`wh.import.files.${k}`)
const fileLabel = (file: string) => {
  const k = kindOfFile(file)
  return k ? kindLabel(k) : file
}
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.import.title')" size="lg" :dirty="stepNow === 'report'" :close-on-outside="false" :persistent="processing">
    <div class="d-flex flex-column gap-3">
      <TSteps :steps="steps" :label="t('wh.import.title')" class="my-1" />

      <template v-if="stepNow === 'files'">
        <div class="text-secondary">{{ t('wh.import.intro') }}</div>
        <div v-for="k in IMPORT_KINDS" :key="k" class="d-flex flex-column gap-2" :data-kind="k">
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <div class="fw-bold flex-fill">{{ kindLabel(k) }}</div>
            <a v-press :href="sampleUrl(k)" class="btn btn-quiet" download>
              <IconDownload class="icon" :size="18" aria-hidden="true" />{{ t('wh.import.sample') }}
            </a>
          </div>
          <TFileDrop
            v-model="files[k]"
            :name="kindLabel(k)"
            :text="phone ? t('wh.import.dropPhone') : t('wh.import.drop')"
            accept=".csv,text/csv"
            :error="refused.kinds[k]"
            :disabled="processing"
          />
        </div>
      </template>

      <div v-if="refused.other" class="alert alert-danger mb-0" role="alert">{{ refused.other }}</div>
      <template v-if="stepNow !== 'files' && report">
        <div class="row g-2">
          <div v-for="s in stats" :key="s.label" class="col-6 col-md-3">
            <div class="tb-stat">
              <div class="text-secondary small">{{ s.label }}</div>
              <div class="tb-stat-n tb-num" :class="s.cls">{{ s.n }}</div>
            </div>
          </div>
        </div>
        <div v-if="report.unchanged" class="text-secondary small">{{ t('wh.import.skippedNote', { n: report.unchanged }) }}</div>
        <template v-if="report.errors.length">
          <div class="fw-bold">{{ t('wh.import.errorsTitle', { n: report.errors.length }) }}</div>
          <div class="table-responsive border rounded">
            <table class="table card-table mb-0">
              <thead>
                <tr>
                  <th style="width: 26%">{{ t('wh.import.file') }}</th>
                  <th class="text-end" style="width: 10%">{{ t('wh.import.row') }}</th>
                  <th>{{ t('wh.import.reason') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(e, i) in report.errors" :key="i">
                  <td class="small tb-break">{{ fileLabel(e.file) }}</td>
                  <td class="text-end tb-num">{{ e.line }}</td>
                  <td>{{ e.reason }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="stepNow === 'report'" class="alert alert-warning mb-0" role="status">{{ t('wh.import.errorsNote', { n: report.errors.length }) }}</div>
        </template>
        <div v-else-if="stepNow === 'report'" class="text-secondary">{{ t('wh.import.noErrors') }}</div>
      </template>
    </div>
    <template #footer="{ close }">
      <template v-if="stepNow === 'files'">
        <TButton :disabled="processing" @click="close">{{ t('wh.cancel') }}</TButton>
        <TButton variant="main" :loading="processing" :disabled="!canCheck(files)" @click="check">{{ processing ? t('wh.import.checking') : t('wh.import.check') }}</TButton>
      </template>
      <template v-else-if="stepNow === 'report'">
        <TButton :disabled="processing" @click="back">{{ t('wh.import.back') }}</TButton>
        <TButton variant="main" :loading="processing" :disabled="!toApply" @click="apply">
          {{ processing ? t('wh.import.applying') : toApply ? t('wh.import.apply', { n: toApply }) : t('wh.import.nothing') }}
        </TButton>
      </template>
      <TButton v-else variant="main" @click="close">{{ t('wh.close') }}</TButton>
    </template>
  </TModal>
</template>
