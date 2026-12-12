<script setup lang="ts">
/**
 * O11 — the suppliers (`suppliers.manage`): the list (name with its note, country, phone and e-mail, the state) with each
 * row's «Խմբագրել» and «Արխիվացնել / Վերականգնել», and «Նոր մատակարար». The form replaces the window's body (B-MODAL-10,
 * -11) with «Ցանկին» back; refusals on their fields (an empty or repeated name, a malformed e-mail — G-UX-05). Archiving is
 * reversible: no confirm (B-CONFIRM-1). A dirty form asks the guard (B-GUARD-2).
 */
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { IconArrowLeft, IconPencil, IconPlus } from '@tabler/icons-vue'
import { TBadge, TButton, TIconButton, TInput, TModal, TTextarea, useGuard, useMedia, PHONE, useToasts } from '@/ui'
import { useOrders } from './useOrders'
import type { SupplierRow } from './types'

const props = defineProps<{ suppliers: SupplierRow[] }>()
const open = defineModel<boolean>('open', { default: false })
const { t } = useOrders()
const toasts = useToasts()
const guard = useGuard()
const phone = useMedia(PHONE)

const mode = ref<'list' | 'form'>('list')
const editing = ref<SupplierRow | null>(null)
const form = useForm({ name: '', country: '', phone: '', email: '', note: '' })
watch(open, (o) => {
  if (o) mode.value = 'list'
})
const archived = computed(() => props.suppliers.filter((s) => !s.is_active).length)

function edit(s: SupplierRow | null) {
  editing.value = s
  form.defaults({
    name: s?.name ?? '', country: s?.country ?? (s ? '' : t('orders.sup.countryCn')), phone: s?.phone ?? '', email: s?.email ?? '', note: s?.note ?? '',
  })
  form.reset()
  form.clearErrors()
  mode.value = 'form'
}
function save() {
  const done = () => {
    toasts.show('success', t('orders.sup.saved', { name: form.name.trim() }))
    mode.value = 'list'
  }
  const opts = { preserveScroll: true, preserveState: true, onSuccess: done }
  if (editing.value) form.put(`/suppliers/${editing.value.id}`, opts)
  else form.post('/suppliers', opts)
}
const toggling = ref<number | null>(null)
function toggle(s: SupplierRow) {
  if (toggling.value !== null) return
  toggling.value = s.id
  router.put(`/suppliers/${s.id}/active`, { is_active: !s.is_active }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => toasts.show('success', t(s.is_active ? 'orders.sup.archivedDone' : 'orders.sup.restoredDone', { name: s.name })),
    onFinish: () => (toggling.value = null),
  })
}
const dirty = computed(() => mode.value === 'form' && form.isDirty)
/** «Ցանկին» leaves the form: through the guard while it holds changes (B-GUARD-2). */
async function backToList() {
  if (dirty.value && !(await guard.ask())) return
  mode.value = 'list'
}
const title = computed(() => (mode.value === 'list' ? t('orders.sup.title') : editing.value ? t('orders.sup.editTitle') : t('orders.sup.add')))
</script>

