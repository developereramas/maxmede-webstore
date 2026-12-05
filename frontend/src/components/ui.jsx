import { Link } from 'react-router-dom'
import { Star } from './icons'
import { asset } from '../lib/format'

export function Breadcrumb({ title, items = [] }) {
  return (
    <section className="breadcrumb-section pt-0">
      <div className="container-fluid-lg">
        <div className="row">
          <div className="col-12">
            <div className="breadcrumb-contain">
              <h2>{title}</h2>
              <nav>
                <ol className="breadcrumb mb-0">
                  <li className="breadcrumb-item">
                    <Link to="/"><i className="fa-solid fa-house" /></Link>
                  </li>
                  {items.map(([label, to]) => (
                    <li key={label} className="breadcrumb-item">{to ? <Link to={to}>{label}</Link> : label}</li>
                  ))}
                  <li className="breadcrumb-item active">{title}</li>
                </ol>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}

export function Rating({ value = 0 }) {
  const full = Math.round(value)
  return (
    <ul className="rating">
      {[1, 2, 3, 4, 5].map((n) => (
        <li key={n}><Star className={n <= full ? 'fill' : ''} /></li>
      ))}
    </ul>
  )
}

export function SectionTitle({ title, subtitle, className = '' }) {
  return (
    <div className={`title ${className}`}>
      <h2>{title}</h2>
      <span className="title-leaf">
        <svg className="icon-width"><use xlinkHref={asset('svg/leaf.svg') + '#leaf'} /></svg>
      </span>
      {subtitle && <p>{subtitle}</p>}
    </div>
  )
}

export function Loader({ text = 'Memuat...' }) {
  return (
    <div className="text-center py-5 text-content">
      <div className="spinner-border theme-color mb-2" role="status" />
      <div>{text}</div>
    </div>
  )
}

export function ErrorBox({ error, onRetry }) {
  return (
    <div className="text-center py-5">
      <h5 className="text-danger mb-3">{error?.message || 'Gagal memuat data.'}</h5>
      {onRetry && <button className="btn btn-animation mx-auto" onClick={onRetry}>Coba lagi</button>}
    </div>
  )
}

export function Empty({ title, children, image = 'images/inner-page/404.png', imageClass = '' }) {
  return (
    <div className="text-center py-5">
      <img src={asset(image)} alt="" style={{ maxWidth: 220 }} className={`img-fluid mb-3 ${imageClass}`} />
      <h4 className="mb-2">{title}</h4>
      {children}
    </div>
  )
}

export function Pagination({ meta, onChange }) {
  if (!meta || meta.last_page <= 1) return null
  const { current_page: cur, last_page: last } = meta
  const start = Math.max(1, Math.min(cur - 2, last - 4))
  const pages = Array.from({ length: Math.min(5, last) }, (_, i) => start + i)
  const go = (p) => (e) => {
    e.preventDefault()
    if (p >= 1 && p <= last && p !== cur) onChange(p)
  }

  return (
    <nav className="custom-pagination">
      <ul className="pagination justify-content-center">
        <li className={`page-item ${cur === 1 ? 'disabled' : ''}`}>
          <a className="page-link" href="#" onClick={go(cur - 1)}><i className="fa-solid fa-angles-left" /></a>
        </li>
        {pages.map((p) => (
          <li key={p} className={`page-item ${p === cur ? 'active' : ''}`}>
            <a className="page-link" href="#" onClick={go(p)}>{p}</a>
          </li>
        ))}
        <li className={`page-item ${cur === last ? 'disabled' : ''}`}>
          <a className="page-link" href="#" onClick={go(cur + 1)}><i className="fa-solid fa-angles-right" /></a>
        </li>
      </ul>
    </nav>
  )
}

/** Tombol + / − jumlah (gaya cart_qty template). */
export function QtyInput({ value, onChange, max = 999, className = '' }) {
  return (
    <div className={`cart_qty ${className}`}>
      <div className="input-group">
        <button type="button" className="btn qty-left-minus" onClick={() => onChange(Math.max(0, value - 1))}>
          <i className="fa fa-minus ms-0" />
        </button>
        <input className="form-control input-number qty-input" type="text" value={value} readOnly />
        <button type="button" className="btn qty-right-plus" onClick={() => value < max && onChange(value + 1)} disabled={value >= max}>
          <i className="fa fa-plus ms-0" />
        </button>
      </div>
    </div>
  )
}

export function FieldError({ msg }) {
  return msg ? <div className="text-danger small mt-1">{msg}</div> : null
}
