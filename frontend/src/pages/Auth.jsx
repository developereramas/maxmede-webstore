import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { useStore } from '../context/StoreContext'
import { useToast } from '../context/ToastContext'
import { asset } from '../lib/format'
import { Breadcrumb, FieldError } from '../components/ui'

function AuthLayout({ title, image, children }) {
  const { settings } = useStore()
  return (
    <>
      <Breadcrumb title={title} />
      <section className="log-in-section background-image-2 section-b-space">
        <div className="container-fluid-lg w-100">
          <div className="row">
            <div className="col-xxl-6 col-xl-5 col-lg-6 d-lg-block d-none ms-auto">
              <div className="image-contain"><img src={asset(`images/inner-page/${image}`)} className="img-fluid" alt="" /></div>
            </div>
            <div className="col-xxl-4 col-xl-5 col-lg-6 col-sm-8 mx-auto">
              <div className="log-in-box">
                <div className="log-in-title">
                  <h3>Selamat datang di {settings.store_name}</h3>
                  <h4>{title}</h4>
                </div>
                {children}
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  )
}

function Floating({ id, label, type = 'text', value, onChange, error, ...rest }) {
  return (
    <div className="col-12">
      <div className="form-floating theme-form-floating log-in-form">
        <input type={type} className={`form-control ${error ? 'is-invalid' : ''}`} id={id} placeholder={label} value={value} onChange={onChange} {...rest} />
        <label htmlFor={id}>{label}</label>
      </div>
      <FieldError msg={error} />
    </div>
  )
}

export function Login() {
  const { user, login } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()
  const from = location.state?.from || '/account'
  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to={from} replace />

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    try {
      const u = await login(form.email, form.password)
      toast(`Halo, ${u.name}!`)
      navigate(from, { replace: true })
    } catch (err) {
      setErrors(Object.keys(err.fieldErrors).length ? err.fieldErrors : { email: err.message })
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthLayout title="Masuk ke Akun Anda" image="log-in.png">
      <div className="input-box">
        <form className="row g-4" onSubmit={submit}>
          <Floating id="email" label="Email" type="email" value={form.email} error={errors.email} required autoFocus
            onChange={(e) => setForm({ ...form, email: e.target.value })} />
          <Floating id="password" label="Password" type="password" value={form.password} error={errors.password} required
            onChange={(e) => setForm({ ...form, password: e.target.value })} />
          <div className="col-12">
            <button className="btn btn-animation w-100 justify-content-center" type="submit" disabled={busy}>{busy ? 'Memproses...' : 'Masuk'}</button>
          </div>
        </form>
      </div>
      <div className="other-log-in"><h6 /></div>
      <div className="sign-up-box">
        <h4>Belum punya akun?</h4>
        <Link to="/register" state={location.state}>Daftar</Link>
      </div>
    </AuthLayout>
  )
}

export function Register() {
  const { user, register } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()
  const from = location.state?.from || '/account'
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '' })
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to={from} replace />

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    try {
      await register(form)
      toast('Akun berhasil dibuat. Selamat berbelanja!')
      navigate(from, { replace: true })
    } catch (err) {
      setErrors(Object.keys(err.fieldErrors).length ? err.fieldErrors : { email: err.message })
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthLayout title="Buat Akun Baru" image="sign-up.png">
      <div className="input-box">
        <form className="row g-4" onSubmit={submit}>
          <Floating id="name" label="Nama lengkap" value={form.name} onChange={set('name')} error={errors.name} required />
          <Floating id="email" label="Email" type="email" value={form.email} onChange={set('email')} error={errors.email} required />
          <Floating id="phone" label="No. HP (opsional)" value={form.phone} onChange={set('phone')} error={errors.phone} />
          <Floating id="password" label="Password (min. 8 karakter)" type="password" value={form.password} onChange={set('password')} error={errors.password} required minLength={8} />
          <Floating id="password_confirmation" label="Ulangi password" type="password" value={form.password_confirmation} onChange={set('password_confirmation')} required />
          <div className="col-12">
            <button className="btn btn-animation w-100" type="submit" disabled={busy}>{busy ? 'Memproses...' : 'Daftar'}</button>
          </div>
        </form>
      </div>
      <div className="other-log-in"><h6 /></div>
      <div className="sign-up-box">
        <h4>Sudah punya akun?</h4>
        <Link to="/login" state={location.state}>Masuk</Link>
      </div>
    </AuthLayout>
  )
}
