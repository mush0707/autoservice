<script setup lang="ts">
/**
 * A choice that needs a value (G-UX-25, B-SEGFIELD-1…6 — AS-014): Tabler's segmented track whose chosen option is not a
 * label but the value's input, inside the option, its placeholder and its name the value's label with the option
 * («Նվազագույն քանակ, հատ»); the option's own name stays beside it as the suffix (the radio). The other options stay
 * labels. Choosing another one moves the input there and keeps the typed value. The track wraps rather than cutting a
 * label (B-SEGFIELD-3, B-BASE-7). Keyboard: one radio group — arrows (Home / End) move the choice, skipping a disabled
 * option, the focus staying on the radio; Tab goes from the chosen radio into its input (B-SEGFIELD-2). A press on an
 * option chooses it and puts the caret in its input. An option may carry an (i) with its description (`info` — TInfo,
 * B-ICON-6). The error stands under the whole control (B-FIELD-3, G-UX-05). `digits`: the input takes digits only
 * (`v-digits`, B-FIELD-8); its refusal bubbles out as `digits-refused`. Nothing moves but the kit's border and
 * background change (`--motion-fast`, B-FIELD-7); the layout change of the move is instant (B-NEVER-11).
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { moveChoice, placeholderFor } from './logic/segmented'
import { vDigits } from './digits'
import { vPress } from './press'
import TInfo from './TInfo.vue'

/** `info` / `infoLabel`: the (i)'s description and its name («Ի՞նչ է «հավաքածու»-ն»). */
export interface SegmentedFieldOption { value: string; label: string; disabled?: boolean; info?: string; infoLabel?: string }

const props = defineProps<{
  options: SegmentedFieldOption[]
  /** The choice's name (the radio group's). */
  label: string
  /** The value's name without the option («Նվազագույն քանակ»); the input's placeholder and name add the option's. */
  inputLabel: string
  error?: string
  hint?: string
  digits?: boolean
  inputmode?: 'text' | 'numeric' | 'decimal'
  id?: string
}>()
const model = defineModel<string>({ required: true })
const value = defineModel<string>('value', { default: '' })
const uid = props.id ?? useId()
const track = ref<HTMLElement | null>(null)

const chosen = computed(() => props.options.find((o) => o.value === model.value) ?? null)
const inputName = computed(() => (chosen.value ? `${props.inputLabel}, ${chosen.value.label}` : props.inputLabel))
/** B-SEGFIELD-1, -3: the placeholder is the name with the option where it fits, else the name alone (the option stays
 *  beside it as the suffix) — never a cut placeholder at 390 px. */
const room = ref<number | null>(null)
let canvas: CanvasRenderingContext2D | null | undefined
function textWidth(text: string, el: HTMLElement): number | null {
  if (canvas === undefined) {
    try {
      canvas = document.createElement('canvas').getContext('2d')
    } catch {
      canvas = null
    }
  }
  if (!canvas) return null
  canvas.font = getComputedStyle(el).font
  return canvas.measureText(text).width
}
const fullWidth = ref<number | null>(null)
function measure() {
  const el = track.value?.querySelector<HTMLInputElement>('.tb-segf-input')
  if (!el) return
  const cs = getComputedStyle(el)
  room.value = el.clientWidth - parseFloat(cs.paddingLeft || '0') - parseFloat(cs.paddingRight || '0')
  fullWidth.value = textWidth(inputName.value, el)
}
const placeholder = computed(() => placeholderFor(props.inputLabel, chosen.value?.label ?? null, fullWidth.value, room.value))
let ro: ResizeObserver | null = null
onMounted(() => {
  measure()
  if (typeof ResizeObserver !== 'undefined' && track.value) {
    ro = new ResizeObserver(measure)
    ro.observe(track.value)
  }
})
onBeforeUnmount(() => ro?.disconnect())
watch(inputName, () => void nextTick(measure))
const describedBy = computed(() => (props.error ? `${uid}-err` : props.hint ? `${uid}-hint` : undefined))

function focusIn(sel: string) {
  void nextTick(() => track.value?.querySelector<HTMLElement>(sel)?.focus())
}
function choose(v: string) {
  const o = props.options.find((x) => x.value === v)
  if (!o || o.disabled) return
  if (v !== model.value) model.value = v
  focusIn('.tb-segf-input')
}
function onKey(e: KeyboardEvent) {
  const next = moveChoice(props.options, model.value, e.key)
  if (next === null) return
  e.preventDefault()
  if (next !== model.value) model.value = next
  focusIn(`.tb-segf-radio[data-value="${CSS.escape(next)}"]`)
}
</script>

<template>
  <div class="tb-segf-host">
    <div ref="track" class="nav nav-segmented tb-segf" role="radiogroup" :aria-label="label" :aria-describedby="describedBy">
      <div v-for="o in options" :key="o.value" class="tb-segf-opt" :class="{ 'is-active': o.value === model, 'is-invalid': o.value === model && !!error }">
        <button
          v-press.tint
          type="button"
          role="radio"
          class="nav-link tb-segf-radio"
          :class="{ active: o.value === model }"
          :data-value="o.value"
          :aria-checked="o.value === model"
          :tabindex="o.value === model ? 0 : -1"
          :disabled="o.disabled"
          @click="choose(o.value)"
          @keydown="onKey"
        >
          {{ o.label }}
        </button>
        <input
          v-if="o.value === model"
          :id="uid"
          v-model="value"
          v-digits="digits"
          type="text"
          class="form-control tb-segf-input"
          :inputmode="inputmode"
          :placeholder="placeholder"
          :aria-label="inputName"
          :aria-invalid="!!error || undefined"
          :aria-describedby="describedBy"
          autocomplete="off"
        />
        <TInfo v-if="o.info" :text="o.info" :label="o.infoLabel ?? o.label" />
      </div>
    </div>
    <div v-if="error" :id="`${uid}-err`" class="invalid-feedback d-block">{{ error }}</div>
    <small v-else-if="hint" :id="`${uid}-hint`" class="form-hint d-block mt-1">{{ hint }}</small>
  </div>
</template>
