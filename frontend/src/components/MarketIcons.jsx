import { asset } from '../lib/format'

/* Ikon marketplace Shopee & TikTok Shop (gambar dari public/assets/images/marketplace). */

export function ShopeeIcon({ className = '' }) {
  return <img src={asset('images/marketplace/shopee.png')} className={`ws-mk-icon shopee ${className}`} alt="" aria-hidden="true" />
}

export function TiktokIcon({ className = '' }) {
  return <img src={asset('images/marketplace/tiktok-shop.png')} className={`ws-mk-icon ${className}`} alt="" aria-hidden="true" />
}
