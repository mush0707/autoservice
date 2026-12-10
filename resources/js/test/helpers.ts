import { mount, type VueWrapper } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { createI18n } from 'vue-i18n'
import type { Component } from 'vue'
import hy from '@/i18n/hy'
import en from '@/i18n/en'

export function makeI18n(locale: 'hy' | 'en' = 'hy') {
  return createI18n({ legacy: false, locale, fallbackLocale: 'hy', messages: { hy, en } })
}

/** Mounts a kit component with i18n (HY by default) and Pinia. Props are loose: generic components (DataTable)
 *  cannot be inferred from a test's object literal. */
// eslint-disable-next-line @typescript-eslint/no-explicit-any
export function mountKit(component: Component, options: { props?: Record<string, unknown>; locale?: 'hy' | 'en' } = {}): VueWrapper<any> {
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  return mount(component as any, {
    attachTo: document.body,
    props: options.props,
    global: { plugins: [makeI18n(options.locale), createPinia()] },
  })
}
