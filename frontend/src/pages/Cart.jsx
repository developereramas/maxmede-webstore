import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useCart } from '../context/CartContext'
import { useWishlist } from '../context/WishlistContext'
import { useToast } from '../context/ToastContext'
import { useQuote } from '../lib/useQuote'
import { rupiah } from '../lib/format'
import { Breadcrumb, Empty, QtyInput } from '../components/ui'

const discountLabel = (coupon) =>
  coupon?.scope === 'product' ? 'Diskon Produk' : coupon?.scope === 'order' ? 'Diskon Belanja' : 'Diskon Kupon'

/** Teks ongkir: nominal, "Gratis", atau keterangan bila kurir belum dipilih. */
function shippingText(quote, pending) {
  if (!quote) return '-'
  if (quote.shipping === null) return quote.shipping_info?.mode === 'courier' ? pending : '-'
  return quote.shipping === 0 ? 'Gratis' : rupiah(quote.shipping)
}

export function CartSummary({ quote, loading, children, showCoupon = true, shippingPending = 'Dihitung saat checkout' }) {
  const cart = useCart()
  const [code, setCode] = useState(cart.couponCode)
  const apply = () => cart.setCouponCode(code.trim().toUpperCase())

  return (
    <>
      <div className="summery-contain">
        {showCoupon && (
          <div className="coupon-cart">
            <h6 className="text-content mb-2">Pakai Kupon</h6>
            {/* div, bukan form: komponen ini juga dipakai di dalam form checkout */}
            <div className="mb-3 coupon-box input-group">
              <input type="text" className="form-control text-uppercase" placeholder="Masukkan kode kupon" value={code}
                onChange={(e) => setCode(e.target.value)}
                onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); apply() } }} />
              {cart.couponCode ? (
                <button type="button" className="btn-apply" onClick={() => { setCode(''); cart.setCouponCode('') }}>Hapus</button>
              ) : (
                <button type="button" className="btn-apply" onClick={apply}>Pakai</button>
              )}
            </div>
            {cart.couponCode && quote?.coupon_message && (
              <p className={`small ${quote.coupon ? 'theme-color' : 'text-danger'}`}>{quote.coupon_message}</p>
            )}
          </div>
        )}
        <ul>
          <li><h4>Subtotal</h4><h4 className="price">{rupiah(quote?.subtotal ?? cart.total)}</h4></li>
          {(quote?.discount > 0 || !quote?.coupon || quote.coupon.scope !== 'shipping') && (
            <li><h4>{discountLabel(quote?.coupon)}</h4><h4 className="price">(-) {rupiah(quote?.discount ?? 0)}</h4></li>
          )}
          <li><h4>Pajak</h4><h4 className="price">{rupiah(quote?.tax ?? 0)}</h4></li>
          <li className="align-items-start">
            <h4>Ongkos Kirim{quote?.shipping_info?.selected && <small className="ws-ship-sum">{quote.shipping_info.selected.courier} {quote.shipping_info.selected.service}</small>}</h4>
            <h4 className="price text-end">{shippingText(quote, shippingPending)}</h4>
          </li>
          {quote?.shipping_discount > 0 && (
            <li><h4>Potongan Ongkir</h4><h4 className="price">(-) {rupiah(quote.shipping_discount)}</h4></li>
          )}
        </ul>
        {quote && quote.shipping > 0 && quote.free_shipping_min > 0 && quote.free_shipping_min > quote.subtotal && (
          <p className="small text-content mb-0">Belanja {rupiah(quote.free_shipping_min - quote.subtotal)} lagi untuk gratis ongkir.</p>
        )}
      </div>
      <ul className="summery-total">
        <li className="list-total border-top-0">
          <h4>Total</h4>
          <h4 className="price theme-color">{loading && !quote ? '...' : rupiah(quote?.total ?? cart.total)}</h4>
        </li>
      </ul>
      {children}
    </>
  )
}

