import { Link } from 'react-router-dom'
import { Mail, MapPin, Phone } from '../components/icons'
import { useWishlist } from '../context/WishlistContext'
import { useStore } from '../context/StoreContext'
import ProductBox from '../components/ProductBox'
import { Breadcrumb, Empty } from '../components/ui'
import { asset } from '../lib/format'

export function Wishlist() {
  const { items } = useWishlist()
  return (
    <>
      <Breadcrumb title="Wishlist" />
      <section className="wishlist-section section-b-space">
        <div className="container-fluid-lg">
          {items.length === 0 ? (
            <Empty title="Wishlist masih kosong"><Link to="/shop" className="btn btn-animation mx-auto d-inline-flex mt-2">Cari Produk</Link></Empty>
          ) : (
            <div className="row g-sm-4 g-3 row-cols-xxl-6 row-cols-xl-4 row-cols-lg-3 row-cols-2">
              {items.map((p) => <div key={p.id}><ProductBox product={p} /></div>)}
            </div>
          )}
        </div>
      </section>
    </>
  )
}

export function Contact() {
  const { settings } = useStore()
  const rows = [
    [Phone, 'Telepon', settings.store_phone],
    [Mail, 'Email', settings.store_email],
    [MapPin, 'Alamat', settings.store_address],
  ]
  return (
    <>
      <Breadcrumb title="Kontak" />
      <section className="contact-box-section section-b-space">
        <div className="container-fluid-lg">
          <div className="row g-lg-5 g-3 align-items-center">
            <div className="col-lg-6">
              <img src={asset('images/inner-page/contact-us.png')} className="img-fluid" alt="" />
            </div>
            <div className="col-lg-6">
              <div className="title d-xxl-none d-block"><h2>Hubungi Kami</h2></div>
              <div className="right-sidebar-box">
                <div className="row g-4">
                  {rows.filter(([, , v]) => v).map(([Icon, label, value]) => (
                    <div className="col-12" key={label}>
                      <div className="contact-detail-box">
                        <div className="contact-icon"><Icon /></div>
                        <div className="contact-detail-title"><h4>{label}</h4></div>
                        <div className="contact-detail-contain"><p>{value}</p></div>
                      </div>
                    </div>
                  ))}
                  {settings.store_whatsapp && (
                    <div className="col-12">
                      <a className="btn btn-animation" href={`https://wa.me/${settings.store_whatsapp}`} target="_blank" rel="noreferrer">
                        <i className="fa-brands fa-whatsapp me-2" /> Chat WhatsApp
                      </a>
                    </div>
                  )}
                </div>
              </div>
            </div>
          </div>

          {/* Peta lokasi toko (diatur di admin: Pengaturan Toko > Google Maps, atau otomatis dari alamat) */}
          {settings.store_map_embed && (
            <div className="ws-contact-map">
              <div className="ws-contact-map-head">
                <h3><MapPin /> Lokasi Toko</h3>
                {settings.store_map_link && (
                  <a href={settings.store_map_link} target="_blank" rel="noopener noreferrer" className="ws-contact-map-link">
                    Buka di Google Maps <i className="fa-solid fa-arrow-up-right-from-square" />
                  </a>
                )}
              </div>
              <iframe
                src={settings.store_map_embed}
                title={`Peta lokasi ${settings.store_name || 'toko'}`}
                loading="lazy"
                referrerPolicy="no-referrer-when-downgrade"
                allowFullScreen
              />
            </div>
          )}
        </div>
      </section>
    </>
  )
}

export function NotFound() {
  return (
    <>
      <Breadcrumb title="Halaman tidak ditemukan" />
      <section className="section-404 section-lg-space">
        <div className="container-fluid-lg">
          <div className="row">
            <div className="col-12">
              <div className="image-404"><img src={asset('images/inner-page/404.png')} className="img-fluid" alt="" /></div>
            </div>
            <div className="col-12">
              <div className="contain-404">
                <h3 className="text-content">Halaman yang Anda cari tidak ada atau sudah dipindahkan.</h3>
                <Link to="/" className="btn btn-md text-white theme-bg-color mt-4 mx-auto">Kembali ke Beranda</Link>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  )
}
