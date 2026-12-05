import { createContext, useContext, useEffect, useMemo, useState } from 'react'

const CartContext = createContext(null)
const KEY = 'ws_cart' // localStorage

/**
 * Kunci baris keranjang: produk yang sama bisa ada di dua baris —
 * dibeli lewat Flash Sale (harga & kuota flash sale) dan dibeli biasa (harga normal).
 */
export const lineKey = (productId, flash = false) => `${productId}:${flash ? 1 : 0}`

const load = () => {
  try {
    const list = JSON.parse(localStorage.getItem(KEY)) || []
    return list.map((i) => ({ ...i, flash: !!i.flash, key: lineKey(i.product_id, !!i.flash) }))
  } catch {
    return []
  }
}

/**
 * Keranjang disimpan di browser (localStorage). Yang disimpan hanya id, qty, dan
 * cuplikan tampilan; harga & stok final selalu dihitung ulang oleh backend (/cart/quote).
 */
export function CartProvider({ children }) {
  const [items, setItems] = useState(load)
  const [couponCode, setCouponCode] = useState(() => localStorage.getItem(KEY + '_coupon') || '')

  useEffect(() => {
    localStorage.setItem(KEY, JSON.stringify(items))
  }, [items])
  useEffect(() => {
    localStorage.setItem(KEY + '_coupon', couponCode)
  }, [couponCode])

  const snapshot = (p, flash) => ({
    name: p.name,
    slug: p.slug,
    thumbnail: p.thumbnail,
    unit: p.unit,
    price: p.price,
    final_price: p.final_price,
    stock: p.stock,
    // batas qty: baris flash dibatasi sisa kuota flash sale (bila ada)
    max: flash && p.flash_sale?.quota_left != null ? Math.min(p.stock, p.flash_sale.quota_left) : p.stock,
  })

  /** flash = true bila ditambahkan dari halaman/bagian Flash Sale. */
  const add = (product, qty = 1, flash = false) =>
    setItems((list) => {
      const key = lineKey(product.id, flash)
      const snap = snapshot(product, flash)
      const max = snap.max ?? 999
      const found = list.find((i) => i.key === key)
      if (found) {
        return list.map((i) => (i.key === key ? { ...i, ...snap, quantity: Math.min(i.quantity + qty, max) } : i))
      }
      return [...list, { key, product_id: product.id, flash, ...snap, quantity: Math.min(qty, max) }]
    })

  const setQty = (key, qty) =>
    setItems((list) => (qty <= 0 ? list.filter((i) => i.key !== key) : list.map((i) => (i.key === key ? { ...i, quantity: qty } : i))))

  const remove = (key) => setItems((list) => list.filter((i) => i.key !== key))

  const clear = () => {
    setItems([])
    setCouponCode('')
  }

  /** Perbarui cuplikan harga/stok dari hasil quote backend. */
  const syncFromQuote = (lines) =>
    setItems((list) =>
      list.map((i) => {
        const l = lines.find((x) => x.product_id === i.product_id && !!x.flash === i.flash)
        if (!l) return i
        const max = i.flash && l.flash_sale && l.flash_quota_left != null ? Math.min(l.stock, l.flash_quota_left) : l.stock
        return { ...i, name: l.name, thumbnail: l.thumbnail, price: l.price, final_price: l.final_price, stock: l.stock, max, flash_applied: l.flash_sale }
      }),
    )

  const value = useMemo(() => {
    const count = items.reduce((s, i) => s + i.quantity, 0)
    const total = items.reduce((s, i) => s + i.quantity * i.final_price, 0)
    const qtyOf = (id, flash = false) => items.find((i) => i.key === lineKey(id, flash))?.quantity || 0
    const payload = items.map(({ product_id, quantity, flash }) => ({ product_id, quantity, flash }))
    return { items, count, total, qtyOf, payload, add, setQty, remove, clear, couponCode, setCouponCode, syncFromQuote }
  }, [items, couponCode])

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}

export const useCart = () => useContext(CartContext)
