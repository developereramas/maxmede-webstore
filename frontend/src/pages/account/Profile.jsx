import { useState } from 'react'
import { api } from '../../lib/api'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { FieldError } from '../../components/ui'
import { Title } from './AccountLayout'

export default function Profile() {
  const { user, setUser } = useAuth()
  const toast = useToast()
  const [profile, setProfile] = useState({ name: user.name, email: user.email, phone: user.phone || '' })
  const [pw, setPw] = useState({ current_password: '', password: '', password_confirmation: '' })
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState('')

  const submit = (kind) => async (e) => {
    e.preventDefault()
    setBusy(kind)
    setErrors({})
    try {
      if (kind === 'profile') {
        const r = await api('/account/profile', { method: 'PUT', body: profile })
        setUser(r.user)
        toast(r.message)
      } else {
        const r = await api('/account/password', { method: 'PUT', body: pw })
        setPw({ current_password: '', password: '', password_confirmation: '' })
        toast(r.message)
      }
    } catch (err) {
      setErrors(err.fieldErrors)
      toast(err.message, 'error')
    } finally {
      setBusy('')
    }
  }

  return (
    <div className="dashboard-profile">
      <Title>Profil Saya</Title>
      <div className="row g-4">
        <div className="col-xl-6">
          <form className="dashboard-bg-box" onSubmit={submit('profile')}>
            <h4 className="mb-3">Data Diri</h4>
            {[['name', 'Nama'], ['email', 'Email', 'email'], ['phone', 'No. HP']].map(([k, label, type]) => (
              <div className="mb-3" key={k}>
                <label className="form-label">{label}</label>
                <input type={type || 'text'} className="form-control" value={profile[k]} required={k !== 'phone'}
                  onChange={(e) => setProfile({ ...profile, [k]: e.target.value })} />
                <FieldError msg={errors[k]} />
              </div>
            ))}
            <button className="btn theme-bg-color text-white" disabled={busy === 'profile'}>Simpan Profil</button>
          </form>
        </div>
        <div className="col-xl-6">
          <form className="dashboard-bg-box" onSubmit={submit('password')}>
            <h4 className="mb-3">Ganti Password</h4>
            {[['current_password', 'Password saat ini'], ['password', 'Password baru (min. 8)'], ['password_confirmation', 'Ulangi password baru']].map(([k, label]) => (
              <div className="mb-3" key={k}>
                <label className="form-label">{label}</label>
                <input type="password" className="form-control" value={pw[k]} required onChange={(e) => setPw({ ...pw, [k]: e.target.value })} />
                <FieldError msg={errors[k]} />
              </div>
            ))}
            <button className="btn theme-bg-color text-white" disabled={busy === 'password'}>Ganti Password</button>
          </form>
        </div>
      </div>
    </div>
  )
}
