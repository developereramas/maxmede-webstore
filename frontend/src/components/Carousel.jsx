import { useEffect, useRef, useState } from 'react'
import { ChevronLeft, ChevronRight } from './icons'

const DRAG_THRESHOLD = 6 // px gerakan minimum sebelum dianggap drag (bukan klik)

// Kartu salinan tetap bisa di-hover & diklik mouse, tapi dilewati saat navigasi keyboard
const unfocusable = (el) => {
  el?.querySelectorAll('a, button, input, select, textarea, [tabindex]').forEach((x) => x.setAttribute('tabindex', '-1'))
}

function usePerView(perViewFor) {
  const [perView, setPerView] = useState(() => perViewFor(window.innerWidth))
  useEffect(() => {
    const onResize = () => setPerView(perViewFor(window.innerWidth))
    onResize()
    window.addEventListener('resize', onResize)
    return () => window.removeEventListener('resize', onResize)
  }, [perViewFor])
  return perView
}

/**
 * Carousel umum (dipakai kategori & flash sale):
 * - otomatis bergeser ke kiri satu kartu tiap `interval` ms, berulang tanpa putus;
 * - tombol panah kiri/kanan;
 * - bisa di-drag/geser ke kanan atau kiri dengan mouse maupun jari.
 * Di kedua ujung track ada salinan kartu, sehingga perputaran tetap mulus;
 * setelah animasi selesai posisi dinormalkan diam-diam ke kartu aslinya.
 *
 * @param items       data kartu
 * @param perViewFor  (lebarLayar) => jumlah kartu per layar
 * @param renderItem  (item) => isi kartu
 * @param getKey      (item) => key unik
 * @param alwaysSlide tetap bergeser walau kartunya sedikit (kartu per layar dikurangi agar selalu ada kartu berikutnya)
 */
