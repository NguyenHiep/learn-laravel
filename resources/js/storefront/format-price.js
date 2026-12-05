const formatter = new Intl.NumberFormat('vi', {
  style: 'currency',
  currency: 'VND',
  minimumFractionDigits: 0
})

export function formatPrice(value) {
  return typeof value === 'number' ? formatter.format(value) : value
}
