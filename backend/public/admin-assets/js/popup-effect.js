/**
 * Animasi latar popup promosi, digambar di <canvas> (tanpa library).
 * startPopupEffect(canvas, effect, density) -> fungsi stop()
 *
 * File ini juga disalin ke backend/public/admin-assets/js/popup-effect.js untuk pratinjau di admin
 * (jalankan `npm run sync:popup-effect` setelah mengubahnya).
 */

const rand = (a, b) => a + Math.random() * (b - a)
const pick = (arr) => arr[Math.floor(Math.random() * arr.length)]

// Partikel jatuh / naik. items: emoji, atau 'dot' | 'flake' | 'paper' | 'petal' | 'twinkle'
const PRESETS = {
  christmas: { dir: 1, count: 70, layers: [
    { items: ['flake'], weight: 6, size: [3, 7], speed: [0.5, 1.4], color: ['#ffffff'] },
    { items: ['❄️'], weight: 2, size: [14, 24], speed: [0.6, 1.3] },
    { items: ['🎄', '🎁', '⭐', '🔔', '🦌', '🍬'], weight: 1.3, size: [20, 32], speed: [0.7, 1.5], spin: true },
  ] },
  snow: { dir: 1, count: 110, layers: [
    { items: ['flake'], weight: 8, size: [2, 6], speed: [0.4, 1.3], color: ['#ffffff'] },
    { items: ['❄️'], weight: 1, size: [14, 24], speed: [0.5, 1.1] },
  ] },
  confetti: { dir: 1, count: 110, layers: [
    { items: ['paper'], weight: 1, size: [6, 11], speed: [1.2, 2.6], spin: true,
      color: ['#f94144', '#f3722c', '#f9c74f', '#90be6d', '#43aa8b', '#577590', '#d2ae5b', '#ff70a6'] },
  ] },
  ramadan: { dir: 1, count: 45, layers: [
    { items: ['twinkle'], weight: 5, size: [2, 4], speed: [0.15, 0.4], color: ['#ffe8a3', '#ffffff'] },
    { items: ['🌙', '⭐', '✨', '🕌', '🌙'], weight: 1.4, size: [18, 30], speed: [0.4, 0.9] },
  ] },
  imlek: { dir: 1, count: 50, layers: [
    { items: ['paper'], weight: 3, size: [6, 10], speed: [1, 2], spin: true, color: ['#d62828', '#f6bd60', '#ffd166'] },
    { items: ['🧧', '🏮', '🍊', '🐉', '🪙', '🎊'], weight: 1.4, size: [20, 32], speed: [0.7, 1.4], spin: true },
  ] },
  valentine: { dir: -1, count: 45, layers: [
    { items: ['❤️', '💕', '💖', '💗', '🌹'], weight: 1, size: [16, 32], speed: [0.6, 1.4] },
  ] },
  merdeka: { dir: 1, count: 90, layers: [
    { items: ['paper'], weight: 6, size: [6, 11], speed: [1.2, 2.4], spin: true, color: ['#e70011', '#ffffff'] },
    // Bendera digambar sendiri: emoji 🇮🇩 tampil sebagai huruf "ID" di Windows
    { items: ['flag'], weight: 1, size: [22, 34], speed: [0.8, 1.4], spin: true },
  ] },
  balloons: { dir: -1, count: 28, layers: [
    { items: ['🎈'], weight: 4, size: [26, 44], speed: [0.6, 1.3] },
    { items: ['🎉', '🎊', '⭐'], weight: 1, size: [18, 26], speed: [0.6, 1.1] },
  ] },
  sakura: { dir: 1, count: 55, layers: [
    { items: ['petal'], weight: 4, size: [7, 12], speed: [0.6, 1.4], spin: true, color: ['#ffc2d4', '#ffb3c6', '#ff8fab', '#ffe5ec'] },
    { items: ['🌸'], weight: 1, size: [16, 24], speed: [0.6, 1.2], spin: true },
  ] },
  stars: { dir: 0, count: 90, layers: [
    { items: ['twinkle'], weight: 6, size: [1.5, 3.5], speed: [0, 0], color: ['#ffffff', '#ffe8a3', '#d2ae5b'] },
    { items: ['✨'], weight: 1, size: [12, 20], speed: [0, 0] },
  ] },
}

