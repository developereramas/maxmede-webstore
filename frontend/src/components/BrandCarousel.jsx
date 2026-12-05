import { Link } from 'react-router-dom'
import Carousel from './Carousel'

// Logo brand melebar (±4:1), jadi kartunya lebih lebar dari kartu kategori
const perViewFor = (w) => (w < 576 ? 2 : w < 992 ? 3 : w < 1400 ? 4 : 5)

export function BrandCard({ brand }) {
  return (
    <Link to={`/brands/${brand.slug}`} className="ws-brand-card" draggable={false}>
      <div className="ws-brand-logo">
        {brand.logo ? <img src={brand.logo} alt={brand.name} draggable={false} /> : <span>{brand.name}</span>}
      </div>
      <h5>{brand.name}</h5>
      <span className="text-content">{brand.products_count} produk</span>
    </Link>
  )
}

/** Carousel brand di beranda: berperilaku sama dengan carousel kategori. */
export default function BrandCarousel({ brands }) {
  return (
    <Carousel
      items={brands}
      perViewFor={perViewFor}
      interval={4500}
      label="Brand"
      className="ws-brand-wrap"
      alwaysSlide
      renderItem={(b) => <BrandCard brand={b} />}
    />
  )
}
