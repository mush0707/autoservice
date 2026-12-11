import type { App } from 'vue'
import { vPress } from './press'
import { vDigits } from './digits'

/** The kit's directives for pages: `v-press` (B-PRESS-*), `v-digits` (B-FIELD-8). The kit's own components import them directly. */
export const kit = {
  install(app: App) {
    app.directive('press', vPress)
    app.directive('digits', vDigits)
  },
}
