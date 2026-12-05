import { useEffect, useMemo, useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { api } from '../lib/api'
import { rupiah } from '../lib/format'
import { useAuth } from '../context/AuthContext'
import { useCart } from '../context/CartContext'
import { useStore } from '../context/StoreContext'
import { useToast } from '../context/ToastContext'
import { useQuote } from '../lib/useQuote'
import { Breadcrumb, FieldError } from '../components/ui'
import DestinationPicker, { destinationFields } from '../components/DestinationPicker'
import ShippingOptions from '../components/ShippingOptions'
import { CartSummary } from './Cart'

const emptyForm = { customer_name: '', customer_phone: '', shipping_address: '', shipping_city: '', shipping_postal_code: '' }
const destOf = (a) => (a?.destination_id ? { id: a.destination_id, label: a.destination_label } : null)

export default function Checkout() {
  const { user } = useAuth()
  const { settings } = useStore()
  const cart = useCart()
  const toast = useToast()
  const navigate = useNavigate()
  const courierMode = settings.shipping_mode === 'courier'

  const [destination, setDestination] = useState(null) // { id, label } kecamatan tujuan
  const [choice, setChoice] = useState(null) // { courier, service } layanan kurir
  const shipping = useMemo(
    () => (courierMode && destination?.id && choice ? { destination_id: destination.id, courier: choice.courier, service: choice.service } : null),
    [courierMode, destination?.id, choice],
  )
  const { quote, loading } = useQuote(shipping)

  const [addresses, setAddresses] = useState([])
  const [addressId, setAddressId] = useState('new')
  const [form, setForm] = useState({ ...emptyForm, customer_name: user.name, customer_phone: user.phone || '' })
  const [saveAddress, setSaveAddress] = useState(true)
  const [payment, setPayment] = useState('Transfer Bank')
  const [notes, setNotes] = useState('')
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)

  const pickAddress = (a) => {
    setAddressId(a.id)
    setForm({
      customer_name: a.recipient_name,
      customer_phone: a.phone,
      shipping_address: a.address + (a.province ? `, ${a.province}` : ''),
      shipping_city: a.city,
      shipping_postal_code: a.postal_code || '',
    })
    setDestination(destOf(a))
  }

  // Alamat baru: pilih kecamatan sekaligus mengisi kota & kode pos
  const pickDestination = (d) => {
    setDestination(d ? { id: d.id, label: d.label } : null)
    if (d && addressId === 'new') {
      const f = destinationFields(d)
      setForm((cur) => ({ ...cur, shipping_city: f.city || cur.shipping_city, shipping_postal_code: f.postal_code || cur.shipping_postal_code }))
    }
  }
  const selectedAddress = addresses.find((a) => a.id === addressId)

  useEffect(() => {
    api('/account/addresses').then((r) => {
      setAddresses(r.data)
      const def = r.data.find((a) => a.is_default) || r.data[0]
      if (def) pickAddress(def)
    }).catch(() => {})
  }, [])


  if (cart.items.length === 0 && !busy) return <Navigate to="/cart" replace />

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  const placeOrder = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    try {
      if (addressId === 'new' && saveAddress) {
        await api('/account/addresses', {
          method: 'POST',
          body: {
            label: 'Alamat',
            recipient_name: form.customer_name,
            phone: form.customer_phone,
            address: form.shipping_address,
            city: form.shipping_city,
            postal_code: form.shipping_postal_code,
            destination_id: destination?.id ?? null,
            destination_label: destination?.label ?? null,
          },
        }).catch(() => {}) // gagal simpan alamat tidak menghalangi checkout
      } else if (selectedAddress && destination && !selectedAddress.destination_id) {
        // Lengkapi alamat lama dengan kecamatan tujuan agar checkout berikutnya langsung terhitung
        await api(`/account/addresses/${selectedAddress.id}`, {
          method: 'PUT',
          body: { ...selectedAddress, destination_id: destination.id, destination_label: destination.label },
        }).catch(() => {})
      }
      const r = await api('/orders', {
        method: 'POST',
        body: {
          items: cart.payload, coupon_code: cart.couponCode || null, payment_method: payment, notes, ...form,
          shipping: shipping ? { ...shipping, destination_label: destination.label } : null,
        },
      })
      cart.clear()
      navigate(`/order-success/${r.data.order_number}`, { replace: true })
    } catch (err) {
      setErrors(err.fieldErrors || {})
      toast(err.errors?.items?.[0] || err.errors?.shipping?.[0] || err.message, 'error')
      setBusy(false)
    }
  }

  return (
    <>
      <Breadcrumb title="Checkout" items={[['Keranjang', '/cart']]} />
      <section className="checkout-section-2 section-b-space">
        <div className="container-fluid-lg">
          <form className="row g-sm-4 g-3" onSubmit={placeOrder}>
            <div className="col-lg-8">
              <div className="left-sidebar-checkout">
                <div className="checkout-detail-box">
                  <ul>
                    <li>
                      <div className="checkout-icon"><i className="fa-solid fa-location-dot theme-color fs-4" /></div>
                      <div className="checkout-box">
                        <div className="checkout-title"><h4>Alamat Pengiriman</h4></div>
                        <div className="checkout-detail">
                          <div className="row g-4">
                            {addresses.map((a) => (
                              <div className="col-xxl-6 col-lg-12 col-md-6" key={a.id}>
                                <label className="delivery-address-box w-100" style={{ cursor: 'pointer' }}>
                                  <div>
                                    <div className="form-check">
                                      <input className="form-check-input" type="radio" name="address" checked={addressId === a.id} onChange={() => pickAddress(a)} />
                                    </div>
                                    <div className="label"><label>{a.label}</label></div>
                                    <ul className="delivery-address-detail">
                                      <li><h4 className="fw-500">{a.recipient_name}</h4></li>
                                      <li><p className="text-content"><span className="text-title">Alamat : </span>{a.address}, {a.city} {a.postal_code}</p></li>
                                      <li><h6 className="text-content mb-0"><span className="text-title">Telepon :</span> {a.phone}</h6></li>
                                    </ul>
                                  </div>
                                </label>
                              </div>
                            ))}
                            <div className="col-12">
                              <div className="form-check">
                                <input className="form-check-input" type="radio" name="address" id="addr-new" checked={addressId === 'new'}
                                  onChange={() => { setAddressId('new'); setDestination(null); setForm({ ...emptyForm, customer_name: user.name, customer_phone: user.phone || '' }) }} />
                                <label className="form-check-label" htmlFor="addr-new">Kirim ke alamat baru</label>
                              </div>
                            </div>

                            <div className="col-md-6">
                              <label className="form-label">Nama penerima *</label>
                              <input className="form-control" value={form.customer_name} onChange={set('customer_name')} required disabled={addressId !== 'new'} />
                              <FieldError msg={errors.customer_name} />
                            </div>
                            <div className="col-md-6">
                              <label className="form-label">No. HP *</label>
                              <input className="form-control" value={form.customer_phone} onChange={set('customer_phone')} required disabled={addressId !== 'new'} />
                              <FieldError msg={errors.customer_phone} />
                            </div>
                            <div className="col-12">
                              <label className="form-label">Alamat lengkap *</label>
                              <textarea className="form-control" rows="2" value={form.shipping_address} onChange={set('shipping_address')} required disabled={addressId !== 'new'} />
                              <FieldError msg={errors.shipping_address} />
                            </div>
                            {courierMode && addressId === 'new' && (
                              <div className="col-12">
                                <DestinationPicker value={destination} onChange={pickDestination} required />
                              </div>
                            )}
                            <div className="col-md-6">
                              <label className="form-label">Kota *</label>
                              <input className="form-control" value={form.shipping_city} onChange={set('shipping_city')} required disabled={addressId !== 'new'} />
                              <FieldError msg={errors.shipping_city} />
                            </div>
                            <div className="col-md-6">
                              <label className="form-label">Kode pos</label>
                              <input className="form-control" value={form.shipping_postal_code} onChange={set('shipping_postal_code')} disabled={addressId !== 'new'} />
                            </div>
                            {addressId === 'new' && (
                              <div className="col-12">
                                <div className="form-check">
                                  <input className="form-check-input" type="checkbox" id="save-addr" checked={saveAddress} onChange={(e) => setSaveAddress(e.target.checked)} />
                                  <label className="form-check-label" htmlFor="save-addr">Simpan alamat ini ke akun saya</label>
                                </div>
                              </div>
                            )}
                          </div>
                        </div>
                      </div>
                    </li>

                    {courierMode && (
                      <li>
                        <div className="checkout-icon"><i className="fa-solid fa-truck-fast theme-color fs-4" /></div>
                        <div className="checkout-box">
                          <div className="checkout-title"><h4>Pengiriman</h4></div>
                          <div className="checkout-detail">
                            {addressId !== 'new' && !selectedAddress?.destination_id && (
                              <div className="mb-3">
                                <p className="small text-content mb-2">Alamat ini belum memiliki kecamatan tujuan. Pilih dulu untuk menghitung ongkos kirim.</p>
                                <DestinationPicker value={destination} onChange={pickDestination} required />
                              </div>
                            )}
                            <ShippingOptions destination={destination} items={cart.payload} value={choice} onChange={setChoice}
                              freeShipping={quote?.shipping_info?.free} />
                            <FieldError msg={errors.shipping} />
                          </div>
                        </div>
                      </li>
                    )}

                    <li>
                      <div className="checkout-icon"><i className="fa-solid fa-wallet theme-color fs-4" /></div>
                      <div className="checkout-box">
                        <div className="checkout-title"><h4>Metode Pembayaran</h4></div>
                        <div className="checkout-detail">
                          <div className="row g-4">
                            {[['Transfer Bank', 'Transfer ke rekening toko'], ['COD', 'Bayar di tempat (COD)']].map(([val, label]) => (
                              <div className="col-xxl-6" key={val}>
                                <div className="delivery-option">
                                  <div className="delivery-category">
                                    <div className="shipment-detail">
                                      <div className="form-check custom-form-check hide-check-box">
                                        <input className="form-check-input" type="radio" name="payment" id={`pay-${val}`} checked={payment === val} onChange={() => setPayment(val)} />
                                        <label className="form-check-label" htmlFor={`pay-${val}`}>{label}</label>
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </div>
                            ))}
                            {payment === 'Transfer Bank' && settings.bank_accounts && (
                              <div className="col-12">
                                <div className="alert alert-light border mb-0" style={{ whiteSpace: 'pre-line' }}>
                                  <strong>Rekening pembayaran:</strong>{'\n'}{settings.bank_accounts}
                                </div>
                              </div>
                            )}
                            <div className="col-12">
                              <label className="form-label">Catatan untuk toko (opsional)</label>
                              <textarea className="form-control" rows="2" maxLength={500} value={notes} onChange={(e) => setNotes(e.target.value)} />
                            </div>
                          </div>
                        </div>
                      </div>
                    </li>
                  </ul>
                </div>
              </div>
            </div>

            <div className="col-lg-4">
              <div className="right-side-summery-box">
                <div className="summery-box-2">
                  <div className="summery-header"><h3>Ringkasan Pesanan</h3></div>
                  <ul className="summery-contain">
                    {(quote?.lines || cart.items.map((i) => ({ ...i, subtotal: i.final_price * i.quantity }))).map((l) => (
                      <li key={`${l.product_id}:${l.flash ? 1 : 0}`}>
                        <img src={l.thumbnail} className="img-fluid checkout-image" alt="" />
                        <h4>{l.name}{l.flash && <span className="ws-cart-flash ms-1">Flash</span>} <span>X {l.quantity}</span></h4>
                        <h4 className="price">{rupiah(l.subtotal)}</h4>
                      </li>
                    ))}
                  </ul>
                  <div className="summery-box">
                    <CartSummary quote={quote} loading={loading} shippingPending="Pilih kurir" />
                  </div>
                </div>
                {quote?.errors.length > 0 && (
                  <div className="alert alert-danger mt-3">
                    {quote.errors.map((e) => <div key={e.message}>{e.message}</div>)}
                    <Link to="/cart">Ubah keranjang</Link>
                  </div>
                )}
                {courierMode && quote?.shipping_info?.error && (
                  <div className="alert alert-warning mt-3 mb-0 small">{quote.shipping_info.error}</div>
                )}
                <button type="submit" className="btn theme-bg-color text-white btn-md w-100 mt-4 fw-bold"
                  disabled={busy || loading || quote?.errors.length > 0 || (courierMode && !quote?.shipping_info?.selected)}>
                  {busy ? 'Memproses...' : 'Buat Pesanan'}
                </button>
                {courierMode && !choice && <p className="small text-content text-center mt-2 mb-0">Pilih kurir pengiriman untuk melanjutkan.</p>}
              </div>
            </div>
          </form>
        </div>
      </section>
    </>
  )
}
