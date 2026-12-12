<script setup lang="ts">
/**
 * S9 — «Ծառայությունների ցանկ» (B-SERVICE-5, the approved design D-AS-41, B-SERVICE-1…4): a window as wide as its table (xl —
 * G-UX-28, B-MODAL-2, B-TABLE-12). A search narrows the works by name or group (here, in the window); «Նոր խումբ» and
 * «Նոր աշխատանք» open their row in place. Each group is a heading row (its name, its count, «Վերանվանել»); each work its
 * name, price, «Օգտագործված» (in how many work orders) and two actions — «Խմբագրել» (the row turns into its fields in
 * place: the names HY / EN, the price) and «Արխիվացնել» / «Վերականգնել» (an archived work stays marked, never deleted —
 * B-SERVICE-3). One row is edited at a time; a refusal stands on its field (G-UX-05); a saved row lights (B-FEEDBACK-1).
 * A phone shows each group as a list (B-TABLE-7). The note under it: a work order keeps the price it copied.
 */
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { IconFolderPlus, IconPencil, IconPlus, IconSearch } from '@tabler/icons-vue'
import { TBadge, TButton, TIconButton, TInput, TModal, TSelect, useFlash, useMedia, useToasts, PHONE } from '@/ui'
import { useCs } from '@/clients/useCs'
import type { LibGroup, LibService } from '@/clients/types'

const props = defineProps<{ library: LibGroup[] }>()
const open = defineModel<boolean>('open', { default: false })
const { t, lib, dram } = useCs()
const toasts = useToasts()
const phone = useMedia(PHONE)
const flasher = useFlash()

const query = ref('')
const norm = (s: string) => s.toLowerCase().replace(/\s+/g, '')
const groups = computed(() => {
  const q = norm(query.value)
  return props.library
    .map((g) => ({ ...g, shown: q && norm(`${g.name_hy} ${g.name_en}`).includes(q) ? g.services : g.services.filter((s) => !q || norm(`${s.name_hy} ${s.name_en}`).includes(q)) }))
    .filter((g) => !q || g.shown.length || editing.value?.group === g.id)
})

/* ── one row edited at a time ── */
type Editing = { kind: 'service'; id: number; group: number } | { kind: 'newService'; group: number } | { kind: 'group'; group: number } | { kind: 'newGroup'; group: 0 }
const editing = ref<Editing | null>(null)
const form = useForm({ group_id: '', name_hy: '', name_en: '', price: '' })
const errs = computed(() => form.errors as Record<string, string>)
watch(open, (o) => {
  if (o) return
  editing.value = null
  query.value = ''
})
function start(e: Editing, v: { name_hy?: string; name_en?: string; price?: number | string; group_id?: number }) {
  editing.value = e
  form.defaults({ group_id: String(v.group_id ?? e.group ?? ''), name_hy: v.name_hy ?? '', name_en: v.name_en ?? '', price: v.price !== undefined ? String(v.price) : '' })
  form.reset()
  form.clearErrors()
}
const editService = (g: LibGroup, s: LibService) => start({ kind: 'service', id: s.id, group: g.id }, { ...s, group_id: g.id })
const editGroup = (g: LibGroup) => start({ kind: 'group', group: g.id }, g)
const newService = () => start({ kind: 'newService', group: props.library[0]?.id ?? 0 }, { group_id: props.library[0]?.id })
const newGroup = () => start({ kind: 'newGroup', group: 0 }, {})
const cancelEdit = () => (editing.value = null)
const isEditing = (k: Editing['kind'], id?: number) => editing.value?.kind === k && (id === undefined || ('id' in editing.value ? editing.value.id : editing.value.group) === id)

