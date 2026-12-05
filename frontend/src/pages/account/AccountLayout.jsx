import { useState } from 'react'
import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { Home, LogOut, MapPin, ShoppingBag, User } from '../../components/icons'
import { useAuth } from '../../context/AuthContext'
import { asset } from '../../lib/format'
import { Breadcrumb } from '../../components/ui'

export function Title({ children }) {
  return (
    <div className="title">
      <h2>{children}</h2>
      <span className="title-leaf title-leaf-gray">
        <svg className="icon-width bg-gray"><use xlinkHref={asset('svg/leaf.svg') + '#leaf'} /></svg>
      </span>
    </div>
  )
}

export default function AccountLayout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false)

  const links = [
    ['/account', 'Dashboard', Home, true],
    ['/account/orders', 'Pesanan', ShoppingBag],
    ['/account/addresses', 'Alamat', MapPin],
    ['/account/profile', 'Profil', User],
  ]

  return (
    <>
      <Breadcrumb title="Akun Saya" />
      <section className="user-dashboard-section section-b-space">
        <div className="container-fluid-lg">
          <div className="row">
            <div className="col-xxl-3 col-lg-4">
              <div className={`dashboard-left-sidebar ${open ? 'show' : ''}`}>
                <div className="close-button d-flex d-lg-none">
                  <button className="close-sidebar" onClick={() => setOpen(false)}><i className="fa-solid fa-xmark" /></button>
                </div>
                <div className="profile-box">
                  <div className="cover-image"><img src={asset('images/inner-page/cover-img.jpg')} className="img-fluid" alt="" /></div>
                  <div className="profile-contain">
                    <div className="profile-image">
                      <div className="position-relative">
                        <div className="ws-avatar ws-avatar-lg">{user.name.charAt(0).toUpperCase()}</div>
                      </div>
                    </div>
                    <div className="profile-name">
                      <h3>{user.name}</h3>
                      <h6 className="text-content">{user.email}</h6>
                    </div>
                  </div>
                </div>
                <ul className="nav nav-pills user-nav-pills">
                  {links.map(([to, label, Icon, end]) => (
                    <li className="nav-item" key={to}>
                      <NavLink to={to} end={end} className="nav-link" onClick={() => setOpen(false)}><Icon /> {label}</NavLink>
                    </li>
                  ))}
                  <li className="nav-item">
                    <button className="nav-link" onClick={() => logout().then(() => navigate('/'))}><LogOut /> Keluar</button>
                  </li>
                </ul>
              </div>
            </div>
            <div className="col-xxl-9 col-lg-8">
              <button className="btn left-dashboard-show btn-animation btn-md fw-bold d-block mb-4 d-lg-none" onClick={() => setOpen(true)}>Tampilkan Menu</button>
              <div className="dashboard-right-sidebar">
                <Outlet />
              </div>
            </div>
          </div>
        </div>
      </section>
      <div className={`bg-overlay ${open ? 'show' : ''}`} onClick={() => setOpen(false)} />
    </>
  )
}
