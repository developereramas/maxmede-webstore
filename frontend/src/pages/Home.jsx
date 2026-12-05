import { Link } from 'react-router-dom'
import { useStore } from '../context/StoreContext'
import { useFetch } from '../lib/useFetch'
import { asset } from '../lib/format'
import BannerSlider, { BannerLink } from '../components/BannerSlider'
import RecipeSlider from '../components/RecipeSlider'
import { FlashSaleCarousel, FlashSaleHead } from '../components/FlashSale'
import CategoryCarousel from '../components/CategoryCarousel'
import BrandCarousel from '../components/BrandCarousel'
import ProductBox from '../components/ProductBox'
import { Loader, SectionTitle } from '../components/ui'

function ProductRow({ title, subtitle, params, moreLink }) {
  const { data, loading } = useFetch('/products', { per_page: 12, ...params })
  const products = data?.data || []

  if (!loading && products.length === 0) return null

  return (
    <section className="section-b-space">
      <div className="container-fluid-lg">
        <div className="title title-flex">
          <div>
            <h2>{title}</h2>
            <span className="title-leaf">
              <svg className="icon-width"><use xlinkHref={asset('svg/leaf.svg') + '#leaf'} /></svg>
            </span>
            <p>{subtitle}</p>
          </div>
          {moreLink && <Link to={moreLink} className="theme-color fw-bold">Lihat semua <i className="fa-solid fa-right-long" /></Link>}
        </div>
        {loading ? (
          <Loader />
        ) : (
          <div className="row g-sm-4 g-3 row-cols-xxl-6 row-cols-xl-4 row-cols-lg-3 row-cols-md-3 row-cols-2 product-list-section">
            {products.map((p) => (
              <div key={p.id}><ProductBox product={p} /></div>
            ))}
          </div>
        )}
      </div>
    </section>
  )
}

const bannerClass = (b, extra) => `home-contain ws-banner ${extra} ${b.text_theme === 'light' ? 'ws-banner-light' : ''}`

function MainSlide({ b }) {
  // Main Slider hanya menampilkan gambar + tombol di pojok kiri bawah (teks promosi ada di gambar).
  // Judul tetap ada untuk pembaca layar, tetapi tidak terlihat.
  return (
    <div className={bannerClass(b, 'ws-banner-main')} style={{ '--bg': `url("${b.image}")` }}>
      <h2 className="visually-hidden">{b.title}</h2>
      {b.button_text ? (
        <BannerLink to={b.link_url || '/shop'} className="btn btn-animation home-button ws-banner-btn">
          {b.button_text} <i className="fa-solid fa-right-long icon" />
        </BannerLink>
      ) : (
        <BannerLink to={b.link_url} className="ws-banner-cover" aria-label={b.title} />
      )}
    </div>
  )
}

function PromoSlide({ b }) {
  return (
    <div className={bannerClass(b, 'ws-banner-promo')} style={{ '--bg': `url("${b.image}")` }}>
      <div className="home-detail p-top-left home-p-sm w-75">
        <div>
          <h2 className="mt-0 text-danger">{b.title}</h2>
          {b.subtitle && <h3 className="theme-color">{b.subtitle}</h3>}
          {b.description && <p className="w-75">{b.description}</p>}
          {b.button_text && (
            <BannerLink to={b.link_url || '/shop'} className="shop-button">
              {b.button_text} <i className="fa-solid fa-right-long" />
            </BannerLink>
          )}
        </div>
      </div>
      {!b.button_text && <BannerLink to={b.link_url} className="ws-banner-cover" aria-label={b.title} />}
    </div>
  )
}

/** Main Slider (kiri) + Special Promotion (kanan), dikelola dari menu Banner Slider di backend. */
function HeroBanners() {
  const { data, loading } = useFetch('/banners')
  const { data: recipeData, loading: recipesLoading } = useFetch('/recipes')
  const main = data?.data.main ?? []
  const promo = data?.data.promo ?? []
  // Video resep (menu "Receipt" di admin) menempati posisi Special Promotion; bila kosong, slide promo yang tampil.
  const recipes = recipeData?.data ?? []
  const side = recipes.length ? 'recipes' : promo.length ? 'promo' : null
  const busy = loading || recipesLoading

  if (!busy && main.length === 0 && !side) return null

  return (
    <section className="home-section pt-2">
      <div className="container-fluid-lg">
        {busy ? (
          <div className="ws-slider ws-slider-skeleton" />
        ) : (
          <div className="row g-4">
            {main.length > 0 && (
              <div className={side ? 'col-xl-8' : 'col-12'}>
                <BannerSlider slides={main} interval={5000} label="Main slider" className="ws-main-slider"
                  render={(b) => <MainSlide b={b} />} />
              </div>
            )}
            {side && (
              <div className={main.length ? 'col-xl-4' : 'col-12'}>
                {side === 'recipes' ? (
                  <RecipeSlider recipes={recipes} />
                ) : (
                  <BannerSlider slides={promo} interval={4000} label="Special promotion" className="ws-promo-slider"
                    render={(b) => <PromoSlide b={b} />} />
                )}
              </div>
            )}
          </div>
        )}
      </div>
    </section>
  )
}

/** Flash sale yang berlangsung / akan datang, tampil di beranda dengan hitung mundur. */
function FlashSaleSection() {
  const { data, reload } = useFetch('/flash-sale')
  const sale = data?.data
  if (!sale || !sale.products.length) return null

  return (
    <section className="section-b-space pt-0">
      <div className="container-fluid-lg">
        <div className="ws-flash-banner">
          <FlashSaleHead sale={sale} serverTime={data.server_time} onEnd={reload} more />
        </div>
        <FlashSaleCarousel products={sale.products} />
      </div>
    </section>
  )
}

export default function Home() {
  const { categories, brands } = useStore()

  return (
    <>
      <HeroBanners />

      {brands.length > 0 && (
        <section className="section-b-space pt-4 pb-0">
          <div className="container-fluid-lg">
            <SectionTitle title="Brands" />
            <BrandCarousel brands={brands} />
          </div>
        </section>
      )}

      {categories.length > 0 && (
        <section className="section-b-space pt-4">
          <div className="container-fluid-lg">
            <SectionTitle title="Kategori" />
            <CategoryCarousel categories={categories} />
          </div>
        </section>
      )}

      <FlashSaleSection />

      <ProductRow title="Promo Hari Ini" subtitle="Jangan lewatkan harga spesial minggu ini." params={{ on_sale: 1 }} moreLink="/shop?on_sale=1" />
      <ProductRow title="Produk Unggulan" subtitle="Pilihan terbaik dari toko kami." params={{ featured: 1 }} moreLink="/shop?featured=1" />
      <ProductRow title="Produk Terbaru" subtitle="Baru saja tersedia di toko." params={{ sort: 'latest' }} moreLink="/shop" />
    </>
  )
}