function save() {
  const e = editing.value
  if (!e || form.processing) return
  // a new row lights by its own id, the answer's (B-FEEDBACK-1)
  const done = (key: string) => (pg: { props: Record<string, unknown> }) => {
    const id = (pg.props.flash as { id?: number } | null)?.id
    if (key.endsWith('-new') && id) key = `${key[0]}${id}`
    editing.value = null
    toasts.show('success', t('cs.service.saved'))
    flasher.flash([key])
  }
  const opts = { preserveScroll: true, preserveState: true }
  if (e.kind === 'group' || e.kind === 'newGroup') {
    const data = (d: ReturnType<typeof form.data>) => ({ name_hy: d.name_hy, name_en: d.name_en })
    if (e.kind === 'group') form.transform(data).put(`/services/groups/${e.group}`, { ...opts, onSuccess: done(`g${e.group}`) })
    else form.transform(data).post('/services/groups', { ...opts, onSuccess: done('g-new') })
    return
  }
  const data = (d: ReturnType<typeof form.data>) => ({ group_id: Number(d.group_id), name_hy: d.name_hy, name_en: d.name_en, price: d.price.replace(/\s/g, '') })
  if (e.kind === 'service') form.transform(data).put(`/services/${e.id}`, { ...opts, onSuccess: done(`s${e.id}`) })
  else form.transform(data).post('/services', { ...opts, onSuccess: done('s-new') })
}
const archForm = useForm({ is_archived: false })
function toggle(s: LibService) {
  if (archForm.processing) return
  archForm.is_archived = !s.is_archived
  archForm.put(`/services/${s.id}/archived`, { preserveScroll: true, preserveState: true, onSuccess: () => flasher.flash([`s${s.id}`]) })
}
const groupOptions = computed(() => props.library.map((g) => ({ value: String(g.id), label: lib(g) })))
</script>

