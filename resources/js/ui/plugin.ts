import type { App } from 'vue'
import { vPress } from './press'

/** The kit's directives for pages: `v-press` (B-PRESS-*). The kit's own components import it directly. */
export const kit = {
  install(app: App) {
    app.directive('press', vPress)
  },
}
