<script setup lang="ts">
/** PX-23: «🖥 1440 px» — the device's icon in its own colour beside the width. */
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { IconDeviceDesktop, IconDeviceMobile, IconDeviceTablet } from '@tabler/icons-vue'
import { deviceOf } from './logic/device'
const props = defineProps<{ width: number }>()
const { t } = useI18n()
const device = computed(() => deviceOf(props.width))
const icon = { desktop: IconDeviceDesktop, tablet: IconDeviceTablet, phone: IconDeviceMobile }
</script>

<template>
  <span class="tb-dev" :class="`tb-dev-${device}`" :title="t(`ui.device.${device}`)">
    <component :is="icon[device]" :size="18" stroke-width="1.75" :aria-label="t(`ui.device.${device}`)" />
    <span>{{ width }} px</span>
  </span>
</template>