<template>
  <TModal v-model:open="open" :title="t('cs.service.library')" size="xl" :close-on-outside="!editing" :dirty="!!editing && form.isDirty">
    <div class="d-flex flex-column gap-3">
      <div class="d-flex flex-wrap gap-2 align-items-start">
        <TInput v-model="query" class="flex-fill min-w-0 mb-0 tb-lib-search" type="search" :icon="IconSearch" :aria-label="t('cs.service.libSearch')" :placeholder="t('cs.service.libSearch')" />
        <TButton :icon="IconFolderPlus" :class="{ 'flex-fill': phone }" :disabled="!!editing" @click="newGroup">{{ t('cs.service.newGroup') }}</TButton>
        <TButton :icon="IconPlus" :class="{ 'flex-fill': phone }" :disabled="!!editing || !library.length" @click="newService">{{ t('cs.service.newWork') }}</TButton>
      </div>

      <!-- a new group's row -->
      <div v-if="isEditing('newGroup')" class="tb-note-box d-flex flex-column gap-2">
        <div class="row g-2">
          <div class="col-12 col-sm-6"><TInput v-model="form.name_hy" :label="t('cs.service.nameHy')" required :error="errs.name_hy" autofocus /></div>
          <div class="col-12 col-sm-6"><TInput v-model="form.name_en" :label="t('cs.service.nameEn')" required :error="errs.name_en" /></div>
        </div>
        <div class="d-flex gap-2 justify-content-end">
          <TButton size="sm" :disabled="form.processing" @click="cancelEdit">{{ t('cs.clients.cancel') }}</TButton>
          <TButton size="sm" variant="main" :loading="form.processing" @click="save">{{ t('cs.service.save') }}</TButton>
        </div>
      </div>

      <div v-if="!library.length && !isEditing('newGroup')" class="text-secondary">{{ t('cs.service.libEmpty') }}</div>
      <div v-else-if="query && !groups.length" class="text-secondary">{{ t('cs.service.libNone', { q: query }) }}</div>

      <!-- desktop and tablet: one table, the groups as heading rows (B-TABLE-12) -->
      <div v-if="!phone && groups.length" class="table-responsive border rounded">
        <table class="table table-vcenter card-table m-0">
          <thead>
            <tr>
              <th>{{ t('cs.service.work') }}</th>
              <th class="text-end text-nowrap">{{ t('cs.service.price') }}</th>
              <th class="text-end text-nowrap">{{ t('cs.service.used') }}</th>
              <th class="w-1"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
            </tr>
          </thead>
          <!-- a new work's row, first: its group chosen in it -->
          <tbody v-if="isEditing('newService')">
            <tr :class="flasher.cls('s-new')">
              <td>
                <div class="d-flex flex-column gap-2 tb-lib-names">
                  <TSelect v-model="form.group_id" :options="groupOptions" :aria-label="t('cs.service.group')" :error="errs.group_id" class="mb-0" />
                  <TInput v-model="form.name_hy" :aria-label="t('cs.service.nameHy')" :placeholder="t('cs.service.nameHy')" :error="errs.name_hy" class="mb-0" autofocus />
                  <TInput v-model="form.name_en" :aria-label="t('cs.service.nameEn')" :placeholder="t('cs.service.nameEn')" :error="errs.name_en" class="mb-0" />
                </div>
              </td>
              <td class="text-end"><TInput v-model="form.price" class="mb-0 tb-price-in ms-auto" inputmode="numeric" :aria-label="t('cs.service.price')" :error="errs.price"><template #append><span class="px-2">֏</span></template></TInput></td>
              <td class="text-end tb-num text-secondary">0</td>
              <td class="text-end">
                <div class="btn-list flex-nowrap justify-content-end">
                  <TButton size="sm" :disabled="form.processing" @click="cancelEdit">{{ t('cs.clients.cancel') }}</TButton>
                  <TButton size="sm" variant="main" :loading="form.processing" @click="save">{{ t('cs.service.save') }}</TButton>
                </div>
              </td>
            </tr>
          </tbody>
          <tbody v-for="g in groups" :key="g.id">
            <tr class="tb-group-row" :class="flasher.cls(`g${g.id}`)">
              <th v-if="!isEditing('group', g.id)" scope="rowgroup" colspan="3">{{ lib(g) }} <span class="text-secondary fw-normal tb-num">· {{ g.services.length }}</span></th>
              <td v-else colspan="3">
                <div class="row g-2">
                  <div class="col-6"><TInput v-model="form.name_hy" :aria-label="t('cs.service.nameHy')" :placeholder="t('cs.service.nameHy')" :error="errs.name_hy" class="mb-0" autofocus /></div>
                  <div class="col-6"><TInput v-model="form.name_en" :aria-label="t('cs.service.nameEn')" :placeholder="t('cs.service.nameEn')" :error="errs.name_en" class="mb-0" /></div>
                </div>
              </td>
              <td class="text-end">
                <div v-if="isEditing('group', g.id)" class="btn-list flex-nowrap justify-content-end">
                  <TButton size="sm" :disabled="form.processing" @click="cancelEdit">{{ t('cs.clients.cancel') }}</TButton>
                  <TButton size="sm" variant="main" :loading="form.processing" @click="save">{{ t('cs.service.save') }}</TButton>
                </div>
                <TIconButton v-else size="sm" :icon="IconPencil" :label="t('cs.service.renameGroup')" :disabled="!!editing" @click="editGroup(g)" />
              </td>
            </tr>
            <tr v-for="s in g.shown" :key="s.id" :class="[flasher.cls(`s${s.id}`), { 'tb-row-archived': s.is_archived }]">
              <template v-if="isEditing('service', s.id)">
                <td>
                  <div class="d-flex flex-column gap-2 tb-lib-names">
                    <TInput v-model="form.name_hy" :aria-label="t('cs.service.nameHy')" :placeholder="t('cs.service.nameHy')" :error="errs.name_hy" class="mb-0" autofocus />
                    <TInput v-model="form.name_en" :aria-label="t('cs.service.nameEn')" :placeholder="t('cs.service.nameEn')" :error="errs.name_en" class="mb-0" />
                  </div>
                </td>
                <td class="text-end"><TInput v-model="form.price" class="mb-0 tb-price-in ms-auto" inputmode="numeric" :aria-label="t('cs.service.price')" :error="errs.price"><template #append><span class="px-2">֏</span></template></TInput></td>
                <td class="text-end tb-num text-secondary">{{ s.used }}</td>
                <td class="text-end">
                  <div class="btn-list flex-nowrap justify-content-end">
                    <TButton size="sm" :disabled="form.processing" @click="cancelEdit">{{ t('cs.clients.cancel') }}</TButton>
                    <TButton size="sm" variant="main" :loading="form.processing" @click="save">{{ t('cs.service.save') }}</TButton>
                  </div>
                </td>
              </template>
              <template v-else>
                <td><span class="fw-medium tb-cell-text">{{ lib(s) }}</span><TBadge v-if="s.is_archived" class="ms-1">{{ t('cs.service.archivedOne') }}</TBadge></td>
                <td class="text-end tb-num text-nowrap">{{ dram(s.price) }}</td>
                <td class="text-end tb-num text-secondary">{{ s.used }}</td>
                <td class="text-end">
                  <div class="btn-list flex-nowrap justify-content-end">
                    <TIconButton size="sm" :icon="IconPencil" :label="t('cs.service.edit')" :disabled="!!editing" @click="editService(g, s)" />
                    <TButton size="sm" class="text-nowrap" :disabled="!!editing || archForm.processing" @click="toggle(s)">{{ s.is_archived ? t('cs.service.restore') : t('cs.service.archive') }}</TButton>
                  </div>
                </td>
              </template>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- phone: each group a list (B-TABLE-7) -->
      <template v-if="phone">
        <div v-if="isEditing('newService')" class="tb-note-box d-flex flex-column gap-2">
          <TSelect v-model="form.group_id" :options="groupOptions" :label="t('cs.service.group')" :error="errs.group_id" class="mb-0" />
          <TInput v-model="form.name_hy" :label="t('cs.service.nameHy')" :error="errs.name_hy" class="mb-0" />
          <TInput v-model="form.name_en" :label="t('cs.service.nameEn')" :error="errs.name_en" class="mb-0" />
          <TInput v-model="form.price" :label="t('cs.service.price')" inputmode="numeric" :error="errs.price" class="mb-0"><template #append><span class="px-2">֏</span></template></TInput>
          <div class="d-flex gap-2">
            <TButton class="flex-fill" :disabled="form.processing" @click="cancelEdit">{{ t('cs.clients.cancel') }}</TButton>
            <TButton class="flex-fill" variant="main" :loading="form.processing" @click="save">{{ t('cs.service.save') }}</TButton>
          </div>
        </div>
        <div v-for="g in groups" :key="g.id">
          <div class="d-flex gap-2 align-items-center mb-2" :class="flasher.cls(`g${g.id}`)">
            <div class="fw-bold small flex-fill">{{ lib(g) }} <span class="text-secondary fw-normal tb-num">· {{ g.services.length }}</span></div>
            <TIconButton :icon="IconPencil" :label="t('cs.service.renameGroup')" :disabled="!!editing" @click="editGroup(g)" />
          </div>
          <div v-if="isEditing('group', g.id)" class="tb-note-box d-flex flex-column gap-2 mb-2">
            <TInput v-model="form.name_hy" :label="t('cs.service.nameHy')" :error="errs.name_hy" class="mb-0" />
            <TInput v-model="form.name_en" :label="t('cs.service.nameEn')" :error="errs.name_en" class="mb-0" />
            <div class="d-flex gap-2">
              <TButton class="flex-fill" :disabled="form.processing" @click="cancelEdit">{{ t('cs.clients.cancel') }}</TButton>
              <TButton class="flex-fill" variant="main" :loading="form.processing" @click="save">{{ t('cs.service.save') }}</TButton>
            </div>
          </div>
          <div class="list-group">
            <div v-for="s in g.shown" :key="s.id" class="list-group-item" :class="[flasher.cls(`s${s.id}`), { 'tb-row-archived': s.is_archived }]">
              <div v-if="isEditing('service', s.id)" class="d-flex flex-column gap-2">
                <TInput v-model="form.name_hy" :label="t('cs.service.nameHy')" :error="errs.name_hy" class="mb-0" />
                <TInput v-model="form.name_en" :label="t('cs.service.nameEn')" :error="errs.name_en" class="mb-0" />
                <TInput v-model="form.price" :label="t('cs.service.price')" inputmode="numeric" :error="errs.price" class="mb-0"><template #append><span class="px-2">֏</span></template></TInput>
                <div class="d-flex gap-2">
                  <TButton class="flex-fill" :disabled="form.processing" @click="cancelEdit">{{ t('cs.clients.cancel') }}</TButton>
                  <TButton class="flex-fill" variant="main" :loading="form.processing" @click="save">{{ t('cs.service.save') }}</TButton>
                </div>
              </div>
              <div v-else class="d-flex gap-2 align-items-center">
                <div class="flex-fill min-w-0">
                  <div class="fw-medium">{{ lib(s) }}<TBadge v-if="s.is_archived" class="ms-1">{{ t('cs.service.archivedOne') }}</TBadge></div>
                  <div class="tb-num text-secondary small">{{ dram(s.price) }} · {{ t('cs.service.usedN', { n: s.used }) }}</div>
                </div>
                <TIconButton :icon="IconPencil" :label="t('cs.service.edit')" :disabled="!!editing" @click="editService(g, s)" />
                <TButton :disabled="!!editing || archForm.processing" @click="toggle(s)">{{ s.is_archived ? t('cs.service.restore') : t('cs.service.archive') }}</TButton>
              </div>
            </div>
          </div>
        </div>
      </template>
      <div class="form-hint m-0">{{ t('cs.service.libHint') }}</div>
    </div>
    <template #footer="{ close }">
      <TButton :class="{ 'flex-fill': phone }" @click="close">{{ t('cs.service.close') }}</TButton>
    </template>
  </TModal>
</template>
