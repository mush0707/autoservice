<script setup lang="ts">
/** The toasts of `useToasts()`, mounted once by the app (B-TOAST-*): bottom right (above the bottom on a phone), one
 *  per kind, at most three; in from 16 px below, out 8 px down, the others move to their place (B-TOAST-8);
 *  a replaced toast keeps its slot and only its content fades in (B-TOAST-9); hover / focus pauses it; it never
 *  takes the focus (B-TOAST-6); its close is bordered with a 44 px target on touch (B-TOAST-5); its one action, when it
 *  has one, is a bordered button that runs it and closes the toast (B-TOAST-10). */
import { useI18n } from 'vue-i18n'
import { IconAlertTriangle, IconCircleCheck, IconInfoCircle, IconX } from '@tabler/icons-vue'
import { useToasts, type ToastKind } from '@/stores/toasts'
import { vPress } from './press'

const toasts = useToasts()
const { t } = useI18n()
const icon = { success: IconCircleCheck, info: IconInfoCircle, warning: IconAlertTriangle, danger: IconAlertTriangle }
const tone: Record<ToastKind, string> = { success: 'text-success', info: 'text-azure', warning: 'text-warning', danger: 'text-danger' }
</script>

<template>
  <div class="tb-toasts">
    <div class="visually-hidden" aria-live="polite">
      <template v-for="x in toasts.items" :key="`${x.id}.${x.rev}`"><span v-if="x.kind !== 'danger'">{{ x.title }}. {{ x.text }}</span></template>
    </div>
    <div class="visually-hidden" aria-live="assertive">
      <template v-for="x in toasts.items" :key="`${x.id}.${x.rev}`"><span v-if="x.kind === 'danger'">{{ x.title }}. {{ x.text }}</span></template>
    </div>
    <TransitionGroup name="tb-toast" tag="div" class="tb-toast-stack">
      <div
        v-for="x in toasts.items"
        :key="x.id"
        class="toast show"
        :data-kind="x.kind"
        @mouseenter="toasts.pause(x.id)"
        @mouseleave="toasts.resume(x.id)"
        @focusin="toasts.pause(x.id)"
        @focusout="toasts.resume(x.id)"
      >
        <Transition name="tb-swap" mode="out-in">
          <div :key="x.rev">
            <div class="toast-header gap-2">
              <component :is="icon[x.kind]" :size="18" :class="tone[x.kind]" aria-hidden="true" />
              <strong class="me-auto">{{ x.title }}</strong>
              <button v-press type="button" class="btn btn-icon btn-sm btn-quiet tb-hit" :aria-label="t('ui.close')" :title="t('ui.close')" @click="toasts.dismiss(x.id)">
                <IconX :size="14" />
              </button>
            </div>
            <div v-if="x.text || x.action" class="toast-body d-flex align-items-center gap-2 flex-wrap">
              <span v-if="x.text" class="flex-fill">{{ x.text }}</span>
              <button v-if="x.action" v-press type="button" class="btn btn-sm ms-auto" @click="toasts.act(x.id)">{{ x.action.label }}</button>
            </div>
          </div>
        </Transition>
      </div>
    </TransitionGroup>
  </div>
</template>
