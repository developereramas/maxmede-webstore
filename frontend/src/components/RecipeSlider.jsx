import { useCallback, useEffect, useRef, useState } from 'react'
import BannerSlider, { BannerLink } from './BannerSlider'
import { Play, X } from './icons'

const reduceMotion = () => typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

/** Satu slide: pratinjau video tanpa suara yang berputar hanya saat slide aktif. */
function RecipeSlide({ r, active, paused, onOpen }) {
  const ref = useRef(null)

  useEffect(() => {
    const v = ref.current
    if (!v) return
    if (active && !paused && !reduceMotion()) {
      v.play().catch(() => {}) // autoplay bisa ditolak browser; poster tetap tampil
    } else {
      v.pause()
    }
  }, [active, paused])

  return (
    <button type="button" className="ws-recipe" onClick={() => onOpen(r)} aria-label={`Tonton video resep ${r.title}`}>
      <video
        ref={ref}
        className="ws-recipe-video"
        src={r.video}
        poster={r.poster || undefined}
        muted
        loop
        playsInline
        preload={active ? 'auto' : 'none'}
        aria-hidden="true"
        tabIndex={-1}
      />
      <span className="ws-recipe-badge">Video Resep</span>
      <span className="ws-recipe-play" aria-hidden="true"><Play /></span>
      <span className="ws-recipe-caption">
        <span className="ws-recipe-title">{r.title}</span>
        <span className="ws-recipe-cta">Tonton resep</span>
      </span>
    </button>
  )
}

/** Jendela tonton penuh: video dengan suara + deskripsi + tombol opsional. */
function RecipeModal({ r, onClose }) {
  const closeRef = useRef(null)

  useEffect(() => {
    const prev = document.activeElement
    const overflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    closeRef.current?.focus()
    const onKey = (e) => { if (e.key === 'Escape') onClose() }
    window.addEventListener('keydown', onKey)
    return () => {
      window.removeEventListener('keydown', onKey)
      document.body.style.overflow = overflow
      prev?.focus?.()
    }
  }, [onClose])

  return (
    <div className="ws-recipe-modal" role="dialog" aria-modal="true" aria-labelledby="ws-recipe-modal-title" onClick={onClose}>
      <div className="ws-recipe-modal-box" onClick={(e) => e.stopPropagation()}>
        <button ref={closeRef} type="button" className="ws-recipe-close" onClick={onClose} aria-label="Tutup video">
          <X />
        </button>
        <video className="ws-recipe-modal-video" src={r.video} poster={r.poster || undefined} controls autoPlay playsInline />
        <div className="ws-recipe-modal-body">
          <h3 id="ws-recipe-modal-title">{r.title}</h3>
          {r.description && <p>{r.description}</p>}
          {r.button_text && r.link_url && (
            <BannerLink to={r.link_url} className="btn btn-animation ws-recipe-btn" onClick={onClose}>
              {r.button_text} <i className="fa-solid fa-right-long icon" />
            </BannerLink>
          )}
        </div>
      </div>
    </div>
  )
}

/** Slider video resep (menu "Receipt" di admin), tampil di posisi Special Promotion. */
export default function RecipeSlider({ recipes }) {
  const [open, setOpen] = useState(null)
  const close = useCallback(() => setOpen(null), [])

  return (
    <>
      <BannerSlider
        slides={recipes}
        interval={8000}
        label="Video resep"
        className="ws-recipe-slider"
        render={(r, active) => <RecipeSlide r={r} active={active} paused={!!open} onOpen={setOpen} />}
      />
      {open && <RecipeModal r={open} onClose={close} />}
    </>
  )
}
