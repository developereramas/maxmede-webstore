import { Link } from 'react-router-dom'
import { Eye, Heart } from './icons'
import { lineKey, useCart } from '../context/CartContext'
import { useWishlist } from '../context/WishlistContext'
import { useToast } from '../context/ToastContext'
import { rupiah } from '../lib/format'
import { Rating } from './ui'
import { Zap } from './icons'
import { ShopeeIcon, TiktokIcon } from './MarketIcons'

/** Tombol marketplace di kartu produk: membuka link produk (tab baru); redup bila link belum diisi di admin. */
function MarketLink({ url, label, name, children }) {
  return url ? (
    <li title={`Beli di ${label}`}>
      <a href={url} target="_blank" rel="noopener noreferrer" aria-label={`Beli ${name} di ${label}`}>{children}</a>
    </li>
  ) : (
    <li title={`Belum tersedia di ${label}`}>
      <span className="ws-mk-off" aria-label={`${name} belum tersedia di ${label}`} role="img">{children}</span>
    </li>
  )
}

/** Kartu produk (gaya product-box-3 Fastkart) dengan tombol tambah ke keranjang. */
export default function ProductBox({ product: p, list = false }) {
  const cart = useCart()
  const wishlist = useWishlist()
  const toast = useToast()
  const flash = p.flash_sale
  // flash_sale hanya dikirim oleh endpoint Flash Sale: kartu di bagian Flash Sale menambah baris flash
  const flashLive = !!flash?.is_live
  const key = lineKey(p.id, flashLive)
  const qty = cart.qtyOf(p.id, flashLive)
  const max = flashLive && flash.quota_left != null ? Math.min(p.stock, flash.quota_left) : p.stock
  const soldOut = !p.in_stock || (flashLive && flash.quota_left === 0)

  const add = () => {
    if (soldOut) return
    cart.add(p, 1, flashLive)
    if (qty === 0) toast(`${p.name} ditambahkan ke keranjang`)
  }

  const toggleWish = (e) => {
    e.preventDefault()
    const added = wishlist.toggle(p)
    toast(added ? 'Ditambahkan ke wishlist' : 'Dihapus dari wishlist')
  }

  return (
    <div className="product-box-3 h-100">
      <div className="product-header">
        <div className="product-image">
          {flashLive ? (
            <span className="ws-badge-flash"><Zap />{p.discount_percent > 0 ? `-${p.discount_percent}%` : 'Flash'}</span>
          ) : p.discount_percent > 0 && <span className="ws-badge-sale">-{p.discount_percent}%</span>}
          <Link to={`/product/${p.slug}`}>
            <img src={p.thumbnail} className="img-fluid" alt={p.name} loading="lazy" />
          </Link>
          <ul className="product-option ws-option-4">
            <li title="Lihat"><Link to={`/product/${p.slug}`} aria-label={`Lihat ${p.name}`}><Eye /></Link></li>
            <MarketLink url={p.shopee_url} label="Shopee" name={p.name}><ShopeeIcon /></MarketLink>
            <MarketLink url={p.tiktok_url} label="TikTok Shop" name={p.name}><TiktokIcon /></MarketLink>
            <li title="Wishlist">
              <a href="#" onClick={toggleWish} className={wishlist.has(p.id) ? 'theme-color' : ''} aria-label={wishlist.has(p.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'}>
                <Heart className={wishlist.has(p.id) ? 'fill' : ''} />
              </a>
            </li>
          </ul>
        </div>
      </div>
      <div className="product-footer">
        <div className="product-detail">
          <span className="span-name">{p.category?.name || ' '}</span>
          <Link to={`/product/${p.slug}`}><h5 className="name">{p.name}</h5></Link>
          {list && p.short_description && <p className="text-content mt-1 mb-2 product-content">{p.short_description}</p>}
          <div className="product-rating mt-2">
            <Rating value={p.rating} />
            <span>({p.rating ? p.rating.toFixed(1) : '0'})</span>
          </div>
          <h6 className="unit">{p.unit}</h6>
          <h5 className="price">
            <span className="theme-color">{rupiah(p.final_price)}</span>{' '}
            {p.final_price < p.price && <del>{rupiah(p.price)}</del>}
          </h5>
          {flashLive && flash.quota ? (
            <div className="ws-flash-progress" title={`Terjual ${flash.sold} dari ${flash.quota}`}>
              <span style={{ width: `${Math.min(100, (flash.sold / flash.quota) * 100)}%` }} />
              <small>{flash.quota_left > 0 ? `Sisa ${flash.quota_left}` : 'Habis'}</small>
            </div>
          ) : flash && !flashLive ? (
            <div className="ws-flash-soon"><Zap /> Flash {rupiah(flash.price)} segera</div>
          ) : null}
          <div className="add-to-cart-box bg-white">
            {soldOut ? (
              <button className="btn btn-add-cart" disabled>{p.in_stock ? 'Kuota Habis' : 'Stok Habis'}</button>
            ) : qty === 0 ? (
              <button className="btn btn-add-cart addcart-button" onClick={add}>
                Tambah
                <span className="add-icon bg-light-gray"><i className="fa-solid fa-plus" /></span>
              </button>
            ) : (
              <div className="cart_qty qty-box open">
                <div className="input-group bg-white">
                  <button type="button" className="qty-left-minus bg-gray" onClick={() => cart.setQty(key, qty - 1)}>
                    <i className="fa fa-minus" />
                  </button>
                  <input className="form-control input-number qty-input" type="text" value={qty} readOnly />
                  <button type="button" className="qty-right-plus bg-gray" onClick={() => qty < max && cart.setQty(key, qty + 1)}>
                    <i className="fa fa-plus" />
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}
