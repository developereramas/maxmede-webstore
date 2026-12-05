import { NavLink } from 'react-router-dom'

export default function MobileMenu() {
  const toggleCategories = () => window.dispatchEvent(new Event('ws:toggle-categories'))
  const cls = ({ isActive }) => (isActive ? 'active' : '')

  return (
    <div className="mobile-menu d-md-none d-block mobile-cart">
      <ul>
        <li><NavLink to="/" end className={cls}><i className="iconly-Home icli" /><span>Beranda</span></NavLink></li>
        <li className="mobile-category">
          <a href="#" onClick={(e) => { e.preventDefault(); toggleCategories() }}>
            <i className="iconly-Category icli js-link" /><span>Kategori</span>
          </a>
        </li>
        <li><NavLink to="/shop" className={cls}><i className="iconly-Search icli" /><span>Belanja</span></NavLink></li>
        <li><NavLink to="/wishlist" className={cls}><i className="iconly-Heart icli" /><span>Wishlist</span></NavLink></li>
        <li><NavLink to="/cart" className={cls}><i className="iconly-Bag-2 icli fly-cate" /><span>Keranjang</span></NavLink></li>
      </ul>
    </div>
  )
}
