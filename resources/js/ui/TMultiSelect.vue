<script setup lang="ts">
/** A grouped multi-choice with a search (make → model). A group's head chooses or clears all of its options;
 *  the trigger reads the choice as a filter chip does (PX-20: the first + «+N»). */
import { computed, nextTick, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconSearch } from '@tabler/icons-vue'
import { filterLabel } from './logic/filter'
import { useOutside } from './useOutside'
import TField from './TField.vue'

export interface MsOption { value: string; label: string }
export interface MsGroup { label: string; options: MsOption[] }

const props = defineProps<{ groups: MsGroup[]; label?: string; placeholder: string; hint?: string; error?: string; id?: string }>()
const model = defineModel<string[]>({ default: () => [] })
const { t } = useI18n()
const uid = props.id ?? useId()

const open = ref(false)
const q = ref('')
const root = ref<HTMLElement | null>(null)
const search = ref<HTMLInputElement | null>(null)
useOutside(root, open, () => (open.value = false))

const allOptions = computed(() => props.groups.flatMap((g) => g.options))
const chosenLabels = computed(() => allOptions.value.filter((o) => model.value.includes(o.value)).map((o) => o.label))
const lbl = computed(() => filterLabel(props.placeholder, chosenLabels.value))

/** A group shows whole when its own name matches; otherwise only its matching options. */
const shown = computed(() => {
  const s = q.value.trim().toLocaleLowerCase('hy')
  if (!s) return props.groups
  return props.groups
    .map((g) =>
      g.label.toLocaleLowerCase('hy').includes(s) ? g : { ...g, options: g.options.filter((o) => o.label.toLocaleLowerCase('hy').includes(s)) },
    )
    .filter((g) => g.options.length)
})

function groupState(g: MsGroup): 'all' | 'some' | 'none' {
  const n = g.options.filter((o) => model.value.includes(o.value)).length
  return n === 0 ? 'none' : n === g.options.length ? 'all' : 'some'
}
function setValues(add: string[], remove: string[]) {
  const set = new Set(model.value)
  remove.forEach((v) => set.delete(v))
  add.forEach((v) => set.add(v))
  model.value = allOptions.value.map((o) => o.value).filter((v) => set.has(v))
}
function toggle(v: string) {
  if (model.value.includes(v)) setValues([], [v])
  else setValues([v], [])
}
function toggleGroup(g: MsGroup) {
  const vals = g.options.map((o) => o.value)
  if (groupState(g) === 'all') setValues([], vals)
  else setValues(vals, [])
}
async function openList() {
  open.value = !open.value
  if (open.value) {
    q.value = ''
    await nextTick()
    search.value?.focus()
  }
}
</script>

<template>
  <TField :id="uid" :label="label" :hint="hint" :error="error">
    <div ref="root" class="position-relative">
      <button
        :id="uid"
        type="button"
        class="form-select text-start"
        :class="{ 'is-invalid': error, 'text-secondary': !lbl.on }"
        :aria-expanded="open"
        aria-haspopup="listbox"
        :title="lbl.aria"
        @click="openList"
      >
        {{ lbl.text }} <span v-if="lbl.more" class="text-secondary">{{ lbl.more }}</span>
      </button>
      <Transition name="tb-pop">
        <div v-if="open" class="dropdown-menu tb-pop show p-0" role="listbox" aria-multiselectable="true">
          <div class="p-2 border-bottom">
            <div class="input-icon">
              <span class="input-icon-addon"><IconSearch :size="16" /></span>
              <input ref="search" v-model="q" type="search" class="form-control form-control-sm tb-field-text" :placeholder="t('ui.search')" :aria-label="t('ui.search')" />
            </div>
          </div>
          <div v-if="!shown.length" class="dropdown-item text-secondary">{{ t('ui.nothingFound') }}</div>
          <div v-for="g in shown" :key="g.label" role="group" :aria-label="g.label">
            <label class="dropdown-header d-flex align-items-center gap-2 m-0 py-2">
              <input
                class="form-check-input m-0"
                type="checkbox"
                :checked="groupState(g) === 'all'"
                :indeterminate="groupState(g) === 'some'"
                @change="toggleGroup(g)"
              />
              <span class="fw-bold text-body">{{ g.label }}</span>
              <span class="ms-auto text-secondary tb-num">{{ g.options.length }}</span>
            </label>
            <label v-for="o in g.options" :key="o.value" class="dropdown-item d-flex align-items-center gap-2 ps-4" role="option" :aria-selected="model.includes(o.value)">
              <input class="form-check-input m-0" type="checkbox" :checked="model.includes(o.value)" @change="toggle(o.value)" />
              <span>{{ o.label }}</span>
            </label>
          </div>
          <div v-if="model.length" class="d-flex align-items-center justify-content-between p-2 border-top">
            <small class="text-secondary">{{ t('ui.chosen', { n: model.length }) }}</small>
            <button type="button" class="btn btn-sm btn-quiet" @click="model = []">{{ t('ui.clear') }}</button>
          </div>
        </div>
      </Transition>
    </div>
  </TField>
</template>
