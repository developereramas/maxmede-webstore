import { useState } from 'react'
import { useFetch } from '../../lib/useFetch'
import { api } from '../../lib/api'
import { useToast } from '../../context/ToastContext'
import { useStore } from '../../context/StoreContext'
import DestinationPicker, { destinationFields } from '../../components/DestinationPicker'
import { FieldError, Loader } from '../../components/ui'
import { Title } from './AccountLayout'

const blank = { label: 'Rumah', recipient_name: '', phone: '', address: '', city: '', province: '', postal_code: '', destination_id: null, destination_label: null, is_default: false }

export default function Addresses() {
  const toast = useToast()
  const { settings } = useStore()
  const courierMode = settings.shipping_mode === 'courier'
  const { data, loading, reload } = useFetch('/account/addresses')
  const [editing, setEditing] = useState(null) // null | 'new' | id
  const [form, setForm] = useState(blank)
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)

  const open = (a) => {
    setEditing(a ? a.id : 'new')
    setForm(a ? { ...blank, ...a, province: a.province || '', postal_code: a.postal_code || '' } : blank)
    setErrors({})
  }

  const save = async (e) => {
    e.preventDefault()
    setBusy(true)
    try {
      const r = editing === 'new'
        ? await api('/account/addresses', { method: 'POST', body: form })
        : await api(`/account/addresses/${editing}`, { method: 'PUT', body: form })
      toast(r.message)
      setEditing(null)
      reload()
    } catch (err) {
      setErrors(err.fieldErrors)
      toast(err.message, 'error')
    } finally {
      setBusy(false)
    }
  }

  const remove = async (a) => {
    if (!window.confirm(`Hapus alamat "${a.label}"?`)) return
    const r = await api(`/account/addresses/${a.id}`, { method: 'DELETE' })
    toast(r.message)
    reload()
  }

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value })
  const field = (k, label, props = {}) => (
    <div className={props.col || 'col-md-6'}>
      <label className="form-label">{label}</label>
      {props.textarea
        ? <textarea className="form-control" rows="2" value={form[k]} onChange={set(k)} required={props.required} />
        : <input className="form-control" value={form[k]} onChange={set(k)} required={props.required} />}
      <FieldError msg={errors[k]} />
    </div>
  )

  return (
    <div className="dashboard-address">
      <div className="title-header d-flex justify-content-between align-items-center">
        <Title>Alamat Saya</Title>
        {!editing && <button className="btn theme-bg-color text-white btn-sm fw-bold" onClick={() => open(null)}><i className="fa-solid fa-plus me-1" /> Tambah Alamat</button>}
      </div>

      {editing && (
        <form className="dashboard-bg-box mb-4 row g-3" onSubmit={save}>
          <h4 className="col-12 mb-0">{editing === 'new' ? 'Alamat Baru' : 'Edit Alamat'}</h4>
          {field('label', 'Label (Rumah / Kantor)', { required: true })}
          {field('recipient_name', 'Nama penerima', { required: true })}
          {field('phone', 'No. HP', { required: true })}
          {courierMode && (
            <div className="col-12">
              <DestinationPicker
                value={form.destination_id ? { id: form.destination_id, label: form.destination_label } : null}
                onChange={(d) => setForm((f) => (d
                  ? { ...f, ...Object.fromEntries(Object.entries(destinationFields(d)).filter(([k, v]) => v || k.startsWith('destination'))) }
                  : { ...f, destination_id: null, destination_label: null }))}
              />
              <div className="form-text small">Dipakai untuk menghitung ongkos kirim kurir. Kota, provinsi &amp; kode pos terisi otomatis.</div>
            </div>
          )}
          {field('city', 'Kota', { required: true })}
          {field('address', 'Alamat lengkap', { required: true, textarea: true, col: 'col-12' })}
          {field('province', 'Provinsi')}
          {field('postal_code', 'Kode pos')}
          <div className="col-12">
            <div className="form-check">
              <input className="form-check-input" type="checkbox" id="def" checked={!!form.is_default} onChange={set('is_default')} />
              <label className="form-check-label" htmlFor="def">Jadikan alamat utama</label>
            </div>
          </div>
          <div className="col-12 d-flex gap-2">
            <button className="btn theme-bg-color text-white" disabled={busy}>Simpan</button>
            <button type="button" className="btn btn-light" onClick={() => setEditing(null)}>Batal</button>
          </div>
        </form>
      )}

      {loading ? (
        <Loader />
      ) : data?.data.length === 0 ? (
        <p className="text-content">Belum ada alamat tersimpan.</p>
      ) : (
        <div className="row g-sm-4 g-3">
          {data?.data.map((a) => (
            <div className="col-xxl-4 col-xl-6 col-lg-12 col-md-6" key={a.id}>
              <div className="address-box">
                <div>
                  <div className="label"><label>{a.label}{a.is_default ? ' · Utama' : ''}</label></div>
                  <div className="table-responsive address-table">
                    <table className="table">
                      <tbody>
                        <tr><td colSpan="2">{a.recipient_name}</td></tr>
                        <tr><td>Alamat :</td><td><p>{a.address}, {a.city} {a.province}</p></td></tr>
                        <tr><td>Kode Pos :</td><td>{a.postal_code || '-'}</td></tr>
                        {courierMode && (
                          <tr><td>Kecamatan :</td><td>{a.destination_label
                            ? <span className="small">{a.destination_label}</span>
                            : <span className="small text-danger">Belum diatur (untuk ongkir)</span>}</td></tr>
                        )}
                        <tr><td>Telepon :</td><td>{a.phone}</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
                <div className="button-group">
                  <button className="btn btn-sm add-button w-100" onClick={() => open(a)}><i className="fa-solid fa-pen me-1" /> Edit</button>
                  <button className="btn btn-sm add-button w-100" onClick={() => remove(a)}><i className="fa-solid fa-trash me-1" /> Hapus</button>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