export default function Cart() {
  const cart = useCart()
  const wishlist = useWishlist()
  const toast = useToast()
  const navigate = useNavigate()
  const { quote, loading } = useQuote()

  if (cart.items.length === 0) {
    return (
      <>
        <Breadcrumb title="Keranjang" />
        <Empty title="Keranjang Anda masih kosong" image="images/inner-page/cart-empty.webp" imageClass="ws-empty-cart">
          <Link to="/shop" className="btn btn-animation mx-auto mt-3 d-inline-flex">Mulai Belanja</Link>
        </Empty>
      </>
    )
  }

  const errorOf = (i) => quote?.errors.find((e) => e.product_id === i.product_id && (!e.flash || i.flash))?.message
  const hasErrors = quote?.errors.length > 0

  return (
    <>
      <Breadcrumb title="Keranjang" />
      <section className="cart-section section-b-space">
        <div className="container-fluid-lg">
          <div className="row g-sm-5 g-3">
            <div className="col-xxl-9">
              <div className="cart-table">
                <div className="table-responsive-xl">
                  <table className="table">
                    <tbody>
                      {cart.items.map((i) => {
                        const saving = i.price - i.final_price
                        return (
                          <tr className="product-box-contain" key={i.key}>
                            <td className="product-detail">
                              <div className="product border-0">
                                <Link to={`/product/${i.slug}`} className="product-image">
                                  <img src={i.thumbnail} className="img-fluid" alt="" />
                                </Link>
                                <div className="product-detail">
                                  <ul>
                                    <li className="name"><Link to={`/product/${i.slug}`}>{i.name}</Link></li>
                                    <li className="text-content"><span className="text-title">Satuan</span> - {i.unit}</li>
                                    {i.flash && <li><span className="ws-cart-flash"><i className="fa-solid fa-bolt" /> Flash Sale</span></li>}
                                    {errorOf(i) && <li className="text-danger small">{errorOf(i)}</li>}
                                  </ul>
                                </div>
                              </div>
                            </td>
                            <td className="price">
                              <h4 className="table-title text-content">Harga</h4>
                              <h5>{rupiah(i.final_price)} {saving > 0 && <del className="text-content">{rupiah(i.price)}</del>}</h5>
                              {saving > 0 && <h6 className="theme-color">Hemat : {rupiah(saving)}</h6>}
                            </td>
                            <td className="quantity">
                              <h4 className="table-title text-content">Jumlah</h4>
                              <div className="quantity-price">
                                <QtyInput value={i.quantity} max={i.max ?? i.stock} onChange={(q) => cart.setQty(i.key, q)} />
                              </div>
                            </td>
                            <td className="subtotal">
                              <h4 className="table-title text-content">Total</h4>
                              <h5>{rupiah(i.final_price * i.quantity)}</h5>
                            </td>
                            <td className="save-remove">
                              <h4 className="table-title text-content">Aksi</h4>
                              <a className="save notifi-wishlist" href="#" onClick={(e) => {
                                e.preventDefault()
                                if (!wishlist.has(i.product_id)) wishlist.toggle({ id: i.product_id, ...i, in_stock: i.stock > 0 })
                                cart.remove(i.key)
                                toast('Dipindahkan ke wishlist')
                              }}>Simpan nanti</a>
                              <a className="remove close_button" href="#" onClick={(e) => { e.preventDefault(); cart.remove(i.key) }}>Hapus</a>
                            </td>
                          </tr>
                        )
                      })}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div className="col-xxl-3">
              <div className="summery-box p-sticky">
                <div className="summery-header"><h3>Total Keranjang</h3></div>
                <CartSummary quote={quote} loading={loading}>
                  <div className="button-group cart-button">
                    <ul>
                      <li>
                        <button onClick={() => navigate('/checkout')} className="btn btn-animation proceed-btn fw-bold" disabled={hasErrors || loading}>
                          Lanjut ke Checkout
                        </button>
                        {hasErrors && <p className="text-danger small mt-2 mb-0">Sesuaikan jumlah produk yang stok/kuotanya kurang.</p>}
                        {quote?.notices?.map((n) => <p key={n} className="text-warning small mt-2 mb-0">{n}</p>)}
                      </li>
                      <li>
                        <button onClick={() => navigate('/shop')} className="btn btn-light shopping-button text-dark">
                          <i className="fa-solid fa-arrow-left-long" />Lanjut Belanja
                        </button>
                      </li>
                    </ul>
                  </div>
                </CartSummary>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  )
}
