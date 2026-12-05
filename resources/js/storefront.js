// Storefront (theme-phiten). Globals first: legacy scripts and Blade inline
// module scripts rely on window.jQuery, window.axios and window._.
import './shared/jquery-global'
import './storefront/globals'
import '@theme/js/bootstrap.min.js?classic'
import '@theme/js/toastr.min.js?classic'
import '@theme/js/script.js?classic'
import { mountStorefront } from './storefront/app'
import { configureToastr, showNotificationMessage } from './storefront/notifications'

configureToastr(window.toastr)

window.showNotificationMessage = showNotificationMessage
window.StorefrontApp = { mount: mountStorefront }
