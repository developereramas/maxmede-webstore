import { useEffect, useState } from 'react'
import { Link, NavLink, useLocation, useNavigate } from 'react-router-dom'
import { AlignLeft, Heart, PhoneCall, Search, ShoppingCart, User, X, Zap } from './icons'
import { useStore } from '../context/StoreContext'
import { useCart } from '../context/CartContext'
import { useAuth } from '../context/AuthContext'
import { useWishlist } from '../context/WishlistContext'
import { asset, rupiah } from '../lib/format'
import { useFetch } from '../lib/useFetch'
import TopPromo from './TopPromo'

export default function Header() {
  const { settings, categories, brands } = useStore()
  // Titik "live" di tombol petir bila ada flash sale yang sedang berlangsung
  const flashLive = !!useFetch('/flash-sale').data?.data?.is_live
  const cart = useCart()
  const wishlist = useWishlist()
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [q, setQ] = useState('')
  const [catOpen, setCatOpen] = useState(false)
  const [searchOpen, setSearchOpen] = useState(false)
  const [sticky, setSticky] = useState(false)

  // Tutup menu-menu saat pindah halaman
  useEffect(() => {
    setCatOpen(false)
    setSearchOpen(false)
    const el = document.getElementById('primaryMenu')
    if (el && window.bootstrap) window.bootstrap.Offcanvas.getInstance(el)?.hide()
  }, [location.pathname, location.search])

  useEffect(() => {
    const onScroll = () => setSticky(window.scrollY > 150)
    window.addEventListener('scroll', onScroll)
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  useEffect(() => {
    const onToggle = () => setCatOpen((o) => !o)
    window.addEventListener('ws:toggle-categories', onToggle)
    return () => window.removeEventListener('ws:toggle-categories', onToggle)
  }, [])

  const submitSearch = (e) => {
    e.preventDefault()
    navigate(`/shop?q=${encodeURIComponent(q.trim())}`)
  }

  const isShop = location.pathname === '/shop'
  const isPromo = isShop && new URLSearchParams(location.search).get('on_sale') === '1'

  return (
    <>
      <header className="pb-md-4 pb-0">
        <div className="header-top">
          <div className="container-fluid-lg">
            <div className="row">
              {/* Pesan promosi (dikelola di admin: Pesan Promosi) */}
              <div className="col-lg-9 d-lg-block d-none">
                <div className="header-offer ws-top-offer">
                  <div className="timer-notification">
                    <TopPromo settings={settings} />
                  </div>
                </div>
              </div>
              <div className="col-lg-3">
                <ul className="about-list right-nav-about">
                  <li className="right-nav-list">
                    <span className="text-white">
                      <i className="fa-solid fa-phone me-1" /> {settings.store_phone}
                    </span>
                  </li>
                  <li className="right-nav-list ws-top-auth">
                    <NavLink to="/contact">Kontak</NavLink>
                  </li>
                  {/* Register | Login (atau Akun Saya | Keluar bila sudah masuk) */}
                  <li className="right-nav-list ws-top-auth">
                    {user ? (
                      <>
                        <Link to="/account">Akun Saya</Link>
                        <span className="ws-top-auth-sep" aria-hidden="true">|</span>
                        <a href="#" onClick={(e) => { e.preventDefault(); logout().then(() => navigate('/')) }}>Keluar</a>
                      </>
                    ) : (
                      <>
                        <Link to="/register">Register</Link>
                        <span className="ws-top-auth-sep" aria-hidden="true">|</span>
                        <Link to="/login">Login</Link>
                      </>
                    )}
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>

        <div className={`top-nav top-header sticky-header ${sticky ? 'fixed' : ''}`}>
          <div className="container-fluid-lg">
            <div className="row">
              <div className="col-12">
                <div className="navbar-top">
                  <button className="navbar-toggler d-xl-none d-inline navbar-menu-button" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#primaryMenu">
                    <span className="navbar-toggler-icon"><i className="fa-solid fa-bars" /></span>
                  </button>
                  <Link to="/" className="web-logo nav-logo">
                    <img src={asset('images/logo/maxmede.png')} className="img-fluid ws-logo" alt={settings.store_name} />
                  </Link>

                  <div className="middle-box">
                    <div className="search-box">
                      <form className="input-group" onSubmit={submitSearch}>
                        <input type="search" className="form-control" placeholder="Cari produk..." value={q}
                          onChange={(e) => setQ(e.target.value)} />
                        <button className="btn" type="submit"><Search /></button>
                      </form>
                    </div>
                  </div>

                  <div className="rightside-box">
                    <div className={`search-full ${searchOpen ? 'open show' : ''}`}>
                      <form className="input-group" onSubmit={submitSearch}>
                        <span className="input-group-text"><Search className="font-light" /></span>
                        <input type="text" className="form-control search-type" placeholder="Cari produk..." value={q}
                          onChange={(e) => setQ(e.target.value)} />
                        <span className="input-group-text close-search" onClick={() => setSearchOpen(false)}>
                          <X className="font-light" />
                        </span>
                      </form>
                    </div>
                    <ul className="right-side-menu">
                      <li className="right-side">
                        <div className="delivery-login-box">
                          <div className="delivery-icon">
                            <div className="search-box" onClick={() => setSearchOpen(true)}><Search /></div>
                          </div>
                        </div>
                      </li>
                      <li className="right-side">
                        <Link to="/contact" className="delivery-login-box">
                          <div className="delivery-icon"><PhoneCall /></div>
                          <div className="delivery-detail">
                            <h6>Hubungi Kami</h6>
                            <h5>{settings.store_phone}</h5>
                          </div>
                        </Link>
                      </li>
                      <li className="right-side">
                        <Link to="/wishlist" className="btn p-0 position-relative header-wishlist">
                          <Heart />
                          {wishlist.items.length > 0 && (
                            <span className="position-absolute top-0 start-100 translate-middle badge">{wishlist.items.length}</span>
                          )}
                        </Link>
                      </li>
                      <li className="right-side">
                        <div className="onhover-dropdown header-badge">
                          <Link to="/cart" className="btn p-0 position-relative header-wishlist">
                            <ShoppingCart />
                            {cart.count > 0 && (
                              <span className="position-absolute top-0 start-100 translate-middle badge">{cart.count}</span>
                            )}
                          </Link>
                          <div className="onhover-div">
                            {cart.items.length === 0 ? (
                              <p className="text-content text-center mb-0 py-3">Keranjang masih kosong.</p>
                            ) : (
                              <>
                                <ul className="cart-list">
                                  {cart.items.slice(0, 4).map((i) => (
                                    <li className="product-box-contain" key={i.key}>
                                      <div className="drop-cart">
                                        <Link to={`/product/${i.slug}`} className="drop-image">
                                          <img src={i.thumbnail} alt="" />
                                        </Link>
                                        <div className="drop-contain">
                                          <Link to={`/product/${i.slug}`}><h5>{i.name}</h5></Link>
                                          <h6><span>{i.quantity} x</span> {rupiah(i.final_price)}</h6>
                                          <button className="close-button close_button" onClick={() => cart.remove(i.key)}>
                                            <i className="fa-solid fa-xmark" />
                                          </button>
                                        </div>
                                      </div>
                                    </li>
                                  ))}
                                </ul>
                                <div className="price-box">
                                  <h5>Total :</h5>
                                  <h4 className="theme-color fw-bold">{rupiah(cart.total)}</h4>
                                </div>
                                <div className="button-group">
                                  <Link to="/cart" className="btn btn-sm cart-button">Lihat Keranjang</Link>
                                  <Link to="/checkout" className="btn btn-sm cart-button theme-bg-color text-white">Checkout</Link>
                                </div>
                              </>
                            )}
                          </div>
                        </div>
                      </li>
                      <li className="right-side onhover-dropdown">
                        <div className="delivery-login-box">
                          <div className="delivery-icon"><User /></div>
                          <div className="delivery-detail">
                            <h6>Halo,</h6>
                            <h5>{user ? user.name.split(' ')[0] : 'Akun Saya'}</h5>
                          </div>
                        </div>
                        <div className="onhover-div onhover-div-login">
                          <ul className="user-box-name">
                            {user ? (
                              <>
                                <li className="product-box-contain"><Link to="/account">Dashboard</Link></li>
                                <li className="product-box-contain"><Link to="/account/orders">Pesanan Saya</Link></li>
                                <li className="product-box-contain">
                                  <a href="#" onClick={(e) => { e.preventDefault(); logout().then(() => navigate('/')) }}>Keluar</a>
                                </li>
                              </>
                            ) : (
                              <>
                                <li className="product-box-contain"><Link to="/login">Masuk</Link></li>
                                <li className="product-box-contain"><Link to="/register">Daftar</Link></li>
                              </>
                            )}
                          </ul>
                        </div>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div className="container-fluid-lg">
          <div className="row">
            <div className="col-12">
              <div className="header-nav">
                <div className="header-nav-left">
                  <button className="dropdown-category" onClick={() => setCatOpen((o) => !o)}>
                    <AlignLeft />
                    <span>Semua Kategori</span>
                  </button>
                  <div className={`category-dropdown ${catOpen ? 'show' : ''}`}>
                    <div className="category-title">
                      <h5>Kategori</h5>
                      <button type="button" className="btn p-0 close-button text-content" onClick={() => setCatOpen(false)}>
                        <i className="fa-solid fa-xmark" />
                      </button>
                    </div>
                    <ul className="category-list">
                      {categories.map((c) => (
                        <li className="onhover-category-list" key={c.id}>
                          <Link to={`/shop?category=${c.slug}`} className="category-name">
                            {c.image && <img src={c.image} alt="" />}
                            <h6>{c.name}</h6>
                            {c.children.length > 0 && <i className="fa-solid fa-angle-right" />}
                          </Link>
                          {c.children.length > 0 && (
                            <div className="onhover-category-box w-100">
                              <div className="list-1">
                                <div className="category-title-box"><h5>{c.name}</h5></div>
                                <ul>
                                  {c.children.map((ch) => (
                                    <li key={ch.id}><Link to={`/shop?category=${ch.slug}`}>{ch.name}</Link></li>
                                  ))}
                                </ul>
                              </div>
                            </div>
                          )}
                        </li>
                      ))}
                    </ul>
                  </div>
                </div>

                <div className="header-nav-middle">
                  <div className="main-nav navbar navbar-expand-xl navbar-light navbar-sticky">
                    <div className="offcanvas offcanvas-collapse order-xl-2" id="primaryMenu">
                      <div className="offcanvas-header navbar-shadow">
                        <h5>Menu</h5>
                        <button className="btn-close lead" type="button" data-bs-dismiss="offcanvas" />
                      </div>
                      <div className="offcanvas-body">
                        <ul className="navbar-nav">
                          <li className="nav-item"><NavLink className="nav-link nav-link-2 ps-xl-2 ps-0" to="/" end>Beranda</NavLink></li>
                          {/* Promo juga di /shop (?on_sale=1): Shop hanya aktif bila bukan halaman promo */}
                          <li className="nav-item"><NavLink className={() => `nav-link nav-link-2 ${isShop && !isPromo ? 'active' : ''}`} to="/shop">Shop</NavLink></li>
                          <li className="nav-item dropdown">
                            <a className="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" onClick={(e) => e.preventDefault()}>Kategori</a>
                            <ul className="dropdown-menu">
                              {categories.map((c) => (
                                <li key={c.id}><Link className="dropdown-item" to={`/shop?category=${c.slug}`}>{c.name}</Link></li>
                              ))}
                            </ul>
                          </li>
                          {brands.length > 0 && (
                            <li className="nav-item dropdown">
                              <a className={`nav-link dropdown-toggle ${location.pathname.startsWith('/brands') ? 'active' : ''}`} href="#" data-bs-toggle="dropdown" onClick={(e) => e.preventDefault()}>Brands</a>
                              <ul className="dropdown-menu ws-brand-menu">
                                {brands.map((b) => (
                                  <li key={b.id}>
                                    <Link className="dropdown-item" to={`/brands/${b.slug}`}>
                                      <span className="ws-brand-menu-logo">{b.logo && <img src={b.logo} alt="" />}</span>
                                      <span className="ws-brand-menu-name">{b.name}</span>
                                      <span className="ws-brand-menu-count">{b.products_count}</span>
                                    </Link>
                                  </li>
                                ))}
                                <li><hr className="dropdown-divider" /></li>
                                <li><Link className="dropdown-item ws-brand-menu-all" to="/brands">Lihat semua brand <i className="fa-solid fa-arrow-right-long" /></Link></li>
                              </ul>
                            </li>
                          )}
                          <li className="nav-item"><NavLink className={() => `nav-link nav-link-2 ${isPromo ? 'active' : ''}`} to="/shop?on_sale=1">Promo</NavLink></li>
                          <li className="nav-item"><NavLink className="nav-link nav-link-2" to="/account/orders">Lacak Pesanan</NavLink></li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>

                <div className="header-nav-right">
                  <Link to="/flash-sale" className={`btn deal-button ws-flash-btn ${flashLive ? 'is-live' : ''}`} aria-label="Flash Sale">
                    <Zap />
                    <span>Flash Sale</span>
                    {flashLive && <i className="ws-flash-live" aria-hidden="true" />}
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </header>

      <div className={`bg-overlay ${catOpen ? 'show' : ''}`} onClick={() => setCatOpen(false)} />
    </>
  )
}
