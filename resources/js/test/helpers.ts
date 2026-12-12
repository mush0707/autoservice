import { mount, type VueWrapper } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { createI18n } from 'vue-i18n'
import { defineComponent, h, type Component } from 'vue'
import hy from '@/i18n/hy'
import en from '@/i18n/en'

export function makeI18n(locale: 'hy' | 'en' = 'hy') {
  return createI18n({ legacy: false, locale, fallbackLocale: 'hy', messages: { hy, en } })
}

/** Vue Test Utils stubs <TransitionGroup> with an element of its own; this one renders its `tag` (a tbody, a div)
 *  so the markup under test is the real one. <Transition> keeps VTU's stub, which renders its child at once. */
export const TransitionGroupStub = defineComponent({
  name: 'TransitionGroup',
  inheritAttrs: false,
  props: { tag: { type: String, default: undefined }, name: { type: String, default: undefined } },
  setup(props, { slots, attrs }) {
    return () => (props.tag ? h(props.tag, attrs, slots.default?.()) : slots.default?.())
  },
})

/** Mounts a kit component with i18n (HY by default) and Pinia. Props are loose: generic components (DataTable)
 *  cannot be inferred from a test's object literal. */
// eslint-disable-next-line @typescript-eslint/no-explicit-any
// eslint-disable-next-line @typescript-eslint/no-explicit-any
export function mountKit(component: Component, options: { props?: Record<string, unknown>; locale?: 'hy' | 'en'; slots?: Record<string, any> } = {}): VueWrapper<any> {
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  return mount(component as any, {
    attachTo: document.body,
    props: options.props,
    slots: options.slots,
    global: { plugins: [makeI18n(options.locale), createPinia()], stubs: { TransitionGroup: TransitionGroupStub, 'transition-group': TransitionGroupStub } },
  })
}
