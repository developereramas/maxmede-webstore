import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import { rupiah } from '../lib/format'

const kg = (g) => (g >= 1000 ? `${(g / 1000).toLocaleString('id-ID', { maximumFractionDigits: 2 })} kg` : `${g} gram`)

/**
 * Daftar layanan kurir + ongkos kirim (RajaOngkir) ke kecamatan tujuan.
 * value / onChange = { courier, service } layanan terpilih.
 */
export default function ShippingOptions({ destination, items, value, onChange, freeShipping }) {
  const [state, setState] = useState({ status: 'idle', rates: [], weight: 0, message: '' })
  const [reload, setReload] = useState(0)
  const itemsKey = JSON.stringify(items)

  useEffect(() => {
    if (!destination?.id || items.length === 0) {
      setState({ status: 'idle', rates: [], weight: 0, message: '' })
      onChange(null)
      return
    }
    const ctrl = new AbortController()
    setState((s) => ({ ...s, status: 'loading' }))
    api('/shipping/rates', { method: 'POST', body: { destination_id: destination.id, items }, signal: ctrl.signal })
      .then((r) => {
        setState({ status: 'done', rates: r.data, weight: r.weight, message: '' })
        // pertahankan pilihan bila layanannya masih tersedia
        if (value && !r.data.some((o) => o.code === value.courier && o.service === value.service)) onChange(null)
      })
      .catch((e) => {
        if (e.name === 'AbortError') return
        setState({ status: 'error', rates: [], weight: 0, message: e.message })
        onChange(null)
      })
    return () => ctrl.abort()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [destination?.id, itemsKey, reload])

  if (!destination?.id) {
    return <p className="ws-ship-hint"><i className="fa-solid fa-circle-info" /> Pilih alamat dengan kecamatan tujuan untuk melihat pilihan kurir dan ongkos kirim.</p>
  }

  if (state.status === 'loading' || state.status === 'idle') {
    return (
      <div className="ws-ship-list" aria-busy="true">
        {[0, 1, 2].map((i) => <div key={i} className="ws-ship-skeleton" />)}
      </div>
    )
  }

  if (state.status === 'error') {
    return (
      <div className="ws-ship-hint text-danger">
        {state.message}{' '}
        <button type="button" className="btn btn-link p-0 align-baseline" onClick={() => setReload((n) => n + 1)}>Coba lagi</button>
      </div>
    )
  }

  if (state.rates.length === 0) {
    return <p className="ws-ship-hint">Tidak ada layanan kurir yang tersedia ke alamat ini. Coba pilih kecamatan lain atau hubungi toko.</p>
  }

  return (
    <>
      <p className="ws-ship-meta">
        Berat total <strong>{kg(state.weight)}</strong>
        {freeShipping && <span className="ws-ship-free-tag">Gratis ongkir</span>}
      </p>
      <div className="ws-ship-list" role="radiogroup" aria-label="Pilih kurir pengiriman">
        {state.rates.map((o) => {
          const id = `ship-${o.code}-${o.service}`
          const checked = value?.courier === o.code && value?.service === o.service
          return (
            <label key={id} htmlFor={id} className={`ws-ship-option ${checked ? 'is-checked' : ''}`}>
              <input type="radio" id={id} name="shipping" checked={checked} onChange={() => onChange({ courier: o.code, service: o.service })} />
              <span className="ws-ship-courier">{o.courier}</span>
              <span className="ws-ship-service">
                <strong>{o.service}</strong>
                {o.description && o.description !== o.service && <small>{o.description}</small>}
              </span>
              <span className="ws-ship-etd">{o.etd ? <><i className="fa-regular fa-clock" /> {o.etd}</> : '-'}</span>
              <span className="ws-ship-cost">
                {freeShipping ? <><s>{rupiah(o.cost)}</s> <b>Gratis</b></> : rupiah(o.cost)}
              </span>
            </label>
          )
        })}
      </div>
    </>
  )
}
