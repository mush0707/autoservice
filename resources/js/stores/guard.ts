import { defineStore } from 'pinia'
import { ref } from 'vue'

/**
 * The one unsaved-changes question of the app (B-GUARD-*): any window, panel, sheet or page asks it through
 * `ask()` and waits for the answer; `TGuardHost` (mounted once by the app) draws it as a small centred confirm —
 * «Մնալ» (the safe answer, focused) and «Չպահպանել ու փակել». A second question while one is open shares its answer.
 */
export const useGuard = defineStore('guard', () => {
  const open = ref(false)
  const leaving = ref(false)
  let waiters: ((leave: boolean) => void)[] = []

  /** `leaving`: the question is about leaving the page (the button then reads «Չպահպանել ու դուրս գալ»). */
  function ask(opts: { leaving?: boolean } = {}): Promise<boolean> {
    leaving.value = !!opts.leaving
    open.value = true
    return new Promise((resolve) => waiters.push(resolve))
  }
  function answer(leave: boolean) {
    open.value = false
    const w = waiters
    waiters = []
    w.forEach((f) => f(leave))
  }
  return { open, leaving, ask, answer }
})
