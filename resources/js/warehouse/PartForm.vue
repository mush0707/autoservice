<script setup lang="ts">
/**
 * A part's add / edit (C3, C4) — the side panel of the approved design (620 px, the whole width on a phone; B-DRAWER-*).
 * B-PARTFORM-1…7: the names, the section → kind (dependent selects), the OEM code, the brand, the other codes (repeatable,
 * each with a bordered remove), the unit (locked while the part lies anywhere), the price in whole drams, the minimum,
 * the picture's URL with its preview, the models it fits (a searchable multi-select grouped by make). The stock is never
 * edited here (B-PARTFORM-5). A code another part of the same brand holds comes back on its field; the panel names that
 * part and links to it (B-PARTFORM-6). Closing with changes asks the guard (B-GUARD-2).
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { pressNavigate } from '@/ui/navigate'
import { IconPhoto, IconPlus, IconTrash } from '@tabler/icons-vue'
import { TButton, TIconButton, TInput, TMultiSelect, TSegmented, TSelect, TSidePanel, useToasts, type MsGroup, type SegmentedOption } from '@/ui'
import { pick } from './logic'
import { useWh } from './useWh'
import type { Make, PartFull, Section } from './types'

const props = defineProps<{ part?: PartFull | null; sections: Section[]; makes: Make[]; units: string[]; codeTypes: string[]; placed?: boolean }>()
const open = defineModel<boolean>('open', { default: false })
const { t, en, unit, name } = useWh()
const toasts = useToasts()

const blank = () => ({
  name_hy: props.part?.name_hy ?? '',
  name_en: props.part?.name_en ?? '',
  section_id: props.part ? String(props.part.section_id) : '',
  kind_id: props.part ? String(props.part.kind_id) : '',
  oem_code: props.part?.oem_code ?? '',
  brand: props.part?.brand ?? '',
  codes: (props.part?.codes ?? []).map((c) => ({ ...c })),
  unit: props.part?.unit ?? props.units[0] ?? 'հատ',
  sale_price: props.part?.sale_price ? String(props.part.sale_price) : '',
  min_stock: props.part && props.part.min_stock !== '0' ? props.part.min_stock : '',
  image_url: props.part?.image_url ?? '',
  model_ids: (props.part?.model_ids ?? []).map(String),
})
const form = useForm(blank())
watch(open, (o) => {
  if (!o) return
  form.defaults(blank())
  form.reset()
  form.clearErrors()
  holder.value = null
})

const sectionOptions = computed(() => props.sections.map((s) => ({ value: String(s.id), label: pick(s, en.value) })))
const kindOptions = computed(() =>
  (props.sections.find((s) => String(s.id) === form.section_id)?.kinds ?? []).map((k) => ({ value: String(k.id), label: pick(k, en.value) })),
)
// B-PARTFORM-3: a new section empties a kind that is not its own
watch(() => form.section_id, () => {
  if (!kindOptions.value.some((k) => k.value === form.kind_id)) form.kind_id = ''
})
const unitOptions = computed<SegmentedOption[]>(() =>
  props.units.map((u) => ({ value: u, label: unit(u), disabled: props.placed && u !== form.unit })),
)
const codeTypeOptions = computed(() => props.codeTypes.map((c) => ({ value: c, label: t(`wh.codeTypes.${c}`) })))
const modelGroups = computed<MsGroup[]>(() =>
  props.makes.map((m) => ({ label: m.name, options: m.models.map((v) => ({ value: String(v.id), label: `${m.name} ${v.name}` })) })),
)
const picOk = computed(() => /^https?:\/\/\S+$/.test(form.image_url.trim()))
const picFailed = ref(false)
watch(() => form.image_url, () => (picFailed.value = false))

function addCode() {
  form.codes.push({ code: '', type: props.codeTypes.includes('aftermarket') ? 'aftermarket' : props.codeTypes[0]! })
}
function removeCode(i: number) {
  form.codes.splice(i, 1)
}

/** B-PARTFORM-6: the part that holds a refused code, found by that code. */
const holder = ref<{ id: number; name: string } | null>(null)
const conflictField = computed(() => Object.keys(form.errors).find((k) => k === 'oem_code' || /^codes\.\d+\.code$/.test(k)) ?? null)
async function findHolder(field: string) {
  const code = field === 'oem_code' ? form.oem_code : form.codes[Number(field.split('.')[1])]?.code
  if (!code) return
  try {
    const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(code)}`, { headers: { Accept: 'application/json' } })
    const data = (await r.json()) as { data: { id: number; name_hy: string; name_en: string | null }[] }
    const other = data.data.find((p) => p.id !== props.part?.id)
    holder.value = other ? { id: other.id, name: name(other) } : null
  } catch {
    holder.value = null
  }
}

const clientErr = ref<{ name_hy?: string; kind_id?: string }>({})
function submit() {
  clientErr.value = {
    name_hy: form.name_hy.trim() ? undefined : t('wh.form.nameRequired'),
    kind_id: form.kind_id ? undefined : t('wh.form.kindRequired'),
  }
  if (clientErr.value.name_hy || clientErr.value.kind_id) return
  holder.value = null
  const opts = {
    preserveScroll: true,
    onSuccess: () => {
      toasts.show('success', t(props.part ? 'wh.form.updated' : 'wh.form.created', { name: form.name_hy.trim() }))
      form.defaults(form.data())
      open.value = false
    },
    onError: () => {
      if (conflictField.value) void findHolder(conflictField.value)
    },
  }
  form.transform((d) => ({
    ...d,
    section_id: undefined,
    kind_id: Number(d.kind_id),
    // as typed, without the thousands' gaps: a wrong price comes back on its field, never a silent 0
    sale_price: d.sale_price === '' ? null : String(d.sale_price).replace(/[\s,֏]/g, ''),
    min_stock: d.min_stock === '' ? null : String(d.min_stock).replace(',', '.'),
    codes: d.codes.filter((c) => c.code.trim() !== ''),
    model_ids: d.model_ids.map(Number),
  }))
  if (props.part) form.put(`/warehouse/parts/${props.part.id}`, opts)
  else form.post('/warehouse/parts', opts)
}
const err = (k: string) => (form.errors as Record<string, string>)[k]
</script>

<template>
  <TSidePanel v-model:open="open" :title="part ? t('wh.form.titleEdit') : t('wh.form.titleNew')" width="620px" :dirty="form.isDirty">
    <form id="tb-part-form" class="d-flex flex-column gap-3" novalidate @submit.prevent="submit">
      <div class="row g-3">
        <div class="col-sm-6"><TInput v-model="form.name_hy" :label="t('wh.form.nameHy')" :error="clientErr.name_hy || err('name_hy')" required autofocus /></div>
        <div class="col-sm-6"><TInput v-model="form.name_en" :label="t('wh.form.nameEn')" :error="err('name_en')" /></div>
        <div class="col-sm-6">
          <TSelect v-model="form.section_id" :options="sectionOptions" :label="t('wh.form.section')" :placeholder="t('wh.form.chooseSection')" required />
        </div>
        <div class="col-sm-6">
          <TSelect
            v-model="form.kind_id"
            :options="kindOptions"
            :label="t('wh.form.kind')"
            :placeholder="t('wh.form.chooseKind')"
            :disabled="!form.section_id"
            :error="clientErr.kind_id || err('kind_id')"
            required
          />
        </div>
        <div class="col-sm-6"><TInput v-model="form.oem_code" :label="t('wh.form.oem')" :error="err('oem_code')" /></div>
        <div class="col-sm-6"><TInput v-model="form.brand" :label="t('wh.form.brand')" :error="err('brand')" /></div>
      </div>

      <div v-if="conflictField && holder" class="alert alert-danger mb-0" role="alert">
        <div class="fw-bold">{{ t('wh.form.conflictTitle') }}</div>
        <div>{{ t('wh.form.conflictHint') }}</div>
        <a class="fw-medium" :href="`/warehouse/parts/${holder.id}`" @click="pressNavigate($event, `/warehouse/parts/${holder.id}`)">{{ t('wh.form.open', { name: holder.name }) }}</a>
      </div>

      <div>
        <div class="form-label">{{ t('wh.form.otherCodes') }}</div>
        <div class="d-flex flex-column gap-2">
          <div v-for="(c, i) in form.codes" :key="i" class="d-flex gap-2 align-items-start">
            <div style="flex: 0 0 9.5rem"><TSelect v-model="c.type" :options="codeTypeOptions" :id="`code-type-${i}`" :aria-label="t('wh.form.codeType')" /></div>
            <div class="flex-fill min-w-0"><TInput v-model="c.code" :error="err(`codes.${i}.code`)" :id="`code-${i}`" :placeholder="t('wh.form.code')" :aria-label="t('wh.form.code')" /></div>
            <TIconButton :icon="IconTrash" :label="t('wh.form.removeCode')" @click="removeCode(i)" />
          </div>
          <div><TButton size="sm" :icon="IconPlus" @click="addCode">{{ t('wh.form.addCode') }}</TButton></div>
        </div>
      </div>

      <div>
        <div class="form-label required">{{ t('wh.form.unit') }}</div>
        <TSegmented v-model="form.unit" :options="unitOptions" :label="t('wh.form.unit')" />
        <div v-if="placed" class="form-hint mt-1">{{ t('wh.form.unitLocked') }}</div>
        <div v-if="err('unit')" class="invalid-feedback d-block">{{ err('unit') }}</div>
      </div>

      <div class="row g-3">
        <div class="col-6">
          <TInput v-model="form.sale_price" inputmode="numeric" :label="t('wh.form.price')" :error="err('sale_price')">
            <template #append><span class="px-2">֏</span></template>
          </TInput>
        </div>
        <div class="col-6">
          <TInput v-model="form.min_stock" inputmode="decimal" :label="t('wh.form.min')" :error="err('min_stock')">
            <template #append><span class="px-2">{{ unit(form.unit) }}</span></template>
          </TInput>
        </div>
      </div>

      <div class="d-flex gap-3 align-items-start">
        <div class="flex-fill min-w-0"><TInput v-model="form.image_url" type="url" placeholder="https://" :label="t('wh.form.picture')" :error="err('image_url')" /></div>
        <div class="tb-pic-preview mt-4" aria-hidden="true">
          <img v-if="picOk && !picFailed" :src="form.image_url" alt="" @error="picFailed = true" />
          <template v-else><IconPhoto :size="28" /><span>{{ t('wh.form.preview') }}</span></template>
        </div>
      </div>

      <TMultiSelect v-model="form.model_ids" :groups="modelGroups" :label="t('wh.form.models')" :placeholder="t('wh.form.modelsPh')" :error="err('model_ids')" />
    </form>
    <template #footer="{ close }">
      <TButton @click="close">{{ t('wh.cancel') }}</TButton>
      <TButton variant="main" type="submit" form="tb-part-form" :loading="form.processing">{{ t('wh.save') }}</TButton>
    </template>
  </TSidePanel>
</template>
