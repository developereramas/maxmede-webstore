import { useEffect, useState } from 'react'
import { api } from './api'
import { lineKey, useCart } from '../context/CartContext'

/**
 * Minta backend menghitung ulang total keranjang setiap isi keranjang / kupon / kurir berubah.
 * shipping = { destination_id, courier, service } (checkout) atau null.
 */
export function useQuote(shipping = null) {
  const cart = useCart()
  const [quote, setQuote] = useState(null)
  const [loading, setLoading] = useState(false)
  const key = JSON.stringify(cart.payload) + '|' + cart.couponCode + '|' + JSON.stringify(shipping)

  useEffect(() => {
    if (cart.payload.length === 0) {
      setQuote(null)
      return
    }
    const ctrl = new AbortController()
    setLoading(true)
    const t = setTimeout(() => {
      api('/cart/quote', { method: 'POST', body: { items: cart.payload, coupon_code: cart.couponCode || null, shipping }, signal: ctrl.signal })
        .then((r) => {
          setQuote(r.data)
          cart.syncFromQuote(r.data.lines)
          // buang produk yang sudah tidak dijual
          r.data.errors.filter((e) => !r.data.lines.some((l) => l.product_id === e.product_id)).forEach((e) => { cart.remove(lineKey(e.product_id, false)); cart.remove(lineKey(e.product_id, true)) })
        })
        .catch(() => {})
        .finally(() => setLoading(false))
    }, 250)
    return () => {
      clearTimeout(t)
      ctrl.abort()
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key])

  return { quote, loading }
}
