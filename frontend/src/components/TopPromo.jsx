import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useFetch } from '../lib/useFetch'
import { rupiah } from '../lib/format'

const INTERVAL = 5000

function Content({ item }) {
  return (
    <>
      {item.highlight && <strong className="me-1">{item.highlight}</strong>}
      <span>{item.message}</span>
      {item.link_url && item.link_text && <span className="ws-top-promo-cta">{item.link_text} <i className="fa-solid fa-arrow-right-long" /></span>}
    </>
  )
}

function PromoItem({ item }) {
  if (!item.link_url) return <span className="ws-top-promo-text"><Content item={item} /></span>
  // Halaman toko: navigasi di dalam webstore; URL luar: tab baru
  return /^https?:\/\//i.test(item.link_url) ? (
    <a href={item.link_url} target="_blank" rel="noopener noreferrer" className="ws-top-promo-text"><Content item={item} /></a>
  ) : (
    <Link to={item.link_url} className="ws-top-promo-text"><Content item={item} /></Link>
  )
}

/**
 * Pesan promosi pojok kiri atas header (dikelola di admin: Pesan Promosi).
 * Lebih dari satu pesan: bergantian tiap 5 detik (berhenti saat disorot mouse).
 * Tanpa pesan: teks sambutan bawaan.
 */
export default function TopPromo({ settings }) {
  const items = useFetch('/announcements').data?.data || []
  const [index, setIndex] = useState(0)
  const [paused, setPaused] = useState(false)

  useEffect(() => {
    if (items.length < 2 || paused) return
    const t = setInterval(() => setIndex((i) => (i + 1) % items.length), INTERVAL)
    return () => clearInterval(t)
  }, [items.length, paused])

  if (!items.length) {
    const freeMin = Number(settings.free_shipping_min || 0)
    return (
      <h6>
        <strong className="me-1">Selamat datang di {settings.store_name || 'webstore'}!</strong>
        {freeMin > 0 && <>Gratis ongkir untuk belanja min. <strong className="ms-1">{rupiah(freeMin)}</strong></>}
      </h6>
    )
  }

  const current = items[index % items.length]
  return (
    <div className="ws-top-promo" onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)} aria-live="polite">
      <i className="fa-solid fa-bullhorn ws-top-promo-icon" aria-hidden="true" />
      {/* key berganti -> animasi masuk diputar ulang tiap pesan */}
      <h6 key={current.id} className="ws-top-promo-item"><PromoItem item={current} /></h6>
      {items.length > 1 && (
        <span className="ws-top-promo-dots" aria-hidden="true">
          {items.map((it, i) => <i key={it.id} className={i === index % items.length ? 'active' : ''} onClick={() => setIndex(i)} />)}
        </span>
      )}
    </div>
  )
}
