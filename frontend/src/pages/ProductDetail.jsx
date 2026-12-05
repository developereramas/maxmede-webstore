import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { Heart, Star, Zap } from '../components/icons'
import { CountdownText } from '../components/FlashSale'
import { ShopeeIcon, TiktokIcon } from '../components/MarketIcons'
import { useFetch } from '../lib/useFetch'
import { api } from '../lib/api'
import { formatDate, rupiah } from '../lib/format'
import { useCart } from '../context/CartContext'
import { useWishlist } from '../context/WishlistContext'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import ProductBox from '../components/ProductBox'
import { Breadcrumb, ErrorBox, FieldError, Loader, Rating, SectionTitle } from '../components/ui'

function ReviewForm({ slug }) {
  const { user } = useAuth()
  const toast = useToast()
  const [form, setForm] = useState({ rating: 5, comment: '' })
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(false)

  if (!user) {
    return <p className="text-content">Silakan <Link to="/login" state={{ from: `/product/${slug}` }} className="theme-color">masuk</Link> untuk menulis ulasan.</p>
  }
  if (done) return <p className="theme-color fw-bold">Terima kasih! Ulasan Anda akan tampil setelah disetujui admin.</p>

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    try {
      const r = await api(`/products/${slug}/reviews`, { method: 'POST', body: form })
      toast(r.message)
      setDone(true)
    } catch (err) {
      setErrors(err.fieldErrors || {})
      toast(err.message, 'error')
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit}>
      <div className="mb-3">
        <label className="form-label">Rating</label>
        <div className="ws-star-input">
          {[1, 2, 3, 4, 5].map((n) => (
            <Star key={n} className={n <= form.rating ? 'fill' : ''} onClick={() => setForm({ ...form, rating: n })} />
          ))}
        </div>
      </div>
      <div className="mb-3">
        <textarea className="form-control" rows="3" placeholder="Bagikan pengalaman Anda..." value={form.comment}
          onChange={(e) => setForm({ ...form, comment: e.target.value })} required maxLength={1000} />
        <FieldError msg={errors.comment} />
      </div>
      <button className="btn btn-animation" disabled={busy}>{busy ? 'Mengirim...' : 'Kirim Ulasan'}</button>
    </form>
  )
}

