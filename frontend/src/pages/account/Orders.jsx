import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { Box } from '../../components/icons'
import { useFetch } from '../../lib/useFetch'
import { api } from '../../lib/api'
import { formatDate, rupiah, STATUS_CLASS } from '../../lib/format'
import { useToast } from '../../context/ToastContext'
import { Empty, ErrorBox, Loader, Pagination } from '../../components/ui'
import { Title } from './AccountLayout'

export function OrderCard({ order: o }) {
  const first = o.items[0]
  return (
    <div className="dashboard-bg-box ws-order-card mb-3">
      <div className="ws-order-head">
        <Box className="theme-color" />
        <Link to={`/account/orders/${o.order_number}`} className="fw-bold">#{o.order_number}</Link>
        <span className={`fw-bold ${STATUS_CLASS[o.status]}`}>{o.status_label}</span>
        <small className="text-content">· {o.payment_label}</small>
        <small className="text-content ms-auto">{formatDate(o.date, true)}</small>
      </div>
      {first && (
        <Link to={`/account/orders/${o.order_number}`} className="ws-order-body">
          {first.thumbnail && <img src={first.thumbnail} alt="" />}
          <div className="flex-grow-1">
            <h5 className="mb-1">{first.name}{o.items.length > 1 ? ` + ${o.items.length - 1} produk lainnya` : ''}</h5>
            <span className="text-content">{first.quantity} x {rupiah(first.price)}</span>
          </div>
          <div className="text-end">
            <small className="text-content d-block">Total</small>
            <strong className="theme-color">{rupiah(o.total)}</strong>
          </div>
        </Link>
      )}
    </div>
  )
}

export default function Orders() {
  const [page, setPage] = useState(1)
  const { data, loading, error, reload } = useFetch('/orders', { page })

  return (
    <div className="dashboard-order">
      <Title>Riwayat Pesanan</Title>
      {loading ? (
        <Loader />
      ) : error ? (
        <ErrorBox error={error} onRetry={reload} />
      ) : data.data.length === 0 ? (
        <Empty title="Belum ada pesanan"><Link to="/shop" className="btn btn-animation mx-auto d-inline-flex mt-2">Mulai Belanja</Link></Empty>
      ) : (
        <>
          <div className="order-contain">{data.data.map((o) => <OrderCard key={o.order_number} order={o} />)}</div>
          <Pagination meta={data.meta} onChange={setPage} />
        </>
      )}
    </div>
  )
}

export function OrderDetail() {
  const { number } = useParams()
  const toast = useToast()
  const { data, loading, error, reload } = useFetch(`/orders/${number}`)
  const [busy, setBusy] = useState(false)

  if (loading) return <Loader />
  if (error) return <ErrorBox error={error} />
  const o = data.data

  const cancel = async () => {
    if (!window.confirm('Batalkan pesanan ini?')) return
    setBusy(true)
    try {
      const r = await api(`/orders/${number}/cancel`, { method: 'POST' })
      toast(r.message)
      reload()
    } catch (err) {
      toast(err.message, 'error')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="dashboard-order">
      <Title>Pesanan #{o.order_number}</Title>
      <div className="d-flex flex-wrap gap-3 align-items-center mb-3">
        <span className={`fw-bold ${STATUS_CLASS[o.status]}`}>{o.status_label}</span>
        <span className="text-content">{o.payment_label} · {o.payment_method}</span>
        <span className="text-content">{formatDate(o.date, true)}</span>
        {o.can_cancel && <button className="btn btn-sm btn-outline-danger ms-auto" onClick={cancel} disabled={busy}>Batalkan Pesanan</button>}
      </div>

      <div className="table-responsive dashboard-bg-box mb-4">
        <table className="table mb-0">
          <thead><tr><th>Produk</th><th className="text-end">Harga</th><th className="text-end">Qty</th><th className="text-end">Subtotal</th></tr></thead>
          <tbody>
            {o.items.map((i, idx) => (
              <tr key={idx}>
                <td>
                  <div className="d-flex align-items-center gap-2">
                    {i.thumbnail && <img src={i.thumbnail} alt="" style={{ width: 48, height: 48, objectFit: 'contain' }} />}
                    {i.slug ? <Link to={`/product/${i.slug}`}>{i.name}</Link> : i.name}
                  </div>
                </td>
                <td className="text-end">{rupiah(i.price)}</td>
                <td className="text-end">{i.quantity}</td>
                <td className="text-end">{rupiah(i.subtotal)}</td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr><td colSpan="3" className="text-end">Subtotal</td><td className="text-end">{rupiah(o.subtotal)}</td></tr>
            {o.discount > 0 && <tr><td colSpan="3" className="text-end">Diskon {o.coupon_code}</td><td className="text-end">- {rupiah(o.discount)}</td></tr>}
            <tr><td colSpan="3" className="text-end">Pajak</td><td className="text-end">{rupiah(o.tax)}</td></tr>
            <tr><td colSpan="3" className="text-end">Ongkos Kirim{o.shipping_service && ` (${o.shipping_courier} ${o.shipping_service})`}</td><td className="text-end">{o.shipping_cost ? rupiah(o.shipping_cost) : 'Gratis'}</td></tr>
            {o.shipping_discount > 0 && <tr><td colSpan="3" className="text-end">Potongan Ongkir {o.coupon_code}</td><td className="text-end">- {rupiah(o.shipping_discount)}</td></tr>}
            <tr><th colSpan="3" className="text-end">Total</th><th className="text-end theme-color">{rupiah(o.total)}</th></tr>
          </tfoot>
        </table>
      </div>

      <div className="row g-4">
        <div className="col-md-6">
          <div className="dashboard-bg-box h-100">
            <h4 className="mb-2">Pengiriman</h4>
            <p className="mb-1"><strong>{o.customer_name}</strong> · {o.customer_phone}</p>
            <p className="text-content mb-2">{o.shipping_address}, {o.shipping_city} {o.shipping_postal_code}</p>
            {o.shipping_service && (
              <p className="mb-2">Layanan: <strong>{o.shipping_courier} {o.shipping_service}</strong>{o.shipping_etd && <span className="text-content"> · estimasi {o.shipping_etd}</span>}</p>
            )}
            {o.tracking_number ? (
              <p className="mb-0">Kurir: <strong>{o.shipping_courier || '-'}</strong> · Resi: <strong>{o.tracking_number}</strong></p>
            ) : (
              <p className="text-content mb-0">Nomor resi akan muncul setelah pesanan dikirim.</p>
            )}
            {o.notes && <p className="mt-2 mb-0"><em>Catatan: {o.notes}</em></p>}
          </div>
        </div>
        <div className="col-md-6">
          <div className="dashboard-bg-box h-100">
            <h4 className="mb-2">Riwayat Status</h4>
            <ul className="ws-timeline">
              {o.histories.map((h, idx) => (
                <li key={idx}>
                  <strong>{h.status}</strong> <small className="text-content">{formatDate(h.date, true)}</small>
                  {h.note && <div className="text-content small">{h.note}</div>}
                </li>
              ))}
            </ul>
          </div>
        </div>
      </div>
      <Link to="/account/orders" className="btn btn-light mt-4"><i className="fa-solid fa-arrow-left me-2" />Kembali</Link>
    </div>
  )
}
