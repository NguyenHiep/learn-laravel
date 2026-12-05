export function configureToastr(toastr) {
  toastr.options = {
    closeButton: true,
    debug: false,
    // Messages can contain user input; never render them as HTML.
    escapeHtml: true,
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

export function showNotificationMessage(data) {
  const status = data?.status
  if (['success', 'warning', 'info', 'error'].includes(status)) {
    window.toastr[status](data.message, 'Thông báo')
  }
}
