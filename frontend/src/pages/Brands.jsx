import { Link, useParams, useSearchParams } from 'react-router-dom'
import { useStore } from '../context/StoreContext'
import { useFetch } from '../lib/useFetch'
import ProductBox from '../components/ProductBox'
import { BrandCard } from '../components/BrandCarousel'
import { Breadcrumb, ErrorBox, Loader, Pagination } from '../components/ui'
import { NotFound } from './Misc'

const SORTS = {
  latest: 'Terbaru',
  price_asc: 'Harga: Rendah - Tinggi',
  price_desc: 'Harga: Tinggi - Rendah',
  rating: 'Rating Tertinggi',
  name_asc: 'Nama: A - Z',
}

/** Daftar semua brand. */
export function BrandList() {
  const { brands } = useStore()

  return (
    <>
      <Breadcrumb title="Brand" />
      <section className="section-b-space pt-0">
        <div className="container-fluid-lg">
          {brands.length === 0 ? (
            <Loader />
          ) : (
            <div className="ws-brand-grid">
              {brands.map((b) => <BrandCard key={b.id} brand={b} />)}
            </div>
          )}
        </div>
      </section>
    </>
  )
}

/** Halaman satu brand: profil singkat + semua produknya. */
export default function BrandPage() {
  const { slug } = useParams()
  const { brands } = useStore()
  const [params, setParams] = useSearchParams()
  const sort = params.get('sort') || 'latest'

  const brandReq = useFetch(`/brands/${slug}`)
  const products = useFetch('/products', { brand: slug, per_page: 12, sort: sort === 'latest' ? '' : sort, page: params.get('page') || '' })

  const update = (changes) => {
    const next = new URLSearchParams(params)
    Object.entries(changes).forEach(([k, v]) => (v ? next.set(k, v) : next.delete(k)))
    if (!('page' in changes)) next.delete('page')
    setParams(next)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  if (brandReq.error?.status === 404) return <NotFound />
  const brand = brandReq.data?.data
  const others = brands.filter((b) => b.slug !== slug)

  return (
    <>
      <Breadcrumb title={brand?.name || 'Brand'} items={[['Brand', '/brands']]} />

      <section className="section-b-space pt-0">
        <div className="container-fluid-lg">
          {brandReq.loading ? (
            <div className="ws-brand-hero ws-slider-skeleton" />
          ) : brandReq.error ? (
            <ErrorBox error={brandReq.error} onRetry={brandReq.reload} />
          ) : (
            <div className="ws-brand-hero">
              <div className="ws-brand-hero-logo">
                {brand.logo ? <img src={brand.logo} alt={brand.name} /> : <span>{brand.name}</span>}
              </div>
              <div className="ws-brand-hero-text">
                <span className="ws-brand-hero-label">Brand</span>
                <h1>{brand.name}</h1>
                <p>{brand.products_count} produk tersedia</p>
              </div>
            </div>
          )}

          <div className="ws-brand-toolbar">
            <p className="text-content mb-0">{products.data?.meta && !products.loading ? `${products.data.meta.total} produk` : ' '}</p>
            <label className="ws-brand-sort">
              <span className="text-content">Urutkan</span>
              <select className="form-select form-select-sm" value={sort} onChange={(e) => update({ sort: e.target.value === 'latest' ? '' : e.target.value })}>
                {Object.entries(SORTS).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
              </select>
            </label>
          </div>

          {products.loading ? (
            <Loader />
          ) : products.error ? (
            <ErrorBox error={products.error} onRetry={products.reload} />
          ) : products.data.data.length === 0 ? (
            <div className="ws-brand-empty">
              <span className="ws-brand-empty-icon"><i className="fa-solid fa-box-open" /></span>
              <h4>Belum ada produk</h4>
              <p className="text-content">Produk {brand?.name || 'brand ini'} akan segera hadir. Sementara itu, lihat produk lainnya.</p>
              <Link to="/shop" className="btn btn-md text-white theme-bg-color d-inline-flex">Lihat semua produk</Link>
            </div>
          ) : (
            <div className="row g-sm-4 g-3 product-list-section row-cols-xxl-5 row-cols-xl-4 row-cols-lg-3 row-cols-md-3 row-cols-2">
              {products.data.data.map((p) => (
                <div key={p.id}><ProductBox product={p} /></div>
              ))}
            </div>
          )}

          <Pagination meta={products.data?.meta} onChange={(page) => update({ page })} />

          {others.length > 0 && (
            <div className="ws-brand-others">
              <h4>Brand lainnya</h4>
              <div className="ws-brand-grid">
                {others.map((b) => <BrandCard key={b.id} brand={b} />)}
              </div>
            </div>
          )}
        </div>
      </section>
    </>
  )
}
