import { Link } from 'react-router-dom'
import { Home, Mail, Phone } from './icons'
import { useStore } from '../context/StoreContext'
import { asset, rupiah } from '../lib/format'

export default function Footer() {
  const { settings, categories } = useStore()
  const freeMin = Number(settings.free_shipping_min || 0)

  const services = [
    ['product.svg', 'Produk selalu segar'],
    ['delivery.svg', freeMin > 0 ? `Gratis ongkir min. ${rupiah(freeMin)}` : 'Pengiriman cepat'],
    ['discount.svg', 'Promo & diskon setiap hari'],
    ['market.svg', 'Harga terbaik'],
  ]

  return (
    <footer className="ws-footer">
      {/* Pita layanan: warna polos (tanpa gambar latar) */}
      <div className="ws-footer-service">
        <div className="container-fluid-lg">
          <div className="service-section">
            <div className="row g-3">
              <div className="col-12">
                <div className="service-contain">
                  {services.map(([img, text]) => (
                    <div className="service-box" key={img}>
                      <div className="service-image">
                        <span className="ws-service-icon" style={{ '--icon': `url("${asset('svg/' + img)}")` }} aria-hidden="true" />
                      </div>
                      <div className="service-detail"><h5>{text}</h5></div>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className="container-fluid-lg">

        <div className="main-footer section-b-space section-t-space">
          <div className="row g-md-4 g-3">
            <div className="col-xl-3 col-lg-4 col-sm-6">
              <div className="footer-logo">
                <div className="theme-logo">
                  <Link to="/"><img src={asset('images/logo/maxmede-white.png')} className="ws-logo" alt="Max Mede" /></Link>
                </div>
                <div className="footer-logo-contain">
                  <p>{settings.store_tagline}</p>
                  <ul className="address">
                    {settings.store_address && <li><Home /><span>{settings.store_address}</span></li>}
                    {settings.store_email && <li><Mail /><a href={`mailto:${settings.store_email}`}>{settings.store_email}</a></li>}
                  </ul>
                </div>
              </div>
            </div>

            <div className="col-xl-2 col-lg-3 col-md-4 col-sm-6">
              <div className="footer-title"><h4>Kategori</h4></div>
              <div className="footer-contain">
                <ul>
                  {categories.slice(0, 6).map((c) => (
                    <li key={c.id}><Link to={`/shop?category=${c.slug}`} className="text-content">{c.name}</Link></li>
                  ))}
                </ul>
              </div>
            </div>

            <div className="col-xl col-lg-2 col-sm-3">
              <div className="footer-title"><h4>Tautan</h4></div>
              <div className="footer-contain">
                <ul>
                  <li><Link to="/" className="text-content">Beranda</Link></li>
                  <li><Link to="/shop" className="text-content">Belanja</Link></li>
                  <li><Link to="/contact" className="text-content">Kontak</Link></li>
                </ul>
              </div>
            </div>

            <div className="col-xl-2 col-sm-3">
              <div className="footer-title"><h4>Akun</h4></div>
              <div className="footer-contain">
                <ul>
                  <li><Link to="/account" className="text-content">Akun Saya</Link></li>
                  <li><Link to="/account/orders" className="text-content">Pesanan Saya</Link></li>
                  <li><Link to="/wishlist" className="text-content">Wishlist</Link></li>
                  <li><Link to="/cart" className="text-content">Keranjang</Link></li>
                </ul>
              </div>
            </div>

            <div className="col-xl-3 col-lg-4 col-sm-6">
              <div className="footer-title"><h4>Hubungi Kami</h4></div>
              <div className="footer-contact">
                <ul>
                  <li>
                    <div className="footer-number">
                      <Phone />
                      <div className="contact-number">
                        <h6 className="text-content">Telepon :</h6>
                        <h5>{settings.store_phone}</h5>
                      </div>
                    </div>
                  </li>
                  <li>
                    <div className="footer-number">
                      <Mail />
                      <div className="contact-number">
                        <h6 className="text-content">Email :</h6>
                        <h5>{settings.store_email}</h5>
                      </div>
                    </div>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>

        <div className="sub-footer section-small-space">
          <div className="reserve">
            <h6 className="text-content">©{new Date().getFullYear()} {settings.store_name}. Hak cipta dilindungi.</h6>
          </div>
          <div className="payment">
            <img src={asset('images/payment/1.png')} alt="" />
          </div>
          <div className="social-link">
            {settings.store_whatsapp && (
              <>
                <h6 className="text-content">WhatsApp :</h6>
                <ul>
                  <li>
                    <a href={`https://wa.me/${settings.store_whatsapp}`} target="_blank" rel="noreferrer">
                      <i className="fa-brands fa-whatsapp" />
                    </a>
                  </li>
                </ul>
              </>
            )}
          </div>
        </div>
      </div>
    </footer>
  )
}
