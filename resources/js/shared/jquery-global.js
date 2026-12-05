import jQuery from 'jquery'

// Legacy plugins and Blade inline scripts expect jQuery on window.
jQuery.fn.size = jQuery.fn.size || function () {
  return this.length
}

window.$ = window.jQuery = jQuery

export default jQuery