const DENSITY = { light: 0.5, normal: 1, heavy: 1.7 }

function makeParticle(preset, w, h, initial) {
  const total = preset.layers.reduce((s, l) => s + l.weight, 0)
  let r = Math.random() * total
  const layer = preset.layers.find((l) => (r -= l.weight) <= 0) || preset.layers[0]
  const dir = preset.dir
  const size = rand(...layer.size)
  return {
    item: pick(layer.items),
    color: layer.color ? pick(layer.color) : null,
    size,
    x: rand(0, w),
    // awal: tersebar di layar; berikutnya: masuk dari tepi atas / bawah
    y: initial || dir === 0 ? rand(0, h) : dir > 0 ? rand(-h * 0.2, -size) : rand(h + size, h * 1.2),
    vy: rand(...layer.speed) * (dir || 0),
    sway: rand(0.4, 1.4),
    phase: rand(0, Math.PI * 2),
    rot: rand(0, Math.PI * 2),
    vr: layer.spin ? rand(-0.05, 0.05) : 0,
    flip: rand(0, Math.PI * 2),
    alpha: rand(0.65, 1),
  }
}

function drawParticle(ctx, p, t) {
  ctx.save()
  ctx.translate(p.x, p.y)
  ctx.rotate(p.rot)
  ctx.globalAlpha = p.alpha
  switch (p.item) {
    case 'flake':
    case 'dot':
      ctx.fillStyle = p.color
      ctx.beginPath()
      ctx.arc(0, 0, p.size / 2, 0, Math.PI * 2)
      ctx.fill()
      break
    case 'twinkle': {
      ctx.globalAlpha = p.alpha * (0.35 + 0.65 * Math.abs(Math.sin(t / 700 + p.phase)))
      ctx.fillStyle = p.color
      ctx.shadowColor = p.color
      ctx.shadowBlur = 6
      ctx.beginPath()
      ctx.arc(0, 0, p.size / 2, 0, Math.PI * 2)
      ctx.fill()
      break
    }
    case 'paper':
      ctx.fillStyle = p.color
      ctx.scale(1, Math.cos(t / 260 + p.flip)) // efek kertas berputar
      ctx.fillRect(-p.size / 2, -p.size / 4, p.size, p.size / 2)
      break
    case 'petal':
      ctx.fillStyle = p.color
      ctx.scale(1, 0.6 + 0.4 * Math.cos(t / 400 + p.flip))
      ctx.beginPath()
      ctx.ellipse(0, 0, p.size / 2, p.size / 3.2, 0, 0, Math.PI * 2)
      ctx.fill()
      break
    case 'flag': { // merah putih berkibar
      const fw = p.size
      const fh = p.size * 0.66
      ctx.scale(0.75 + 0.25 * Math.cos(t / 350 + p.flip), 1)
      ctx.fillStyle = '#e70011'
      ctx.fillRect(-fw / 2, -fh / 2, fw, fh / 2)
      ctx.fillStyle = '#ffffff'
      ctx.fillRect(-fw / 2, 0, fw, fh / 2)
      ctx.fillStyle = '#8d6e4a' // tiang
      ctx.fillRect(-fw / 2 - 2, -fh / 2, 2, fh * 1.5)
      break
    }
    default: // emoji
      ctx.font = `${p.size}px "Segoe UI Emoji","Apple Color Emoji","Noto Color Emoji",sans-serif`
      ctx.textAlign = 'center'
      ctx.textBaseline = 'middle'
      if (p.item === '✨' || p.item === '⭐') ctx.globalAlpha = p.alpha * (0.5 + 0.5 * Math.abs(Math.sin(t / 600 + p.phase)))
      ctx.fillText(p.item, 0, 0)
  }
  ctx.restore()
}

// ---- Kembang api (Tahun Baru) ----
const FIREWORK_COLORS = ['#ff595e', '#ffca3a', '#8ac926', '#1982c4', '#6a4c93', '#ff70a6', '#ffffff', '#d2ae5b']

