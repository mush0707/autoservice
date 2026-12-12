<script setup lang="ts">
/**
 * The CSV import (C7) in three steps — the files, the dry run, the apply (the approved design's wide window; B-IMPORT-*
 * as amended by AS-003). The files are TR-693's three CSVs in the server's folder (`config/warehouse.php`, AS-002): the
 * check runs the import in one transaction rolled back and reports new, updated, unchanged and the errors (each with its
 * file, row and what to fix); «Կիրառել N տող» applies the same files — the rows with errors are left out and named, the
 * rest go in (B-IMPORT-4 as amended). Leaving a checked, not applied import asks the guard (B-IMPORT-7). The result's
 * step and counts fade in (B-IMPORT-8).
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconFileSpreadsheet, IconFileUpload } from '@tabler/icons-vue'
import { TButton, TModal, useToasts } from '@/ui'
import { useWh } from './useWh'
import type { ImportReport } from './types'

const open = defineModel<boolean>('open', { default: false })
const { t } = useWh()
const toasts = useToasts()

type Step = 'files' | 'report' | 'done'
const stepNow = ref<Step>('files')
const report = ref<ImportReport | null>(null)
const form = useForm({ apply: false })
watch(open, (o) => {
  if (o) {
    stepNow.value = 'files'
    report.value = null
    form.clearErrors()
  }
})
const FILES = [
  ['parts.csv', 'parts'],
  ['materials.csv', 'materials'],
  ['accessories.csv', 'accessories'],
] as const

function run(apply: boolean) {
  form.apply = apply
  form.post('/warehouse/import', {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (p) => {
      const r = (p.props.flash as { report?: ImportReport } | null)?.report ?? null
      report.value = r
      stepNow.value = apply ? 'done' : 'report'
      if (apply && r) toasts.show(r.errors.length ? 'warning' : 'success', t('wh.import.done'), t('wh.import.doneText', counts(r)))
    },
  })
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
const step = (s: Step) => (stepNow.value === s ? 'active' : '')
</script>

<template>
  <TModal v-model:open="open" :title="t('wh.import.title')" size="lg" :dirty="stepNow === 'report'" :close-on-outside="false" :persistent="form.processing">
    <div class="d-flex flex-column gap-3">
      <ul class="steps steps-counter my-1">
        <li class="step-item" :class="step('files')">{{ t('wh.import.s1') }}</li>
        <li class="step-item" :class="step('report')">{{ t('wh.import.s2') }}</li>
        <li class="step-item" :class="step('done')">{{ t('wh.import.s3') }}</li>
      </ul>

      <template v-if="stepNow === 'files'">
        <div class="tb-dropzone">
          <IconFileUpload :size="36" class="text-secondary" aria-hidden="true" />
          <div>{{ t('wh.import.folder') }}</div>
        </div>
        <div class="list-group">
          <div v-for="[file, kind] in FILES" :key="file" class="list-group-item d-flex gap-2 align-items-center">
            <IconFileSpreadsheet :size="22" class="text-secondary" aria-hidden="true" />
            <div class="flex-fill min-w-0 font-monospace fw-medium">{{ file }}</div>
            <span class="badge bg-secondary-lt">{{ t(`wh.import.files.${kind}`) }}</span>
          </div>
        </div>
      </template>

      <div v-if="form.errors.apply" class="alert alert-danger mb-0" role="alert">{{ form.errors.apply }}</div>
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
                  <td class="font-monospace small tb-break">{{ e.file }}</td>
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
        <TButton @click="close">{{ t('wh.cancel') }}</TButton>
        <TButton variant="main" :loading="form.processing" @click="run(false)">{{ form.processing ? t('wh.import.checking') : t('wh.import.check') }}</TButton>
      </template>
      <template v-else-if="stepNow === 'report'">
        <TButton :disabled="form.processing" @click="stepNow = 'files'">{{ t('wh.import.back') }}</TButton>
        <TButton variant="main" :loading="form.processing" :disabled="!toApply" @click="run(true)">
          {{ form.processing ? t('wh.import.applying') : toApply ? t('wh.import.apply', { n: toApply }) : t('wh.import.nothing') }}
        </TButton>
      </template>
      <TButton v-else variant="main" @click="close">{{ t('wh.close') }}</TButton>
    </template>
  </TModal>
</template>