<template>
  <TModal v-model:open="open" :title="title" size="xl" :dirty="dirty" :close-on-outside="mode === 'list'" :persistent="form.processing">
    <Transition name="tb-swap" mode="out-in">
      <div v-if="mode === 'list'" key="list" class="d-flex flex-column gap-3">
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <div class="text-secondary flex-fill">{{ t('orders.sup.lead', { n: suppliers.length, a: archived }) }}</div>
          <TButton :icon="IconPlus" :block="phone" @click="edit(null)">{{ t('orders.sup.add') }}</TButton>
        </div>
        <div v-if="!phone" class="table-responsive border rounded">
          <table class="table table-vcenter card-table m-0">
            <thead>
              <tr>
                <th class="text-nowrap">{{ t('orders.sup.name') }}</th>
                <th class="text-nowrap">{{ t('orders.sup.country') }}</th>
                <th class="text-nowrap">{{ t('orders.sup.phone') }} · {{ t('orders.sup.email') }}</th>
                <th class="text-nowrap">{{ t('orders.sup.state') }}</th>
                <th class="text-end"><span class="visually-hidden">{{ t('ui.actions') }}</span></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in suppliers" :key="s.id" :class="{ 'tb-row-archived': !s.is_active }">
                <td><div class="fw-medium tb-cell-text">{{ s.name }}</div><div v-if="s.note" class="text-secondary small tb-cell-text">{{ s.note }}</div></td>
                <td>{{ s.country || '—' }}</td>
                <td><div class="tb-num">{{ s.phone || '—' }}</div><div class="text-secondary small text-nowrap">{{ s.email }}</div></td>
                <td><TBadge :tone="s.is_active ? 'green' : 'gray'">{{ s.is_active ? t('orders.sup.active') : t('orders.sup.archived') }}</TBadge></td>
                <td class="text-end">
                  <div class="btn-list justify-content-end flex-nowrap">
                    <TIconButton :icon="IconPencil" :label="t('orders.edit')" @click="edit(s)" />
                    <TButton size="sm" :loading="toggling === s.id" @click="toggle(s)">{{ s.is_active ? t('orders.sup.archive') : t('orders.sup.restore') }}</TButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="list-group">
          <div v-for="s in suppliers" :key="s.id" class="list-group-item" :class="{ 'tb-row-archived': !s.is_active }">
            <div class="d-flex gap-2 align-items-center"><div class="fw-medium flex-fill">{{ s.name }}</div><TBadge :tone="s.is_active ? 'green' : 'gray'">{{ s.is_active ? t('orders.sup.active') : t('orders.sup.archived') }}</TBadge></div>
            <div class="text-secondary small">{{ s.country || '—' }} · <span class="tb-num">{{ s.phone || '—' }}</span></div>
            <div v-if="s.email" class="text-secondary small">{{ s.email }}</div>
            <div class="btn-list mt-2">
              <TButton :icon="IconPencil" @click="edit(s)">{{ t('orders.edit') }}</TButton>
              <TButton :loading="toggling === s.id" @click="toggle(s)">{{ s.is_active ? t('orders.sup.archive') : t('orders.sup.restore') }}</TButton>
            </div>
          </div>
        </div>
        <div class="form-hint">{{ t('orders.sup.archHint') }}</div>
      </div>
      <form v-else key="form" id="tb-sup-form" novalidate @submit.prevent="save">
        <div class="row g-3">
          <div class="col-12 col-sm-6"><TInput v-model="form.name" :label="t('orders.sup.name')" required :error="form.errors.name" autocomplete="off" /></div>
          <div class="col-12 col-sm-6"><TInput v-model="form.country" :label="t('orders.sup.country')" :error="form.errors.country" /></div>
          <div class="col-12 col-sm-6"><TInput v-model="form.phone" :label="t('orders.sup.phone')" inputmode="text" type="tel" :error="form.errors.phone" /></div>
          <div class="col-12 col-sm-6"><TInput v-model="form.email" :label="t('orders.sup.email')" inputmode="email" :error="form.errors.email" /></div>
        </div>
        <TTextarea v-model="form.note" :label="t('orders.sup.note')" :rows="2" :error="form.errors.note" />
      </form>
    </Transition>
    <template #footer="{ close }">
      <template v-if="mode === 'list'">
        <TButton @click="close">{{ t('orders.close') }}</TButton>
      </template>
      <template v-else>
        <TButton class="me-auto" :icon="IconArrowLeft" :disabled="form.processing" @click="backToList">{{ t('orders.sup.backToList') }}</TButton>
        <TButton :disabled="form.processing" @click="close">{{ t('orders.cancelBtn') }}</TButton>
        <TButton variant="main" type="submit" form="tb-sup-form" :loading="form.processing">{{ t('orders.sup.save') }}</TButton>
      </template>
    </template>
  </TModal>
</template>
