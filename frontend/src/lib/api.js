// Klien API ke backend Laravel. Semua data webstore dikelola oleh backend.
export const API_URL = (import.meta.env.VITE_API_URL || '').replace(/\/$/, '')
const TOKEN_KEY = 'ws_token'

export const tokenStore = {
  get: () => localStorage.getItem(TOKEN_KEY),
  set: (t) => localStorage.setItem(TOKEN_KEY, t),
  clear: () => localStorage.removeItem(TOKEN_KEY),
}

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }

  /** Pesan validasi pertama per field: { email: '...' } */
  get fieldErrors() {
    return Object.fromEntries(Object.entries(this.errors).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v]))
  }
}

let onUnauthorized = () => {}
export const setUnauthorizedHandler = (fn) => (onUnauthorized = fn)

export async function api(path, { method = 'GET', body, params, signal, retry = true } = {}) {
  const url = new URL(API_URL + path)
  if (params) {
    Object.entries(params).forEach(([k, v]) => {
      if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v)
    })
  }

  const headers = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  const token = tokenStore.get()
  if (token) headers.Authorization = `Bearer ${token}`

  let res
  try {
    res = await fetch(url, { method, headers, signal, body: body !== undefined ? JSON.stringify(body) : undefined })
  } catch (e) {
    if (e.name === 'AbortError') throw e
    throw new ApiError('Tidak bisa terhubung ke server. Periksa koneksi Anda.', 0)
  }

  // Kena rate limit: untuk GET / hitung keranjang, tunggu sebentar lalu coba sekali lagi
  if (res.status === 429 && retry && (method === 'GET' || path === '/cart/quote')) {
    await new Promise((r) => setTimeout(r, 1500))
    if (signal?.aborted) throw new DOMException('Aborted', 'AbortError')
    return api(path, { method, body, params, signal, retry: false })
  }

  const data = await res.json().catch(() => ({}))

  if (!res.ok) {
    if (res.status === 401 && token) onUnauthorized()
    const msg =
      res.status === 429
        ? 'Terlalu banyak percobaan. Coba lagi sebentar.'
        : data.message || `Terjadi kesalahan (${res.status}).`
    throw new ApiError(msg, res.status, data.errors || {})
  }

  return data
}
