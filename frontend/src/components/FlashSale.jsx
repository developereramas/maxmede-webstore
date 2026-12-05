import { Link } from 'react-router-dom'
import { useCountdown } from '../lib/countdown'
import { Zap } from './icons'
import ProductBox from './ProductBox'
import Carousel from './Carousel'

const pad = (n) => String(n).padStart(2, '0')

/** Kotak hitung mundur: [hari] jam : menit : detik. */
export function Countdown({ target, serverTime, onEnd, className = '' }) {
  const c = useCountdown(target, serverTime, onEnd)
  const parts = [...(c.days > 0 ? [[c.days, 'Hari']] : []), [c.hours, 'Jam'], [c.minutes, 'Menit'], [c.seconds, 'Detik']]
  return (
    <div className={`ws-countdown ${className}`} role="timer" aria-live="off">
      {parts.map(([v, label], i) => (
        <span key={label} className="ws-countdown-part">
          {i > 0 && <span className="ws-countdown-sep" aria-hidden="true">:</span>}
          <span className="ws-countdown-box"><b>{pad(v)}</b><small>{label}</small></span>
        </span>
      ))}
    </div>
  )
}

/** Teks hitung mundur ringkas, mis. "02:15:09" atau "1h 02:15:09". */
export function CountdownText({ target, serverTime }) {
  const c = useCountdown(target, serverTime)
  return <>{c.days > 0 && `${c.days}h `}{pad(c.hours)}:{pad(c.minutes)}:{pad(c.seconds)}</>
}

/** Judul flash sale + hitung mundur (berakhir dalam / dimulai dalam). */
export function FlashSaleHead({ sale, serverTime, onEnd, more }) {
  return (
    <div className="ws-flash-head">
      <div className="ws-flash-title">
        <span className="ws-flash-bolt" aria-hidden="true"><Zap /></span>
        <div>
          <h2>{sale.title}</h2>
          {sale.description && <p>{sale.description}</p>}
        </div>
      </div>
      <div className="ws-flash-timer">
        <span className="ws-flash-timer-label">{sale.is_live ? 'Berakhir dalam' : 'Dimulai dalam'}</span>
        <Countdown target={sale.is_live ? sale.ends_at : sale.starts_at} serverTime={serverTime} onEnd={onEnd} />
      </div>
      {more && <Link to="/flash-sale" className="ws-flash-more">Lihat semua <i className="fa-solid fa-right-long" /></Link>}
    </div>
  )
}

const flashPerView = (w) => (w < 768 ? 2 : 4) // smartphone 2, layar lebar 4

/** Carousel produk flash sale (beranda): 4 / 2 produk per layar, bergeser ke kiri otomatis. */
export function FlashSaleCarousel({ products }) {
  return (
    <Carousel
      items={products}
      perViewFor={flashPerView}
      interval={4000}
      label="Produk flash sale"
      className="ws-product-carousel"
      renderItem={(p) => <ProductBox product={p} />}
    />
  )
}

/** Grid produk flash sale. */
export function FlashSaleGrid({ products, limit }) {
  const list = limit ? products.slice(0, limit) : products
  return (
    <div className="row g-sm-4 g-3 row-cols-xxl-6 row-cols-xl-4 row-cols-md-3 row-cols-2">
      {list.map((p) => (
        <div key={p.id} className="col"><ProductBox product={p} /></div>
      ))}
    </div>
  )
}
