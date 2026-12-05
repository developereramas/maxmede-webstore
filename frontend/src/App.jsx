import { useEffect } from 'react'
import { Outlet, Route, Routes, useLocation } from 'react-router-dom'
import Header from './components/Header'
import Footer from './components/Footer'
import MobileMenu from './components/MobileMenu'
import RequireAuth from './components/RequireAuth'
import WhatsAppChat from './components/WhatsAppChat'
import PromoPopup from './components/PromoPopup'
import Home from './pages/Home'
import Shop from './pages/Shop'
import FlashSalePage from './pages/FlashSale'
import BrandPage, { BrandList } from './pages/Brands'
import ProductDetail from './pages/ProductDetail'
import Cart from './pages/Cart'
import Checkout from './pages/Checkout'
import OrderSuccess from './pages/OrderSuccess'
import { Login, Register } from './pages/Auth'
import AccountLayout from './pages/account/AccountLayout'
import Dashboard from './pages/account/Dashboard'
import Orders, { OrderDetail } from './pages/account/Orders'
import Addresses from './pages/account/Addresses'
import Profile from './pages/account/Profile'
import { Contact, NotFound, Wishlist } from './pages/Misc'

function Layout() {
  const { pathname } = useLocation()
  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  return (
    <>
      <Header />
      <MobileMenu />
      <main><Outlet /></main>
      <Footer />
      <button className="theme-option ws-tap-top" onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })} aria-label="Ke atas">
        <i className="fa-solid fa-angles-up" />
      </button>
      <WhatsAppChat />
      <PromoPopup />
    </>
  )
}

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="shop" element={<Shop />} />
        <Route path="flash-sale" element={<FlashSalePage />} />
        <Route path="brands" element={<BrandList />} />
        <Route path="brands/:slug" element={<BrandPage />} />
        <Route path="product/:slug" element={<ProductDetail />} />
        <Route path="cart" element={<Cart />} />
        <Route path="wishlist" element={<Wishlist />} />
        <Route path="contact" element={<Contact />} />
        <Route path="login" element={<Login />} />
        <Route path="register" element={<Register />} />
        <Route path="checkout" element={<RequireAuth><Checkout /></RequireAuth>} />
        <Route path="order-success/:number" element={<RequireAuth><OrderSuccess /></RequireAuth>} />
        <Route path="account" element={<RequireAuth><AccountLayout /></RequireAuth>}>
          <Route index element={<Dashboard />} />
          <Route path="orders" element={<Orders />} />
          <Route path="orders/:number" element={<OrderDetail />} />
          <Route path="addresses" element={<Addresses />} />
          <Route path="profile" element={<Profile />} />
        </Route>
        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}
