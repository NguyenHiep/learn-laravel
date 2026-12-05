import { createApp } from 'vue'
import { formatPrice } from './format-price'
import { storefrontMixin } from './mixin'
import { ValidationObserver, ValidationProvider } from './validation'

/**
 * Mounts the storefront Vue 3 app on the Blade-rendered #wrapper markup.
 * Page views pass their own options (data must be a function).
 */
export function mountStorefront(options = {}, selector = '#wrapper') {
  const app = createApp({
    created() {
      this.getListItemCart()
    },
    ...options
  })

  app.mixin(storefrontMixin)
  app.component('ValidationProvider', ValidationProvider)
  app.component('ValidationObserver', ValidationObserver)
  // Vue 2 filters / implicit globals used by the Blade templates.
  app.config.globalProperties.formatPrice = formatPrice
  app.config.globalProperties.WifeCart = window.WifeCart

  const vm = app.mount(selector)
  window.vm = vm

  return vm
}
