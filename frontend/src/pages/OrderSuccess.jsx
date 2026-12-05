import { Link, useParams } from 'react-router-dom'
import { useFetch } from '../lib/useFetch'
import { useStore } from '../context/StoreContext'
import { rupiah } from '../lib/format'
import { ErrorBox, Loader } from '../components/ui'

export default function OrderSuccess() {
  const { number } = useParams()
  const { settings } = useStore()
  const { data, loading, error } = useFetch(`/orders/${number}`)

  if (loading) return <Loader />
  if (error) return <ErrorBox error={error} />
  const o = data.data

  return (
    <>
      <section className="breadcrumb-section pt-0">
        <div className="container-fluid-lg">
          <div className="row">
            <div className="col-12">
              <div className="breadcrumb-contain breadcrumb-order">
                <div className="order-box">
                  <div className="order-image">
                    <div className="checkmark">
                      <svg className="star" height="19" viewBox="0 0 19 19" width="19"><path d="M8.296.747c.532-.972 1.393-.973 1.925 0l2.665 4.872 4.876 2.66c.974.532.975 1.393 0 1.926l-4.875 2.666-2.664 4.876c-.53.972-1.39.973-1.924 0l-2.664-4.876L.76 10.206c-.972-.532-.973-1.393 0-1.925l4.872-2.66L8.296.746z" /></svg>
                      <svg className="checkmark__check" height="36" viewBox="0 0 48 36" width="48"><path d="M47.248 3.9L43.906.667a2.428 2.428 0 0 0-3.344 0l-23.63 23.09-9.554-9.338a2.432 2.432 0 0 0-3.345 0L.692 17.654a2.236 2.236 0 0 0 .002 3.233l14.567 14.175c.926.894 2.42.894 3.342.01L47.248 7.128c.922-.89.922-2.34 0-3.23" /></svg>
                      <svg className="checkmark__background" height="115" viewBox="0 0 120 115" width="120"><path d="M107.332 72.938c-1.798 5.557 4.564 15.334 1.21 19.96-3.387 4.674-14.646 1.605-19.298 5.003-4.61 3.368-5.163 15.074-10.695 16.878-5.344 1.743-12.628-7.35-18.545-7.35-5.922 0-13.206 9.088-18.543 7.345-5.538-1.804-6.09-13.515-10.696-16.877-4.657-3.398-15.91-.334-19.297-5.002-3.356-4.627 3.006-14.404 1.208-19.962C10.93 67.576 0 63.442 0 57.5c0-5.943 10.93-10.076 12.668-15.438 1.798-5.557-4.564-15.334-1.21-19.96 3.387-4.674 14.646-1.605 19.298-5.003C35.366 13.73 35.92 2.025 41.45.22c5.344-1.743 12.628 7.35 18.545 7.35 5.922 0 13.206-9.088 18.543-7.345 5.538 1.804 6.09 13.515 10.696 16.877 4.657 3.398 15.91.334 19.297 5.002 3.356 4.627-3.006 14.404-1.208 19.962C109.07 47.424 120 51.562 120 57.5c0 5.943-10.93 10.076-12.668 15.438z" /></svg>
                    </div>
                  </div>
                  <div className="order-contain">
                    <h3 className="theme-color">Pesanan Berhasil Dibuat</h3>
                    <h5 className="text-content">Terima kasih! Pesanan Anda sedang menunggu diproses.</h5>
                    <h6>No. Pesanan: <strong>{o.order_number}</strong></h6>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="cart-section section-b-space">
        <div className="container-fluid-lg">
          <div className="row g-sm-4 g-3 justify-content-center">
            <div className="col-xxl-6 col-lg-8">
              <div className="summery-box p-sticky">
                <div className="summery-header"><h3>Ringkasan</h3></div>
                <div className="summery-contain">
                  <ul>
                    {o.items.map((i) => (
                      <li key={i.product_id ?? i.name}><h4>{i.name} x {i.quantity}</h4><h4 className="price">{rupiah(i.subtotal)}</h4></li>
                    ))}
                    <li><h4>Subtotal</h4><h4 className="price">{rupiah(o.subtotal)}</h4></li>
                    {o.discount > 0 && <li><h4>Diskon {o.coupon_code}</h4><h4 className="price">(-) {rupiah(o.discount)}</h4></li>}
                    <li><h4>Pajak</h4><h4 className="price">{rupiah(o.tax)}</h4></li>
                    <li><h4>Ongkos Kirim{o.shipping_service && <small className="ws-ship-sum">{o.shipping_courier} {o.shipping_service}{o.shipping_etd && ` · ${o.shipping_etd}`}</small>}</h4><h4 className="price">{o.shipping_cost ? rupiah(o.shipping_cost) : 'Gratis'}</h4></li>
                    {o.shipping_discount > 0 && <li><h4>Potongan Ongkir</h4><h4 className="price">(-) {rupiah(o.shipping_discount)}</h4></li>}
                  </ul>
                </div>
                <ul className="summery-total">
                  <li className="list-total border-top-0"><h4>Total</h4><h4 className="price theme-color">{rupiah(o.total)}</h4></li>
                </ul>
                <div className="p-3">
                  <p className="mb-1"><strong>Dikirim ke:</strong> {o.customer_name} ({o.customer_phone})</p>
                  <p className="mb-1 text-content">{o.shipping_address}, {o.shipping_city} {o.shipping_postal_code}</p>
                  <p className="mb-1"><strong>Pembayaran:</strong> {o.payment_method}</p>
                  {o.payment_method === 'Transfer Bank' && settings.bank_accounts && (
                    <div className="alert alert-light border mt-2" style={{ whiteSpace: 'pre-line' }}>
                      Silakan transfer <strong>{rupiah(o.total)}</strong> ke:{'\n'}{settings.bank_accounts}
                    </div>
                  )}
                  <div className="d-flex gap-2 mt-3">
                    <Link to={`/account/orders/${o.order_number}`} className="btn btn-animation">Lihat Pesanan</Link>
                    <Link to="/shop" className="btn btn-light">Belanja Lagi</Link>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  )
}
