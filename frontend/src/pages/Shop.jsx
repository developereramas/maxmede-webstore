import { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { useStore } from '../context/StoreContext'
import { useFetch } from '../lib/useFetch'
import ProductBox from '../components/ProductBox'
import { asset } from '../lib/format'
import { Breadcrumb, Empty, ErrorBox, Loader, Pagination } from '../components/ui'

const SORTS = {
  latest: 'Terbaru',
  price_asc: 'Harga: Rendah - Tinggi',
  price_desc: 'Harga: Tinggi - Rendah',
  rating: 'Rating Tertinggi',
  name_asc: 'Nama: A - Z',
  name_desc: 'Nama: Z - A',
}

export default function Shop() {
  const { categories, brands } = useStore()
  const [params, setParams] = useSearchParams()
  const [showFilter, setShowFilter] = useState(false)
  const [layout, setLayout] = useState('grid')
  const [price, setPrice] = useState({ min: params.get('min_price') || '', max: params.get('max_price') || '' })

  const query = Object.fromEntries(params.entries())
  const { data, loading, error, reload } = useFetch('/products', { per_page: 12, ...query })

  const selected = (key) => (params.get(key) ? params.get(key).split(',') : [])

  const update = (changes) => {
    const next = new URLSearchParams(params)
    Object.entries(changes).forEach(([k, v]) => (v === '' || v == null || v === false ? next.delete(k) : next.set(k, v)))
    if (!('page' in changes)) next.delete('page')
    setParams(next)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  const toggleIn = (key, slug) => {
    const list = selected(key)
    update({ [key]: (list.includes(slug) ? list.filter((s) => s !== slug) : [...list, slug]).join(',') })
  }

  const allCategories = categories.flatMap((c) => [c, ...c.children.map((ch) => ({ ...ch, child: true }))])
  const activeChips = [
    ...selected('category').map((s) => ['category', s, allCategories.find((c) => c.slug === s)?.name || s]),
    ...selected('brand').map((s) => ['brand', s, brands.find((b) => b.slug === s)?.name || s]),
  ]

  const title = params.get('q') ? `Hasil pencarian "${params.get('q')}"` : 'Belanja'

  return (
    <>
      <Breadcrumb title={title} />

      <section className="section-b-space shop-section">
        <div className="container-fluid-lg">
          <div className="row">
            <div className="col-custom-3">
              <div className={`left-box ${showFilter ? 'show' : ''}`}>
                <div className="shop-left-sidebar">
                  <div className="back-button" onClick={() => setShowFilter(false)}>
                    <h3><i className="fa-solid fa-arrow-left" /> Kembali</h3>
                  </div>

                  <div className="filter-category">
                    <div className="filter-title">
                      <h2>Filter</h2>
                      <a href="#" onClick={(e) => { e.preventDefault(); setPrice({ min: '', max: '' }); setParams({}) }}>Hapus Semua</a>
                    </div>
                    <ul>
                      {activeChips.map(([key, slug, name]) => (
                        <li key={key + slug}>
                          <a href="#" onClick={(e) => { e.preventDefault(); toggleIn(key, slug) }}>{name}</a>
                        </li>
                      ))}
                    </ul>
                  </div>

                  <div className="accordion custom-accordion">
                    <div className="accordion-item">
                      <h2 className="accordion-header"><span className="accordion-button"><span>Kategori</span></span></h2>
                      <div className="accordion-collapse collapse show">
                        <div className="accordion-body">
                          <ul className="category-list custom-padding custom-height">
                            {allCategories.map((c) => (
                              <li key={c.id}>
                                <div className={`form-check ps-0 m-0 category-list-box ${c.child ? 'ms-3' : ''}`}>
                                  <input className="checkbox_animated" type="checkbox" id={`cat-${c.id}`}
                                    checked={selected('category').includes(c.slug)} onChange={() => toggleIn('category', c.slug)} />
                                  <label className="form-check-label" htmlFor={`cat-${c.id}`}>
                                    <span className="name">{c.name}</span>
                                    <span className="number">({c.products_count})</span>
                                  </label>
                                </div>
                              </li>
                            ))}
                          </ul>
                        </div>
                      </div>
                    </div>

                    {brands.length > 0 && (
                      <div className="accordion-item">
                        <h2 className="accordion-header"><span className="accordion-button"><span>Brand</span></span></h2>
                        <div className="accordion-collapse collapse show">
                          <div className="accordion-body">
                            <ul className="category-list custom-padding">
                              {brands.map((b) => (
                                <li key={b.id}>
                                  <div className="form-check ps-0 m-0 category-list-box">
                                    <input className="checkbox_animated" type="checkbox" id={`brand-${b.id}`}
                                      checked={selected('brand').includes(b.slug)} onChange={() => toggleIn('brand', b.slug)} />
                                    <label className="form-check-label" htmlFor={`brand-${b.id}`}>
                                      <span className="name">{b.name}</span>
                                      <span className="number">({b.products_count})</span>
                                    </label>
                                  </div>
                                </li>
                              ))}
                            </ul>
                          </div>
                        </div>
                      </div>
                    )}

                    <div className="accordion-item">
                      <h2 className="accordion-header"><span className="accordion-button"><span>Harga (Rp)</span></span></h2>
                      <div className="accordion-collapse collapse show">
                        <div className="accordion-body">
                          <form className="row g-2" onSubmit={(e) => { e.preventDefault(); update({ min_price: price.min, max_price: price.max }) }}>
                            <div className="col-6"><input type="number" min="0" className="form-control" placeholder="Min" value={price.min} onChange={(e) => setPrice({ ...price, min: e.target.value })} /></div>
                            <div className="col-6"><input type="number" min="0" className="form-control" placeholder="Maks" value={price.max} onChange={(e) => setPrice({ ...price, max: e.target.value })} /></div>
                            <div className="col-12"><button className="btn btn-sm theme-bg-color text-white w-100">Terapkan</button></div>
                          </form>
                        </div>
                      </div>
                    </div>

                    <div className="accordion-item">
                      <h2 className="accordion-header"><span className="accordion-button"><span>Lainnya</span></span></h2>
                      <div className="accordion-collapse collapse show">
                        <div className="accordion-body">
                          <ul className="category-list custom-padding">
                            {[['on_sale', 'Sedang promo'], ['featured', 'Produk unggulan'], ['in_stock', 'Stok tersedia']].map(([key, label]) => (
                              <li key={key}>
                                <div className="form-check ps-0 m-0 category-list-box">
                                  <input className="checkbox_animated" type="checkbox" id={`f-${key}`}
                                    checked={params.get(key) === '1'} onChange={(e) => update({ [key]: e.target.checked ? '1' : '' })} />
                                  <label className="form-check-label" htmlFor={`f-${key}`}><span className="name">{label}</span></label>
                                </div>
                              </li>
                            ))}
                          </ul>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div className="col-custom-">
              <div className="show-button">
                <div className="filter-button-group mt-0">
                  <div className="filter-button d-inline-block d-lg-none">
                    <a href="#" onClick={(e) => { e.preventDefault(); setShowFilter(true) }}><i className="fa-solid fa-filter" /> Filter</a>
                  </div>
                </div>
                <div className="top-filter-menu">
                  <div className="category-dropdown">
                    <h5 className="text-content">Urutkan :</h5>
                    <div className="dropdown">
                      <button className="dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <span>{SORTS[params.get('sort') || 'latest']}</span> <i className="fa-solid fa-angle-down" />
                      </button>
                      <ul className="dropdown-menu">
                        {Object.entries(SORTS).map(([k, v]) => (
                          <li key={k}><a className="dropdown-item" href="#" onClick={(e) => { e.preventDefault(); update({ sort: k === 'latest' ? '' : k }) }}>{v}</a></li>
                        ))}
                      </ul>
                    </div>
                  </div>
                  <div className="grid-option d-none d-md-block">
                    <ul>
                      <li className={`grid-btn ${layout === 'grid' ? 'active' : ''}`}>
                        <a href="#" onClick={(e) => { e.preventDefault(); setLayout('grid') }}><img src={asset('svg/grid-4.svg')} className="img-fluid" alt="grid" /></a>
                      </li>
                      <li className={`list-btn ${layout === 'list' ? 'active' : ''}`}>
                        <a href="#" onClick={(e) => { e.preventDefault(); setLayout('list') }}><img src={asset('svg/list.svg')} className="img-fluid" alt="list" /></a>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>

              {data?.meta && !loading && <p className="text-content mb-3">{data.meta.total} produk ditemukan</p>}

              {loading ? (
                <Loader />
              ) : error ? (
                <ErrorBox error={error} onRetry={reload} />
              ) : data.data.length === 0 ? (
                <Empty title="Produk tidak ditemukan">
                  <p className="text-content">Coba ubah kata kunci atau filter.</p>
                </Empty>
              ) : (
                <div className={`row g-sm-4 g-3 product-list-section ${layout === 'list' ? 'list-style row-cols-1' : 'row-cols-xxl-4 row-cols-xl-3 row-cols-lg-2 row-cols-md-3 row-cols-2'}`}>
                  {data.data.map((p) => (
                    <div key={p.id}><ProductBox product={p} list={layout === 'list'} /></div>
                  ))}
                </div>
              )}

              <Pagination meta={data?.meta} onChange={(page) => update({ page })} />
            </div>
          </div>
        </div>
      </section>
      <div className={`bg-overlay ${showFilter ? 'show' : ''}`} onClick={() => setShowFilter(false)} />
    </>
  )
}
