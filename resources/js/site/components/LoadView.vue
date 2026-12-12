<script setup lang="ts">
import { IconPhone, IconRefresh, IconWifiOff } from '@tabler/icons-vue'
import type { LoadState } from '../useSite'
import { useSite, useSettings } from '../useSite'
import { telHref } from '../format'
import { vPress } from '@/ui/press'

/**
 * A page's data states (B-SITE-4, P10): the skeleton after `--delay-loading` (B-STATE-4), the offline card with the phone and
 * «Թարմացնել» when the read failed; the content when ready. `gone` and `missing` are the page's own (P3, P5).
 */
defineProps<{ state: LoadState; slow: boolean; skeleton?: 'cards' | 'page' }>()
defineEmits<{ reload: [] }>()
const { t } = useSite()
const settings = useSettings()
</script>

<template>
  <div v-if="state === 'loading' || state === 'idle'" :aria-busy="true">
    <span class="vh" role="status">{{ t('site.common.loading') }}</span>
    <div v-if="slow && skeleton !== 'page'" class="g3"><div v-for="i in 3" :key="i" class="skel card" /></div>
    <div v-else-if="slow" class="col g20"><div class="skel line" /><div class="skel card" /></div>
  </div>
  <div v-else-if="state === 'error'" class="errp" role="alert">
    <span class="chip"><IconWifiOff :size="16" />{{ t('site.state.offH') }}</span>
    <h2>{{ t('site.state.offH2') }}</h2>
    <p class="lead">{{ t('site.state.offP') }}</p>
    <div class="row wrapx">
      <a class="pill" :href="telHref(settings?.phone ?? '')"><IconPhone :size="16" />{{ settings?.phone ?? t('site.common.call') }}</a>
      <button v-press type="button" class="pill ol" @click="$emit('reload')"><IconRefresh :size="16" />{{ t('site.common.reload') }}</button>
    </div>
  </div>
  <slot v-else-if="state === 'ready'" />
  <slot v-else name="other" />
</template>
