import { Link } from 'react-router-dom'
import { Box, Clock, CreditCard } from '../../components/icons'
import { useAuth } from '../../context/AuthContext'
import { useFetch } from '../../lib/useFetch'
import { rupiah } from '../../lib/format'
import { Loader } from '../../components/ui'
import { Title } from './AccountLayout'
import { OrderCard } from './Orders'

export default function Dashboard() {
  const { user } = useAuth()
  const stats = useFetch('/account/dashboard')
  const orders = useFetch('/orders')

  const boxes = [
    ['Total Pesanan', stats.data?.data.total_orders ?? '-', Box],
    ['Pesanan Berjalan', stats.data?.data.pending_orders ?? '-', Clock],
    ['Total Belanja (Lunas)', stats.data ? rupiah(stats.data.data.total_spent) : '-', CreditCard],
  ]

  return (
    <div className="dashboard-home">
      <Title>Dashboard Saya</Title>
      <div className="dashboard-user-name">
        <h6 className="text-content">Halo, <b className="text-title">{user.name}</b></h6>
        <p className="text-content">Di sini Anda bisa melihat ringkasan pesanan, mengatur alamat pengiriman, dan memperbarui profil.</p>
      </div>
      <div className="total-box">
        <div className="row g-sm-4 g-3">
          {boxes.map(([label, value, Icon]) => (
            <div className="col-xxl-4 col-lg-6 col-md-4 col-sm-6" key={label}>
              <div className="total-contain">
                <Icon className="ws-total-icon" />
                <div className="total-detail">
                  <h5>{label}</h5>
                  <h3>{value}</h3>
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>

      <div className="dashboard-title mt-4 d-flex justify-content-between align-items-center">
        <h3>Pesanan Terakhir</h3>
        <Link to="/account/orders" className="theme-color">Lihat semua</Link>
      </div>
      {orders.loading ? (
        <Loader />
      ) : orders.data?.data.length ? (
        <div className="order-contain">{orders.data.data.slice(0, 3).map((o) => <OrderCard key={o.order_number} order={o} />)}</div>
      ) : (
        <p className="text-content">Belum ada pesanan. <Link to="/shop" className="theme-color">Mulai belanja</Link></p>
      )}
    </div>
  )
}
