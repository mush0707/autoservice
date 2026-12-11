import { onBeforeUnmount, ref, watch } from 'vue'
import { SKELETON_DELAY } from '@/ui/motion'

/** B-STATE-4, B-MOTION-22: a loading sign appears only after `--delay-loading` of waiting, never for a fast answer. */
export function useSlow(waiting: () => boolean) {
  const slow = ref(false)
  let timer: ReturnType<typeof setTimeout> | null = null
  watch(waiting, (w) => {
    if (timer) clearTimeout(timer)
    slow.value = false
    if (w) timer = setTimeout(() => (slow.value = true), SKELETON_DELAY)
  }, { immediate: true })
  onBeforeUnmount(() => timer && clearTimeout(timer))
  return slow
}
