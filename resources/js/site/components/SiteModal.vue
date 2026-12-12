<script setup lang="ts">
import { IconX } from '@tabler/icons-vue'
import { ref, toRef } from 'vue'
import { useLayer } from '@/ui/useLayer'
import { vPress } from '@/ui/press'
import { useSite } from '../useSite'

/**
 * A window of the site (P9's order) in the site's own look, on the kit's layer logic (`useLayer`, B-SITE-20): Escape and
 * the ✕ close it, Tab stays inside, the page does not scroll under it, the focus goes back to the opener (B-MODAL-6,
 * B-BASE-9, -10); a form inside never closes on an outside press (B-MODAL-7); a bottom sheet on a phone. `busy` keeps it open while a request is sent (B-BASE-12).
 */
const props = withDefaults(defineProps<{ open: boolean; title: string; busy?: boolean }>(), { busy: false })
const emit = defineEmits<{ close: [] }>()
const { t } = useSite()
const panel = ref<HTMLElement | null>(null)
const close = () => !props.busy && emit('close')
useLayer(toRef(props, 'open'), panel, close, () => !props.busy)
</script>

<template>
  <Teleport to="#site-layer" defer>
    <Transition name="site-modal">
      <div v-if="open" class="mdl">
        <div ref="panel" class="mdc" role="dialog" aria-modal="true" :aria-label="title" tabindex="-1">
          <div class="mdh"><b>{{ title }}</b><button v-press type="button" class="ib" :aria-label="t('site.nav.close')" :disabled="busy" @click="close"><IconX :size="18" /></button></div>
          <slot />
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