export default function Carousel({ items: data, perViewFor, renderItem, getKey = (x) => x.id, interval = 4000, label = 'item', className = '', alwaysSlide = false }) {
  const n = data.length
  const screenPerView = usePerView(perViewFor)
  const perView = alwaysSlide && n > 1 ? Math.min(screenPerView, n - 1) : screenPerView
  const sliding = n > perView

  const [index, setIndex] = useState(0) // kartu paling kiri (boleh < 0 atau >= n sementara)
  const [animate, setAnimate] = useState(false)
  const [dragPx, setDragPx] = useState(0)
  const [dragging, setDragging] = useState(false)
  const [hover, setHover] = useState(false)
  const [kick, setKick] = useState(0) // naik saat interaksi manual, agar timer mulai ulang

  const viewport = useRef(null)
  const moving = useRef(false) // sedang ada animasi geser
  const drag = useRef(null) // { id, x, y, active }
  const suppressClick = useRef(false)

  // Kembali ke awal bila jumlah kartu per layar / jumlah data berubah
  useEffect(() => {
    moving.current = false
    setAnimate(false)
    setIndex(0)
  }, [perView, n])

  const slideTo = (next) => {
    if (next === index) return
    moving.current = true
    setAnimate(true)
    setIndex(next)
  }

  // Geser otomatis ke kiri
  useEffect(() => {
    if (!sliding || hover || dragging) return
    const t = setInterval(() => {
      if (moving.current) return
      moving.current = true
      setAnimate(true)
      setIndex((i) => i + 1)
    }, interval)
    return () => clearInterval(t)
  }, [sliding, hover, dragging, kick, interval])

  const normalize = () => {
    if (index >= n || index < 0) {
      setAnimate(false)
      setIndex(((index % n) + n) % n)
    }
  }

  // Setelah animasi: bila sedang di salinan, pindah diam-diam ke kartu asli yang sama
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
    }, 800)
    return () => clearTimeout(t)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [index, animate, n])

  const go = (dir) => {
    if (!sliding || moving.current) return
    setKick((k) => k + 1)
    slideTo(index + dir)
  }

  // ---- Drag dengan mouse / jari (Pointer Events) ----
  const onPointerDown = (e) => {
    suppressClick.current = false
    if (!sliding || moving.current || (e.pointerType === 'mouse' && e.button !== 0)) return
    drag.current = { id: e.pointerId, x: e.clientX, y: e.clientY, active: false }
  }

  const onPointerMove = (e) => {
    const d = drag.current
    if (!d || d.id !== e.pointerId) return
    const dx = e.clientX - d.x
    const dy = e.clientY - d.y
    if (!d.active) {
      if (Math.abs(dx) < DRAG_THRESHOLD && Math.abs(dy) < DRAG_THRESHOLD) return
      // Gerakan dominan vertikal di HP = scroll halaman, bukan geser carousel
      if (Math.abs(dy) > Math.abs(dx)) { drag.current = null; return }
      d.active = true
      viewport.current.setPointerCapture?.(e.pointerId)
      setAnimate(false)
      setDragging(true)
    }
    const w = viewport.current.offsetWidth
    setDragPx(Math.max(-w, Math.min(w, dx))) // maksimal satu layar (sebanyak salinan kartu)
  }

  const endDrag = (e) => {
    const d = drag.current
    drag.current = null
    if (!d || !d.active || d.id !== e.pointerId) return
    const slideW = viewport.current.offsetWidth / perView
    const dx = e.clientX - d.x
    let steps = Math.round(-dx / slideW)
    if (steps === 0 && Math.abs(dx) > slideW * 0.2) steps = dx < 0 ? 1 : -1 // jentikan pendek tetap pindah
    steps = Math.max(-perView, Math.min(perView, steps))
    // Drag bukan klik pada kartu. Di HP event click tidak dikirim setelah geser,
    // jadi penanda dihapus otomatis agar ketukan berikutnya tetap jalan.
    suppressClick.current = true
    setTimeout(() => { suppressClick.current = false }, 0)
    setDragging(false)
    setKick((k) => k + 1)
    setDragPx(0)
    moving.current = true // track pasti bergerak (kembali ke posisi atau pindah kartu)
    setAnimate(true)
    setIndex(index + steps)
  }

  // Salinan perView kartu di kedua ujung (berulang bila datanya lebih sedikit dari perView)
  const items = sliding
    ? [...Array.from({ length: perView }, (_, i) => data[(((i - perView) % n) + n) % n]), ...data, ...Array.from({ length: perView }, (_, i) => data[i % n])]
    : data
  const offset = sliding ? index + perView : 0

  return (
    <div className={`ws-cat-wrap ${sliding ? 'has-arrows' : ''} ${className}`} onMouseEnter={() => setHover(true)} onMouseLeave={() => setHover(false)}>
      {sliding && (
        <button type="button" className="ws-cat-arrow prev" onClick={() => go(-1)} aria-label={`${label} sebelumnya`}>
          <ChevronLeft />
        </button>
      )}

      <div
        ref={viewport}
        className={`ws-cat-carousel ${dragging ? 'is-dragging' : ''}`}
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
          className="ws-cat-track"
          style={{
            transform: `translateX(calc(${(-offset * 100) / perView}% + ${dragPx}px))`,
            transition: animate ? 'transform .6s ease' : 'none',
          }}
          onTransitionEnd={onTransitionEnd}
        >
          {items.map((item, i) => {
            const clone = sliding && (i < perView || i >= perView + n)
            return (
              // Salinan hanya untuk animasi: disembunyikan dari pembaca layar & tidak bisa difokus lewat Tab.
              // Sengaja TIDAK memakai `inert`: elemen inert tidak menerima pointer, sehingga hover/klik
              // pada salinan yang sedang tampil di layar tidak berfungsi.
              <div className="ws-cat-slide" style={{ flexBasis: `${100 / perView}%` }} key={`${getKey(item)}-${i}`} aria-hidden={clone || undefined} ref={clone ? unfocusable : undefined}>
                {renderItem(item)}
              </div>
            )
          })}
        </div>
      </div>

      {sliding && (
        <button type="button" className="ws-cat-arrow next" onClick={() => go(1)} aria-label={`${label} berikutnya`}>
          <ChevronRight />
        </button>
      )}
    </div>
  )
}
