import { useEffect, useState } from 'react'
import { useStore } from '../context/StoreContext'

const LABEL = 'Jomax Virtual Assistant'

/** Nomor dari pengaturan toko -> format wa.me (hanya angka, awalan 0 / +62 jadi 62). */
const waNumber = (raw) => {
  const d = String(raw || '').replace(/\D/g, '')
  if (!d) return ''
  if (d.startsWith('0')) return `62${d.slice(1)}`
  if (d.startsWith('8')) return `62${d}`
  return d
}

const WaIcon = (props) => (
  <svg viewBox="0 0 32 32" aria-hidden="true" {...props}>
    <path fill="currentColor" d="M16.04 3C8.86 3 3.03 8.82 3.03 16c0 2.29.6 4.53 1.74 6.5L3 29l6.68-1.75A12.96 12.96 0 0 0 16.04 29C23.2 29 29 23.18 29 16S23.2 3 16.04 3Zm0 23.62c-2 0-3.96-.54-5.67-1.56l-.4-.24-3.97 1.04 1.06-3.86-.26-.4A10.6 10.6 0 0 1 5.4 16c0-5.86 4.77-10.63 10.64-10.63 5.86 0 10.6 4.77 10.6 10.63 0 5.87-4.75 10.62-10.6 10.62Zm5.83-7.95c-.32-.16-1.89-.93-2.18-1.04-.3-.1-.51-.16-.72.16-.21.32-.83 1.04-1.01 1.25-.19.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.18-.32-.02-.49.14-.65.15-.14.32-.37.48-.56.16-.18.21-.32.32-.53.1-.21.05-.4-.03-.56-.08-.16-.72-1.73-.98-2.37-.26-.62-.53-.54-.72-.55h-.62c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.66s1.15 3.09 1.31 3.3c.16.21 2.26 3.45 5.47 4.84.77.33 1.36.53 1.83.68.77.24 1.47.21 2.02.13.62-.09 1.89-.77 2.16-1.52.27-.74.27-1.38.19-1.52-.08-.13-.29-.21-.61-.37Z" />
  </svg>
)

/** Bubble chat WhatsApp di pojok kanan bawah; nomor tujuan = WhatsApp di Pengaturan Toko. */
export default function WhatsAppChat() {
  const { settings } = useStore()
  const number = waNumber(settings?.store_whatsapp)
  const [open, setOpen] = useState(false)

  useEffect(() => {
    if (!open) return
    const onKey = (e) => e.key === 'Escape' && setOpen(false)
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [open])

  if (!number) return null

  const storeName = settings?.store_name || 'Max Mede'
  const text = encodeURIComponent(`Halo ${storeName}, saya ingin bertanya.`)
  const href = `https://wa.me/${number}?text=${text}`

  return (
    <div className={`ws-wa ${open ? 'is-open' : ''}`}>
      {open && (
        <div className="ws-wa-pop" role="dialog" aria-label={LABEL}>
          <div className="ws-wa-pop-head">
            <span className="ws-wa-avatar"><WaIcon /></span>
            <div>
              <strong>{LABEL}</strong>
              <small>Biasanya membalas dalam beberapa menit</small>
            </div>
            <button type="button" className="ws-wa-close" onClick={() => setOpen(false)} aria-label="Tutup">×</button>
          </div>
          <div className="ws-wa-pop-body">
            <div className="ws-wa-msg">
              Halo! 👋<br />Ada yang bisa kami bantu? Tanyakan produk, stok, atau status pesanan Anda.
            </div>
          </div>
          <a className="ws-wa-start" href={href} target="_blank" rel="noreferrer" onClick={() => setOpen(false)}>
            <WaIcon /> Mulai Chat
          </a>
        </div>
      )}

      <button type="button" className="ws-wa-btn" onClick={() => setOpen((o) => !o)} aria-expanded={open} aria-label={LABEL}>
        <span className="ws-wa-label">{LABEL}</span>
        <span className="ws-wa-icon">{open ? <span className="ws-wa-x">×</span> : <WaIcon />}</span>
      </button>
    </div>
  )
}
