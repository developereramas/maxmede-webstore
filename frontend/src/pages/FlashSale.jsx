import { Link } from 'react-router-dom'
import { useFetch } from '../lib/useFetch'
import { Loader } from '../components/ui'
import { FlashSaleGrid, FlashSaleHead } from '../components/FlashSale'
import { Zap } from '../components/icons'

/** Halaman /flash-sale: flash sale yang berlangsung (atau yang akan datang) beserta produknya. */
export default function FlashSalePage() {
  const { data, loading, error, reload } = useFetch('/flash-sale')
  const sale = data?.data

  return (
    <section className="section-b-space pt-4">
      <div className="container-fluid-lg">
        {loading && !data ? (
          <Loader />
        ) : error ? (
          <div className="text-center py-5 text-content">Gagal memuat flash sale. <button className="btn btn-link p-0" onClick={reload}>Coba lagi</button></div>
        ) : !sale ? (
          <div className="ws-flash-empty">
            <span className="ws-flash-bolt" aria-hidden="true"><Zap /></span>
            <h2>Belum ada flash sale</h2>
            <p>Nantikan flash sale berikutnya. Sementara itu, cek produk promo kami.</p>
            <Link to="/shop?on_sale=1" className="btn btn-animation mx-auto">Lihat Promo</Link>
          </div>
        ) : (
          <>
            <div className="ws-flash-banner">
              <FlashSaleHead sale={sale} serverTime={data.server_time} onEnd={reload} />
            </div>
            {!sale.is_live && (
              <p className="ws-flash-note">Harga flash sale berlaku saat flash sale dimulai. Simpan produk favorit Anda di wishlist!</p>
            )}
            {sale.products.length ? (
              <FlashSaleGrid products={sale.products} />
            ) : (
              <p className="text-center text-content py-5">Produk flash sale belum tersedia.</p>
            )}
          </>
        )}
      </div>
    </section>
  )
}
