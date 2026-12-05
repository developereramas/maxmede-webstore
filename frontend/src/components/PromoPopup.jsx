import { useEffect, useRef, useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { useFetch } from '../lib/useFetch'
import { startPopupEffect } from '../lib/popupEffect'

/** Canvas animasi latar layar penuh di belakang popup. */
function PopupEffect({ effect, density }) {
  const canvas = useRef(null)
  useEffect(() => startPopupEffect(canvas.current, effect, density), [effect, density])
  return <canvas ref={canvas} className="ws-popup-effect" aria-hidden="true" />
}

const KEY = 'ws_promo_popup'
const today = () => new Date().toISOString().slice(0, 10)

const read = (store) => {
  try { return JSON.parse(store.getItem(KEY)) || {} } catch { return {} }
}

/** Sudah pernah tampil sesuai aturan frekuensi dari admin? */
function alreadySeen(p) {
  try {
    if (p.frequency === 'always') return false
    if (p.frequency === 'session') return read(sessionStorage).version === p.version
    const seen = read(localStorage)
    if (seen.version !== p.version) return false
    return p.frequency === 'once' || seen.date === today()
  } catch {
    return false // storage diblokir: tetap tampilkan
  }
}

function markSeen(p) {
  try {
    const store = p.frequency === 'session' ? sessionStorage : localStorage
    store.setItem(KEY, JSON.stringify({ version: p.version, date: today() }))
  } catch { /* abaikan */ }
}

/**
 * Popup promosi (dikelola di admin: Popup Promosi).
 * Gambar atau video, opsional musik latar. Browser memblokir suara otomatis,
 * jadi bila autoplay musik ditolak, musik mulai saat pengunjung menyentuh popup / menekan tombol musik.
 */
export default function PromoPopup() {
  const popup = useFetch('/popup').data?.data
  const { pathname } = useLocation()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false)
  const [done, setDone] = useState(false) // sekali per muat halaman
  const [soundOn, setSoundOn] = useState(false)
  const audio = useRef(null)
  const video = useRef(null)
  const closeBtn = useRef(null)
  const tried = useRef(false) // sudah mencoba membuka kunci suara lewat sentuhan

  const hasMusic = !!popup?.music
  const isVideo = popup?.media_type === 'video'
  const eligible = popup && !done && (popup.display_on === 'all' || pathname === '/')

  // Tampilkan setelah jeda, sesuai halaman & frekuensi
  useEffect(() => {
    if (!eligible || alreadySeen(popup)) return
    const t = setTimeout(() => {
      markSeen(popup)
      setDone(true)
      setOpen(true)
    }, (popup.delay_seconds || 0) * 1000)
    return () => clearTimeout(t)
  }, [eligible, popup])

  const startSound = () => {
    if (hasMusic) {
      const a = audio.current
      if (!a) return
      a.volume = Math.min(1, Math.max(0, (popup.music_volume ?? 60) / 100))
      a.play().then(() => setSoundOn(true)).catch(() => setSoundOn(false))
    } else if (isVideo && video.current) {
      video.current.muted = false
      video.current.play().catch(() => {})
      setSoundOn(true)
    }
  }

  const stopSound = () => {
    if (hasMusic) audio.current?.pause()
    else if (video.current) video.current.muted = true
    setSoundOn(false)
  }

  // Saat terbuka: coba putar musik, kunci scroll, Esc menutup
  useEffect(() => {
    if (!open) return
    if (hasMusic) startSound()
    closeBtn.current?.focus({ preventScroll: true })
    const prevOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    const onKey = (e) => e.key === 'Escape' && close()
    window.addEventListener('keydown', onKey)
    return () => {
      document.body.style.overflow = prevOverflow
      window.removeEventListener('keydown', onKey)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open])

  const close = () => {
    audio.current?.pause()
    video.current?.pause()
    setSoundOn(false)
    setOpen(false)
  }

  if (!open || !popup) return null

  // Sentuhan pertama di popup membuka kunci autoplay musik
  const unlock = () => {
    if (hasMusic && !soundOn && audio.current?.paused && !tried.current) {
      tried.current = true
      startSound()
    }
  }

  const go = () => {
    const url = popup.link_url
    if (!url) return
    close()
    if (/^https?:\/\//i.test(url)) window.open(url, '_blank', 'noopener')
    else navigate(url)
  }

  const clickable = !!popup.link_url
  const media = isVideo ? (
    <video ref={video} src={popup.video} poster={popup.poster || undefined} autoPlay muted loop playsInline preload="auto" />
  ) : (
    <img src={popup.image} alt={popup.title} />
  )
  const canSound = hasMusic || isVideo

  return (
    <div className="ws-popup" role="dialog" aria-modal="true" aria-label={popup.title} onClick={close}>
      {popup.background_effect && popup.background_effect !== 'none' && (
        <PopupEffect effect={popup.background_effect} density={popup.effect_density} />
      )}
      <div className="ws-popup-box" onClick={(e) => e.stopPropagation()} onPointerDown={unlock}>
        <button ref={closeBtn} type="button" className="ws-popup-btn ws-popup-close" onClick={close} aria-label="Tutup popup">
          <i className="fa-solid fa-xmark" />
        </button>
        {canSound && (
          <button
            type="button"
            className={`ws-popup-btn ws-popup-sound ${soundOn ? '' : 'is-off'}`}
            onClick={(e) => { e.stopPropagation(); tried.current = true; soundOn ? stopSound() : startSound() }}
            aria-label={soundOn ? 'Matikan suara' : 'Nyalakan suara'}
            title={soundOn ? 'Matikan suara' : hasMusic ? 'Putar musik' : 'Nyalakan suara'}
          >
            <i className={`fa-solid ${soundOn ? 'fa-volume-high' : hasMusic ? 'fa-music' : 'fa-volume-xmark'}`} />
          </button>
        )}
        {hasMusic && <audio ref={audio} src={popup.music} loop preload="auto" />}

        {popup.show_title && <h3 className="ws-popup-title">{popup.title}</h3>}
        {clickable ? (
          <button type="button" className="ws-popup-media is-link" onClick={go} aria-label={popup.button_text || popup.title}>{media}</button>
        ) : (
          <div className="ws-popup-media">{media}</div>
        )}
        {clickable && popup.button_text && (
          <button type="button" className="ws-popup-cta" onClick={go}>
            {popup.button_text} <i className="fa-solid fa-arrow-right-long" />
          </button>
        )}
      </div>
    </div>
  )
}
