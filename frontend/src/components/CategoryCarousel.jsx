import { Link } from 'react-router-dom'
import Carousel from './Carousel'

const perViewFor = (w) => (w < 768 ? 3 : 6) // smartphone 3, desktop 6

/** Carousel kategori: 6 kartu (desktop) / 3 kartu (smartphone), bergeser ke kiri tiap 4 detik. */
export default function CategoryCarousel({ categories }) {
  return (
    <Carousel
      items={categories}
      perViewFor={perViewFor}
      interval={4000}
      label="Kategori"
      renderItem={(c) => (
        <Link to={`/shop?category=${c.slug}`} className="ws-category-card" draggable={false}>
          <div className="ws-category-icon">
            {c.image ? <img src={c.image} alt="" draggable={false} /> : <i className="fa-solid fa-basket-shopping" />}
          </div>
          <h5>{c.name}</h5>
          <span className="text-content">{c.products_count} produk</span>
        </Link>
      )}
    />
  )
}
