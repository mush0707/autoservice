import { defineStore } from 'pinia'
import { ref, watch } from 'vue'

export type Theme = 'light' | 'dark'
const KEY = 'tb.theme'

function initial(): Theme {
  try {
    const v = localStorage.getItem(KEY)
    if (v === 'light' || v === 'dark') return v
  } catch {
    /* ignore */
  }
  return typeof matchMedia === 'function' && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

/** Light / dark through Tabler's own switch: data-bs-theme on <html>. */
export const usePrefs = defineStore('prefs', () => {
  const theme = ref<Theme>(initial())
  function apply(t: Theme) {
    document.documentElement.setAttribute('data-bs-theme', t)
  }
  apply(theme.value)
  watch(theme, (t) => {
    apply(t)
    try {
      localStorage.setItem(KEY, t)
    } catch {
      /* ignore */
    }
  })
  function toggleTheme() {
    theme.value = theme.value === 'dark' ? 'light' : 'dark'
  }
  return { theme, toggleTheme }
})
