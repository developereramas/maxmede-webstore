import { createContext, useContext, useEffect, useState } from 'react'

const WishlistContext = createContext(null)
const KEY = 'ws_wishlist'

/** Wishlist sederhana di browser. */
export function WishlistProvider({ children }) {
  const [items, setItems] = useState(() => {
    try {
      return JSON.parse(localStorage.getItem(KEY)) || []
    } catch {
      return []
    }
  })

  useEffect(() => {
    localStorage.setItem(KEY, JSON.stringify(items))
  }, [items])

  const has = (id) => items.some((p) => p.id === id)
  const toggle = (p) => {
    const exists = has(p.id)
    setItems((list) => (exists ? list.filter((x) => x.id !== p.id) : [...list, p]))
    return !exists
  }
  const remove = (id) => setItems((list) => list.filter((x) => x.id !== id))

  return <WishlistContext.Provider value={{ items, has, toggle, remove }}>{children}</WishlistContext.Provider>
}

export const useWishlist = () => useContext(WishlistContext)
