export function configureToastr(toastr) {
  toastr.options = {
    closeButton: true,
    debug: false,
    positionClass: 'toast-top-right',
    showDuration: '1000',
    hideDuration: '5000',
    timeOut: '5000',
    extendedTimeOut: '1000',
    showEasing: 'swing',
    hideEasing: 'linear',
    showMethod: 'fadeIn',
    hideMethod: 'fadeOut'
  }
}

export function showMessage(data) {
  const type = ['success', 'warning', 'info'].includes(data.status) ? data.status : 'error'
  window.toastr[type](data.message, 'Thông báo')
}