export default function ProductDetail() {
  const { slug } = useParams()
  const { data, loading, error, reload } = useFetch(`/products/${slug}`)
  const cart = useCart()
  const wishlist = useWishlist()
  const toast = useToast()
  const navigate = useNavigate()
  const [qty, setQty] = useState(1)
  const [image, setImage] = useState(0)
  const [tab, setTab] = useState('description')

  useEffect(() => {
    setQty(1)
    setImage(0)
    setTab('description')
    window.scrollTo(0, 0)
  }, [slug])

  if (loading) return <Loader />
  if (error) return <ErrorBox error={error} onRetry={error.status === 404 ? null : reload} />

  const p = data.data
  const inCart = cart.qtyOf(p.id)
  const maxQty = Math.max(0, p.stock - inCart)
  const totalReviews = Object.values(p.rating_breakdown).reduce((a, b) => a + b, 0)

  const addToCart = (goCheckout = false) => {
    if (qty > maxQty) return toast(`Stok tersisa ${p.stock}, di keranjang sudah ${inCart}.`, 'error')
    cart.add(p, qty)
    toast(`${qty} x ${p.name} ditambahkan ke keranjang`)
    if (goCheckout) navigate('/cart')
  }

  return (
    <>
      <Breadcrumb title={p.name} items={p.category ? [[p.category.name, `/shop?category=${p.category.slug}`]] : []} />

      <section className="product-section">
        <div className="container-fluid-lg">
          <div className="row g-4">
            <div className="col-xl-6">
              <div className="product-left-box">
                <div className="row g-2">
                  <div className="col-12">
                    <div className="product-main-2 no-arrow">
                      <div className="slider-image ws-main-image">
                        <img src={p.images[image]} className="img-fluid" alt={p.name} />
                      </div>
                    </div>
                  </div>
                  {p.images.length > 1 && (
                    <div className="col-12">
                      <div className="ws-thumbs">
                        {p.images.map((src, i) => (
                          <div key={src + i} className={`sidebar-image ${i === image ? 'active' : ''}`} onClick={() => setImage(i)}>
                            <img src={src} className="img-fluid" alt="" />
                          </div>
                        ))}
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </div>

            <div className="col-xl-6">
              <div className="right-box-contain">
                {p.discount_percent > 0 && <h6 className="offer-top">Diskon {p.discount_percent}%</h6>}
                {/* Harga flash sale khusus pembelian lewat halaman Flash Sale (kuota terbatas) */}
                {p.flash_offer && p.flash_offer.quota_left !== 0 && (
                  <Link to="/flash-sale" className="ws-flash-strip">
                    <span className="ws-flash-strip-label"><Zap /> Flash Sale {rupiah(p.flash_offer.price)}</span>
                    <span>Berakhir dalam <b><CountdownText target={p.flash_offer.ends_at} /></b></span>
                    {p.flash_offer.quota_left != null && <span>Sisa kuota <b>{p.flash_offer.quota_left}</b></span>}
                    <span className="ms-auto fw-bold">Beli di Flash Sale <i className="fa-solid fa-right-long" /></span>
                  </Link>
                )}
                <h2 className="name">{p.name}</h2>
                <div className="price-rating">
                  <h3 className="theme-color price">
                    {rupiah(p.final_price)}{' '}
                    {p.final_price < p.price && <del className="text-content">{rupiah(p.price)}</del>}
                  </h3>
                  <div className="product-rating custom-rate">
                    <Rating value={p.rating} />
                    <span className="review">{p.reviews_count} ulasan</span>
                  </div>
                </div>

                {p.short_description && <div className="product-contain"><p>{p.short_description}</p></div>}

                <div className="note-box product-package">
                  <div className="cart_qty qty-box product-qty">
                    <div className="input-group">
                      <button type="button" className="qty-right-plus" onClick={() => setQty((q) => Math.min(q + 1, Math.max(1, maxQty)))}>
                        <i className="fa fa-plus" />
                      </button>
                      <input className="form-control input-number qty-input" type="text" value={qty} readOnly />
                      <button type="button" className="qty-left-minus" onClick={() => setQty((q) => Math.max(1, q - 1))}>
                        <i className="fa fa-minus" />
                      </button>
                    </div>
                  </div>
                  <button className="btn btn-md bg-dark cart-button text-white w-100" disabled={!p.in_stock || maxQty === 0} onClick={() => addToCart()}>
                    {!p.in_stock ? 'Stok Habis' : maxQty === 0 ? 'Semua stok sudah di keranjang' : 'Tambah ke Keranjang'}
                  </button>
                </div>

                {p.in_stock && (
                  <button className="btn btn-animation w-100 mt-3 justify-content-center" disabled={maxQty === 0} onClick={() => addToCart(true)}>
                    Beli Sekarang
                  </button>
                )}

                {p.in_stock && p.stock <= 10 && (
                  <div className="progress-sec">
                    <div className="left-progressbar">
                      <h6>Segera! Stok tinggal {p.stock}</h6>
                      <div role="progressbar" className="progress warning-progress">
                        <div className="progress-bar progress-bar-striped progress-bar-animated" style={{ width: `${p.stock * 10}%` }} />
                      </div>
                    </div>
                  </div>
                )}

                <div className="buy-box">
                  <a href="#" onClick={(e) => { e.preventDefault(); toast(wishlist.toggle(p) ? 'Ditambahkan ke wishlist' : 'Dihapus dari wishlist') }}>
                    <Heart className={wishlist.has(p.id) ? 'fill' : ''} />
                    <span>{wishlist.has(p.id) ? 'Di Wishlist' : 'Tambah ke Wishlist'}</span>
                  </a>
                </div>

                {(p.shopee_url || p.tiktok_url) && (
                  <div className="ws-market-links">
                    <span>Beli juga di:</span>
                    {p.shopee_url && (
                      <a href={p.shopee_url} target="_blank" rel="noopener noreferrer" className="ws-market-btn shopee"><ShopeeIcon /> Shopee</a>
                    )}
                    {p.tiktok_url && (
                      <a href={p.tiktok_url} target="_blank" rel="noopener noreferrer" className="ws-market-btn tiktok"><TiktokIcon /> TikTok Shop</a>
                    )}
                  </div>
                )}

                <div className="pickup-box">
                  <div className="product-title"><h4>Informasi Produk</h4></div>
                  <div className="product-info">
                    <ul className="product-info-list product-info-list-2">
                      <li>SKU : <span>{p.sku}</span></li>
                      {p.category && <li>Kategori : <Link to={`/shop?category=${p.category.slug}`}>{p.category.name}</Link></li>}
                      {p.brand && <li>Brand : <Link to={`/brands/${p.brand.slug}`}>{p.brand.name}</Link></li>}
                      <li>Stok : <span>{p.in_stock ? `${p.stock} ${p.unit}` : 'Habis'}</span></li>
                      {p.tags.length > 0 && (
                        <li>Tags : {p.tags.map((t, i) => <span key={t}><Link to={`/shop?q=${encodeURIComponent(t)}`}>{t}</Link>{i < p.tags.length - 1 ? ', ' : ''}</span>)}</li>
                      )}
                    </ul>
                  </div>
                </div>
              </div>
            </div>

            <div className="col-12">
              <div className="product-section-box">
                <ul className="nav nav-tabs custom-nav">
                  {[['description', 'Deskripsi'], ['info', 'Info Tambahan'], ['review', `Ulasan (${totalReviews})`]].map(([key, label]) => (
                    <li className="nav-item" key={key}>
                      <button className={`nav-link ${tab === key ? 'active' : ''}`} type="button" onClick={() => setTab(key)}>{label}</button>
                    </li>
                  ))}
                </ul>
                <div className="tab-content custom-tab">
                  {tab === 'description' && (
                    <div className="product-description">
                      <div className="nav-desh"><p style={{ whiteSpace: 'pre-line' }}>{p.description || p.short_description || 'Belum ada deskripsi.'}</p></div>
                    </div>
                  )}
                  {tab === 'info' && (
                    <div className="table-responsive">
                      <table className="table info-table">
                        <tbody>
                          <tr><td>SKU</td><td>{p.sku}</td></tr>
                          <tr><td>Satuan</td><td>{p.unit}</td></tr>
                          <tr><td>Berat</td><td>{p.weight} gram</td></tr>
                          <tr><td>Brand</td><td>{p.brand?.name || '-'}</td></tr>
                          <tr><td>Pajak</td><td>{p.tax ? `${p.tax.name} ${p.tax.rate}%` : '-'}</td></tr>
                        </tbody>
                      </table>
                    </div>
                  )}
                  {tab === 'review' && (
                    <div className="review-box">
                      <div className="row g-4">
                        <div className="col-xl-5">
                          <div className="product-rating-box">
                            <div className="product-main-rating">
                              <h2>{p.rating.toFixed(1)} <Star /></h2>
                              <h5>{totalReviews} ulasan</h5>
                            </div>
                            <ul className="product-rating-list">
                              {[5, 4, 3, 2, 1].map((n) => (
                                <li key={n}>
                                  <div className="rating-product">
                                    <h5>{n}<Star /></h5>
                                    <div className="progress">
                                      <div className="progress-bar" style={{ width: `${totalReviews ? (p.rating_breakdown[n] / totalReviews) * 100 : 0}%` }} />
                                    </div>
                                    <h5 className="total">{p.rating_breakdown[n]}</h5>
                                  </div>
                                </li>
                              ))}
                            </ul>
                            <div className="review-title-2 mt-4">
                              <h4 className="fw-bold">Ulas produk ini</h4>
                              <ReviewForm slug={p.slug} />
                            </div>
                          </div>
                        </div>
                        <div className="col-xl-7">
                          <div className="review-people">
                            {p.reviews.length === 0 ? (
                              <p className="text-content">Belum ada ulasan untuk produk ini.</p>
                            ) : (
                              <ul className="review-list">
                                {p.reviews.map((r, i) => (
                                  <li key={i}>
                                    <div className="people-box">
                                      <div>
                                        <div className="people-image people-text ws-avatar">{r.user.charAt(0).toUpperCase()}</div>
                                      </div>
                                      <div className="people-comment">
                                        <div className="people-name">
                                          <span className="name">{r.user}</span>
                                          <div className="date-time">
                                            <h6 className="text-content">{formatDate(r.date)}</h6>
                                            <div className="product-rating"><Rating value={r.rating} /></div>
                                          </div>
                                        </div>
                                        <div className="reply"><p>{r.comment}</p></div>
                                      </div>
                                    </div>
                                  </li>
                                ))}
                              </ul>
                            )}
                          </div>
                        </div>
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {p.related.length > 0 && (
        <section className="product-list-section section-b-space">
          <div className="container-fluid-lg">
            <SectionTitle title="Produk Terkait" />
            <div className="row g-sm-4 g-3 row-cols-xxl-6 row-cols-xl-4 row-cols-lg-3 row-cols-2">
              {p.related.map((r) => <div key={r.id}><ProductBox product={r} /></div>)}
            </div>
          </div>
        </section>
      )}
    </>
  )
}
