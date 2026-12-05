import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { ChevronLeft, ChevronRight } from './icons'

const DRAG_THRESHOLD = 6 // px gerakan minimum sebelum dianggap geser (bukan klik)

/** Link banner: "/..." = halaman toko (React Router), selain itu link luar di tab baru. */
export function BannerLink({ to, className, children, ...props }) {
  if (!to) return null
  if (to.startsWith('/')) return <Link to={to} className={className} {...props}>{children}</Link>
  return <a href={to} className={className} target="_blank" rel="noopener noreferrer" {...props}>{children}</a>
}

/**
 * Slider banner (Main Slider, Special Promotion, Video Resep):
 * - berganti otomatis tiap `interval` ms, bergeser ke kiri tanpa putus;
 * - titik navigasi & panah (muncul saat dihover);
 * - bisa digeser ke kanan / kiri dengan mouse atau jari, slide mengikuti gerakan.
 * Di kedua ujung ada salinan slide agar perputaran mulus; setelah animasi posisi
 * dinormalkan diam-diam ke slide aslinya.
 */
export default function BannerSlider({ slides, interval = 5000, render, className = '', label = 'Banner' }) {
  const n = slides.length
  const looping = n > 1
  const [index, setIndex] = useState(0) // boleh -1 atau n sementara (salinan)
  const [animate, setAnimate] = useState(false)
  const [dragPx, setDragPx] = useState(0)
  const [dragging, setDragging] = useState(false)
  const [hover, setHover] = useState(false)
  const [kick, setKick] = useState(0) // naik saat interaksi manual, agar timer mulai ulang

  const viewport = useRef(null)
  const moving = useRef(false)
  const drag = useRef(null) // { id, x, y, active }
  const suppressClick = useRef(false)

  const real = ((index % n) + n) % n // slide asli yang sedang tampil

  useEffect(() => {
    moving.current = false
    setAnimate(false)
    setIndex(0)
  }, [n])

  const slideTo = (next) => {
    if (next === index) return
    moving.current = true
    setAnimate(true)
    setIndex(next)
  }

  // Ganti otomatis
  useEffect(() => {
    if (!looping || hover || dragging) return
    const t = setInterval(() => {
      if (moving.current) return
      moving.current = true
      setAnimate(true)
      setIndex((i) => i + 1)
    }, interval)
    return () => clearInterval(t)
  }, [looping, hover, dragging, interval, kick])

  const normalize = () => {
    if (index >= n || index < 0) {
      setAnimate(false)
      setIndex(real)
    }
  }

  const onTransitionEnd = (e) => {
    if (e.target !== e.currentTarget) return
    moving.current = false
    normalize()
  }

  // Cadangan bila transitionend tidak terpicu (mis. tab di latar belakang)
  useEffect(() => {
    if (!animate) return
    const t = setTimeout(() => {
      if (!moving.current) return
      moving.current = false
      normalize()
    }, 900)
    return () => clearTimeout(t)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [index, animate, n])

  const go = (to) => {
    if (!looping || moving.current) return
    setKick((k) => k + 1)
    slideTo(to)
  }

  // ---- Geser dengan mouse / jari ----
  const onPointerDown = (e) => {
    suppressClick.current = false
    if (!looping || moving.current || (e.pointerType === 'mouse' && e.button !== 0)) return
    if (e.target.closest('.ws-slider-arrow, .ws-slider-dots')) return
    drag.current = { id: e.pointerId, x: e.clientX, y: e.clientY, active: false }
  }

  const onPointerMove = (e) => {
    const d = drag.current
    if (!d || d.id !== e.pointerId) return
    const dx = e.clientX - d.x
    const dy = e.clientY - d.y
    if (!d.active) {
      if (Math.abs(dx) < DRAG_THRESHOLD && Math.abs(dy) < DRAG_THRESHOLD) return
      // Gerakan dominan vertikal di HP = scroll halaman
      if (Math.abs(dy) > Math.abs(dx)) { drag.current = null; return }
      d.active = true
      viewport.current.setPointerCapture?.(e.pointerId)
      setAnimate(false)
      setDragging(true)
    }
    const w = viewport.current.offsetWidth
    setDragPx(Math.max(-w, Math.min(w, dx)))
  }

  const endDrag = (e) => {
    const d = drag.current
    drag.current = null
    if (!d || !d.active || d.id !== e.pointerId) return
    const w = viewport.current.offsetWidth
    const dx = e.clientX - d.x
    // Pindah slide bila digeser > 15% lebar (atau jentikan > 50px)
    const step = Math.abs(dx) > Math.min(w * 0.15, 50) ? (dx < 0 ? 1 : -1) : 0
    // Geseran bukan klik: jangan buka link / video
    suppressClick.current = true
    setTimeout(() => { suppressClick.current = false }, 0)
    setDragging(false)
    setKick((k) => k + 1)
    setDragPx(0)
    moving.current = true
    setAnimate(true)
    setIndex(index + step)
  }

  if (n === 0) return null

  const items = looping ? [slides[n - 1], ...slides, slides[0]] : slides
  const offset = looping ? index + 1 : 0

  return (
    <div
      className={`ws-slider ${dragging ? 'is-dragging' : ''} ${className}`}
      role="region"
      aria-roledescription="carousel"
      aria-label={label}
      onMouseEnter={() => setHover(true)}
      onMouseLeave={() => setHover(false)}
    >
      <div
        ref={viewport}
        className="ws-slider-viewport"
        onPointerDown={onPointerDown}
        onPointerMove={onPointerMove}
        onPointerUp={endDrag}
        onPointerCancel={endDrag}
        onClickCapture={(e) => {
          if (suppressClick.current) { e.preventDefault(); e.stopPropagation(); suppressClick.current = false }
        }}
        onDragStart={(e) => e.preventDefault()}
      >
        <div
          className="ws-slider-track"
          style={{
            transform: `translateX(calc(${-offset * 100}% + ${dragPx}px))`,
            transition: animate ? 'transform .6s ease' : 'none',
          }}
          onTransitionEnd={onTransitionEnd}
        >
          {items.map((s, i) => {
            const clone = looping && (i === 0 || i === n + 1)
            const isActive = !clone && i - (looping ? 1 : 0) === index
            return (
              <div key={`${s.id ?? i}-${i}`} className={`ws-slide ${isActive ? 'active' : ''}`} inert={!isActive || undefined} aria-hidden={clone || undefined}>
                {render(s, isActive && !dragging)}
              </div>
            )
          })}
        </div>
      </div>

      {looping && (
        <>
          <button type="button" className="ws-slider-arrow prev" onClick={() => go(index - 1)} aria-label="Slide sebelumnya">
            <ChevronLeft />
          </button>
          <button type="button" className="ws-slider-arrow next" onClick={() => go(index + 1)} aria-label="Slide berikutnya">
            <ChevronRight />
          </button>
          <div className="ws-slider-dots">
            {slides.map((s, i) => (
              <button key={s.id ?? i} type="button" className={i === real ? 'active' : ''} onClick={() => go(i)} aria-label={`Slide ${i + 1}`} />
            ))}
          </div>
        </>
      )}
    </div>
  )
}