function fireworks(ctx, w, h, mult) {
  const rockets = []
  const sparks = []
  let next = 0
  return (t) => {
    if (t > next) {
      next = t + rand(500, 1100) / mult
      rockets.push({ x: rand(w * 0.1, w * 0.9), y: h + 10, vy: -rand(h / 95, h / 70), target: rand(h * 0.12, h * 0.45), color: pick(FIREWORK_COLORS) })
    }
    // jejak memudar
    ctx.globalCompositeOperation = 'destination-out'
    ctx.fillStyle = 'rgba(0,0,0,0.22)'
    ctx.fillRect(0, 0, w, h)
    ctx.globalCompositeOperation = 'lighter'
    for (let i = rockets.length - 1; i >= 0; i--) {
      const r = rockets[i]
      r.y += r.vy
      r.vy *= 0.985
      ctx.fillStyle = r.color
      ctx.fillRect(r.x - 1, r.y, 2, 6)
      if (r.y <= r.target || r.vy > -1.5) {
        const n = Math.round(rand(40, 70))
        for (let k = 0; k < n; k++) {
          const a = (Math.PI * 2 * k) / n
          const s = rand(1.5, 4.2)
          sparks.push({ x: r.x, y: r.y, vx: Math.cos(a) * s, vy: Math.sin(a) * s, life: 1, color: Math.random() < 0.2 ? '#ffffff' : r.color })
        }
        rockets.splice(i, 1)
      }
    }
    for (let i = sparks.length - 1; i >= 0; i--) {
      const s = sparks[i]
      s.x += s.vx
      s.y += s.vy
      s.vx *= 0.97
      s.vy = s.vy * 0.97 + 0.05
      s.life -= 0.013
      if (s.life <= 0) { sparks.splice(i, 1); continue }
      ctx.globalAlpha = s.life
      ctx.fillStyle = s.color
      ctx.beginPath()
      ctx.arc(s.x, s.y, 1.8, 0, Math.PI * 2)
      ctx.fill()
    }
    ctx.globalAlpha = 1
    ctx.globalCompositeOperation = 'source-over'
  }
}

export function startPopupEffect(canvas, effect, density = 'normal') {
  if (!canvas || !effect || effect === 'none') return () => {}
  if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return () => {}
  const preset = PRESETS[effect]
  if (!preset && effect !== 'newyear') return () => {}

  const ctx = canvas.getContext('2d')
  const mult = DENSITY[density] || 1
  let w = 0
  let h = 0
  const resize = () => {
    const dpr = Math.min(window.devicePixelRatio || 1, 2)
    w = canvas.clientWidth
    h = canvas.clientHeight
    canvas.width = Math.round(w * dpr)
    canvas.height = Math.round(h * dpr)
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  }
  resize()
  const ro = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(resize) : null
  ro?.observe(canvas)

  // Jumlah partikel menyesuaikan luas canvas (acuan 1280×720), agar HP tidak terlalu padat
  const areaScale = Math.max(0.35, Math.min(1.4, (w * h) / (1280 * 720)))
  let step
  if (effect === 'newyear') {
    step = fireworks(ctx, w, h, mult)
  } else {
    const n = Math.round(preset.count * mult * areaScale)
    const parts = Array.from({ length: n }, () => makeParticle(preset, w, h, true))
    step = (t) => {
      ctx.clearRect(0, 0, w, h)
      for (let i = 0; i < parts.length; i++) {
        const p = parts[i]
        p.y += p.vy
        p.x += Math.sin(t / 900 + p.phase) * p.sway * 0.5
        p.rot += p.vr
        const out = preset.dir > 0 ? p.y > h + p.size : preset.dir < 0 ? p.y < -p.size : false
        if (out || p.x < -60 || p.x > w + 60) parts[i] = makeParticle(preset, w, h, false)
        drawParticle(ctx, parts[i], t)
      }
    }
  }

  let raf = 0
  const loop = (t) => {
    step(t)
    raf = requestAnimationFrame(loop)
  }
  raf = requestAnimationFrame(loop)

  return () => {
    cancelAnimationFrame(raf)
    ro?.disconnect()
    ctx.clearRect(0, 0, w, h)
  }
}
