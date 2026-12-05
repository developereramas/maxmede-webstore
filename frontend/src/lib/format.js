export const rupiah = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID')

export const formatDate = (iso, withTime = false) =>
  iso
    ? new Date(iso).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
      })
    : '-'

/** Path aset template di folder public (menyesuaikan base path saat build). */
export const asset = (p) => import.meta.env.BASE_URL + 'assets/' + p.replace(/^\//, '')

export const STATUS_CLASS = {
  pending: 'text-warning',
  processing: 'text-info',
  shipped: 'text-primary',
  delivered: 'theme-color',
  cancelled: 'text-danger',
}
