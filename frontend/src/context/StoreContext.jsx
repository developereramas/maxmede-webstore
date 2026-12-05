import { createContext, useContext, useEffect, useState } from 'react'
import { api } from '../lib/api'

const StoreContext = createContext(null)

/** Pengaturan toko & kategori dari backend, dimuat sekali untuk seluruh aplikasi. */
export function StoreProvider({ children }) {
  const [settings, setSettings] = useState({})
  const [categories, setCategories] = useState([])
  const [brands, setBrands] = useState([])

  useEffect(() => {
    api('/settings').then((r) => setSettings(r.data)).catch(() => {})
    api('/categories').then((r) => setCategories(r.data)).catch(() => {})
    api('/brands').then((r) => setBrands(r.data)).catch(() => {})
  }, [])

  useEffect(() => {
    if (settings.store_name) document.title = settings.store_name + (settings.store_tagline ? ' - ' + settings.store_tagline : '')
  }, [settings])

  return <StoreContext.Provider value={{ settings, categories, brands }}>{children}</StoreContext.Provider>
}

export const useStore = () => useContext(StoreContext)
