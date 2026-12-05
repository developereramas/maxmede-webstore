# Max Mede Webstore — Frontend

Toko online untuk pembeli, dibangun dengan **React 19 + Vite** memakai template **Fastkart** (`../template-fastkart/front-end`).
Frontend ini tidak punya database sendiri. Semua data (produk, keranjang, pesanan, akun) diambil dan dikelola
lewat REST API backend Laravel (`../backend`, database `dbmaxmede`).

## Fitur

- Beranda: banner, kategori, produk unggulan, produk promo, dan produk terbaru.
- Belanja:
  - Pencarian.
  - Filter kategori, brand, harga, promo, dan stok.
  - Urutan hasil, tampilan grid/list, dan halaman (pagination).
- Detail produk: galeri, jumlah beli, info produk, ulasan dengan rincian rating, form ulasan, dan produk terkait.
- Keranjang:
  - Isinya disimpan di browser.
  - Harga, pajak, ongkir, dan kupon dihitung ulang oleh backend (`/cart/quote`).
- Wishlist.
- Checkout:
  - Wajib login.
  - Pakai alamat tersimpan atau alamat baru.
  - Pembayaran Transfer Bank atau COD.
- Akun:
  - Dashboard dan riwayat pesanan.
  - Detail pesanan, termasuk riwayat status dan resi.
  - Batalkan pesanan.
  - Kelola alamat.
  - Ubah profil dan password.
- Login dan daftar memakai token Sanctum, yang disimpan di `localStorage` dengan key `ws_token`.

## Struktur

```
public/assets/      css, font, svg, gambar dari template Fastkart
src/lib/            api.js (klien API), format.js (rupiah, tanggal), useFetch, useQuote
src/context/        Store (settings/kategori), Auth, Cart, Wishlist, Toast
src/components/     Header, Footer, MobileMenu, ProductBox, ui (Breadcrumb, Rating, Pagination, ...)
src/pages/          Home, Shop, ProductDetail, Cart, Checkout, OrderSuccess, Auth, Misc, account/*
```

## Konfigurasi

| File | Variabel | Keterangan |
|---|---|---|
| `.env` | `VITE_API_URL` | URL API backend, mis. `http://localhost/eramas/maxmede/backend/public/api/v1` |
| `.env.production` | `VITE_BASE_PATH` | sub-folder tempat hasil build dibuka, mis. `/eramas/maxmede/frontend/dist/` |

Origin frontend harus terdaftar di `CORS_ALLOWED_ORIGINS` pada `.env` backend. Setelah mengubahnya, jalankan
`php artisan config:cache` di backend.

## Menjalankan

```bash
npm install
npm run dev      # http://localhost:5173
npm run build    # hasil di dist/
```

Hasil build bisa dibuka langsung lewat Apache XAMPP di `http://localhost/eramas/maxmede/frontend/dist/`.
File `public/.htaccess` ikut ter-copy ke `dist/` dan mengarahkan semua URL ke `index.html`, sehingga refresh di
halaman seperti `/shop` atau `/account/orders` tetap berfungsi. Kalau `dist/` dipindah ke folder lain,
ubah `VITE_BASE_PATH` lalu build ulang.

## Akun uji

Dari seeder backend:
- Admin panel: `admin@maxmede.test` / `password`.
- Customer: daftar akun baru lewat halaman **Daftar**.
- Kupon contoh: `HEMAT10`.
