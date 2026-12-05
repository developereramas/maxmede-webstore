import { useEffect, useId, useRef, useState } from 'react'
import { api } from '../lib/api'

const toTitle = (s) => (s || '').toLowerCase().replace(/\b\w/g, (c) => c.toUpperCase())

/** Kota / provinsi / kode pos dari hasil pencarian, untuk mengisi form alamat otomatis. */
export function destinationFields(d) {
  return {
    destination_id: d.id,
    destination_label: d.label,
    city: toTitle(d.city),
    province: toTitle(d.province),
    postal_code: d.zip_code || '',
  }
}

/**
 * Cari kecamatan / kelurahan tujuan pengiriman (RajaOngkir) lalu pilih salah satu.
 * value = { id, label } atau null.
 */
export default function DestinationPicker({ value, onChange, required, disabled, label = 'Kecamatan / kelurahan tujuan' }) {
  const id = useId()
  const [q, setQ] = useState('')
  const [results, setResults] = useState([])
  const [open, setOpen] = useState(false)
  const [state, setState] = useState('idle') // idle | loading | done | error
  const [message, setMessage] = useState('')
  const [active, setActive] = useState(-1)
  const box = useRef(null)

  useEffect(() => {
    const term = q.trim()
    if (term.length < 3) {
      setResults([])
      setState('idle')
      return
    }
    const ctrl = new AbortController()
    setState('loading')
    const t = setTimeout(() => {
      api('/shipping/destinations', { params: { search: term }, signal: ctrl.signal })
        .then((r) => { setResults(r.data); setActive(r.data.length ? 0 : -1); setState('done') })
        .catch((e) => { if (e.name !== 'AbortError') { setMessage(e.message); setState('error') } })
    }, 350)
    return () => { clearTimeout(t); ctrl.abort() }
  }, [q])

  useEffect(() => {
    const close = (e) => { if (!box.current?.contains(e.target)) setOpen(false) }
    document.addEventListener('mousedown', close)
    return () => document.removeEventListener('mousedown', close)
  }, [])

  const pick = (d) => {
    onChange(d)
    setQ('')
    setOpen(false)
  }

  const onKeyDown = (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); setOpen(true); setActive((i) => Math.min(i + 1, results.length - 1)) }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setActive((i) => Math.max(i - 1, 0)) }
    else if (e.key === 'Enter') { e.preventDefault(); if (open && results[active]) pick(results[active]) }
    else if (e.key === 'Escape') setOpen(false)
  }

  return (
    <div className="ws-dest" ref={box}>
      <label className="form-label" htmlFor={id}>{label}{required && ' *'}</label>
      {value?.id ? (
        <div className="ws-dest-picked">
          <i className="fa-solid fa-location-dot" />
          <span>{value.label}</span>
          {!disabled && <button type="button" onClick={() => onChange(null)}>Ganti</button>}
        </div>
      ) : (
        <div className="ws-dest-search">
          <input
            id={id}
            className="form-control"
            value={q}
            disabled={disabled}
            autoComplete="off"
            placeholder="Ketik min. 3 huruf, mis. Serpong Utara"
            onChange={(e) => { setQ(e.target.value); setOpen(true) }}
            onFocus={() => setOpen(true)}
            onKeyDown={onKeyDown}
            role="combobox"
            aria-expanded={open && state !== 'idle'}
            aria-controls={`${id}-list`}
            aria-autocomplete="list"
          />
          {/* menahan submit form selama tujuan belum dipilih */}
          {required && <input className="ws-dest-required" tabIndex={-1} required value="" onChange={() => {}} aria-hidden="true"
            onInvalid={(e) => e.target.setCustomValidity('Pilih kecamatan tujuan dari daftar.')} />}
          {open && state !== 'idle' && (
            <ul className="ws-dest-list" id={`${id}-list`} role="listbox">
              {state === 'loading' && <li className="msg">Mencari...</li>}
              {state === 'error' && <li className="msg text-danger">{message}</li>}
              {state === 'done' && results.length === 0 && <li className="msg">Lokasi tidak ditemukan. Coba nama kecamatan lain.</li>}
              {state === 'done' && results.map((d, i) => (
                <li key={d.id} role="option" aria-selected={i === active} className={i === active ? 'active' : ''}
                  onMouseDown={(e) => { e.preventDefault(); pick(d) }} onMouseEnter={() => setActive(i)}>
                  {d.label}
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </div>
  )
}
