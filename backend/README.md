# Max Mede Webstore — Backend

Backend toko online berbasis **Laravel 13** dengan tampilan admin dari template **Fastkart** (`../template-fastkart/back-end`).

## Database

- Nama database: `dbmaxmede` (MariaDB/MySQL)
- Semua tabel memakai awalan **`ws_`**, diatur lewat `DB_PREFIX=ws_` di `.env` (lihat `config/database.php`).
  Di kode, nama tabel ditulis tanpa awalan (`products`), dan Laravel menambahkan `ws_` otomatis.

| Tabel | Isi |
|---|---|
| `ws_users` | admin, staff, customer (kolom `role`) |
| `ws_addresses` | alamat customer |
| `ws_categories` | kategori (bisa punya induk) |
| `ws_brands` | brand |
| `ws_taxes` | pajak (mis. PPN 11%) |
| `ws_products`, `ws_product_images` | produk dan galeri |
| `ws_coupons` | kupon diskon |
| `ws_orders`, `ws_order_items`, `ws_order_histories` | pesanan, item, riwayat status |
| `ws_reviews` | ulasan produk |
| `ws_settings` | pengaturan toko (key-value) |
| `ws_banners` | slide beranda: `main` = Main Slider, `promo` = Special Promotion |
| `ws_flash_sales`, `ws_flash_sale_items` | flash sale & produknya (harga flash, kuota, terjual) |
| `ws_recipes` | video resep (menu Receipt), tampil di posisi Special Promotion |
| `ws_sessions`, `ws_cache*`, `ws_jobs*`, `ws_migrations`, `ws_password_reset_tokens` | tabel sistem Laravel |

## Setup

```bash
composer install
cp .env.example .env   # lalu isi DB_DATABASE=dbmaxmede, DB_PREFIX=ws_
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

PHP butuh ekstensi `intl`, `pdo_mysql`, `gd`, `fileinfo`.

> **Penting (Apache/XAMPP di Windows):** setiap kali mengubah `.env` atau file di `config/`, jalankan
> `php artisan config:cache`. Tanpa cache, Apache (PHP thread-safe) kadang gagal membaca `.env` saat
> ada request bersamaan. Akibatnya API sesekali error 500 karena jatuh ke koneksi default (sqlite).

## Banner Slider (beranda)

Menu **Banner Slider** di admin bisa dibuka oleh admin dan staff. Isinya dua submenu:
- **Main Slider**: slide besar di kiri beranda, berganti tiap 5 detik. Gambar disarankan 1155 × 670 px.
- **Special Promotion**: slide promo di kanan beranda, berganti tiap 4 detik. Gambar disarankan 415 × 415 px.

Pengaturan per slide:
- **Konten:** gambar, judul, teks dan link tombol, warna teks (gelap atau putih).
- **Penayangan:** urutan, periode tayang, dan status aktif.
- **Main Slider:** hanya gambar dan tombol (pojok kiri bawah). Judul dipakai sebagai nama slide dan tidak ditampilkan.
- **Khusus Special Promotion:** sub judul dan deskripsi.

Slide yang nonaktif atau di luar periode tayang tidak dikirim ke frontend. Slide awal dibuat oleh
`php artisan db:seed --class=BannerSeeder`, dan hanya dijalankan bila tabel masih kosong.

## Flash Sale

Menu **Flash Sale** di admin (admin dan staff): judul, deskripsi, periode mulai–selesai, status aktif,
dan daftar produk dengan **harga flash sale** dan **kuota** (opsional).

- Selama periode berlangsung, harga flash sale dipakai di katalog, keranjang, dan checkout (dihitung di server).
- Kuota: harga flash sale berlaku sampai kuota terjual. Checkout melebihi sisa kuota ditolak; bila kuota habis,
  produk kembali ke harga biasa. Kuota dikembalikan bila pesanan dibatalkan (customer atau admin).
- Validasi: harga flash sale harus lebih murah dari harga jual; satu produk tidak boleh ada di dua flash sale
  aktif yang periodenya bertabrakan.
- Frontend: tombol petir di header membuka halaman `/flash-sale` (titik kuning = sedang berlangsung);
  beranda menampilkan bagian flash sale dengan hitung mundur. Flash sale yang belum mulai tampil dengan "Dimulai dalam".

## Receipt (video resep)

Menu **Receipt** di admin (admin dan staff) untuk mengunggah video resep. Video tampil di beranda pada
**posisi Special Promotion**: bila ada minimal satu video aktif, slider video resep menggantikan slide
Special Promotion. Bila tidak ada, slide Special Promotion yang tampil.

- **Video:** MP4 (H.264, disarankan), WEBM, atau MOV, maks. 38 MB. Disarankan potret 3:4 atau persegi.
  Batas ini mengikuti `upload_max_filesize`/`post_max_size` = 40M di php.ini. Untuk menaikkan batas,
  ubah php.ini dan konstanta `Recipe::MAX_VIDEO_KB`.
- **Lainnya:** gambar sampul (opsional), judul, deskripsi, tombol + link (opsional), urutan, dan status aktif.
- **Di frontend:** pratinjau video tanpa suara berputar otomatis di slide aktif, berganti tiap 8 detik.
  Klik video untuk menonton penuh dengan suara, deskripsi, dan tombol.
- File disimpan di `storage/app/public/recipes/videos` dan `recipes/posters`.

## Kurir Pengiriman (RajaOngkir)

Pembeli memilih kurir dan melihat ongkos kirim asli saat checkout, memakai **RajaOngkir API V2 (Komerce)** `https://rajaongkir.komerce.id/api/v1`.

1. Ambil API key **Shipping Cost** di dashboard Komerce → Developer → Api Key.
2. Admin → **Pengaturan Toko** → *Pengiriman Kurir*: isi API key, simpan, lalu cari & pilih **Asal Pengiriman** (kecamatan gudang), centang kurir, atur berat default.
   API key disimpan terenkripsi (atau isi `RAJAONGKIR_API_KEY` di `.env`).
3. Isi **berat (gram)** setiap produk; produk tanpa berat memakai berat default.

Selama belum lengkap, toko tetap memakai **Ongkir Flat**. Aturan *Gratis Ongkir Min. Belanja* juga berlaku untuk tarif kurir.
Alamat pembeli menyimpan ID kecamatan tujuan (`addresses.destination_id`). Ongkir selalu dihitung ulang di server saat checkout.
Hasil pencarian tujuan di-cache 1 hari, tarif 30 menit, agar kuota API hemat.

## Jenis Voucher

Menu **Kupon** punya 3 jenis voucher (`coupons.scope`):

| Jenis | Cara hitung |
|---|---|
| Potongan Harga Produk (`product`) | Persen dari subtotal produk terpilih, atau nominal **per unit**. Kosongkan pilihan produk = semua produk. Tidak berlaku untuk baris flash sale. |
| Potongan Total Transaksi (`order`) | Persen / nominal dari subtotal belanja. |
| Potongan Ongkos Kirim (`shipping`) | Persen / nominal dari ongkir kurir terpilih, maks. sebesar ongkirnya. |

Min. belanja, maks. diskon, batas pemakaian dan periode berlaku untuk semua jenis. Potongan ongkir disimpan di `orders.shipping_discount`.

## Notifikasi Pesanan Baru

Setiap checkout berhasil, **setelah respons dikirim ke pembeli** (checkout tetap cepat):

- **Email ke pelanggan** (`App\Mail\OrderPlaced`, tampilan `resources/views/emails/order-placed.blade.php`): rincian produk, diskon, ongkir & kurir, total, rekening transfer, tombol "Lihat Pesanan Saya".
- **WhatsApp ke grup toko** via [Fonnte](https://docs.fonnte.com) (`App\Services\Fonnte`, `POST https://api.fonnte.com/send` dengan `target` = ID grup `...@g.us`).

Atur di admin → **Pengaturan Toko** → *Notifikasi Pesanan Baru*:

1. **WhatsApp**: tempel token perangkat Fonnte, Simpan, klik **Ambil daftar grup** lalu pilih grup (nomor perangkat harus sudah jadi anggota grup; klik *Perbarui daftar grup* bila grup baru belum muncul), Simpan, lalu **Kirim pesan tes**.
2. **Email**: isi SMTP (host, port, enkripsi, username, password / app password, pengirim), Simpan, lalu **Kirim email tes**. Tanpa SMTP dipakai `MAIL_*` di `.env` (default `log`: email hanya ditulis ke `storage/logs/laravel.log`).

Token Fonnte & password SMTP disimpan terenkripsi (alternatif `.env`: `FONNTE_TOKEN`). Link di email memakai `FRONTEND_URL`.
Kegagalan kirim tidak membatalkan pesanan, hanya dicatat di log. Masing-masing kanal bisa dimatikan.

## Stok dari Accurate Online

Stok produk diambil dari Accurate Online: **SKU produk = No. Barang Accurate**, di gudang **Gudang Ecommerce** (bisa diganti).

1. Admin → **Pengaturan Toko** → *Integrasi Accurate Online*: isi **API Token** dan **Signature Secret** (dari account.accurate.id/developer → Aplikasi → API Token, keduanya dari aplikasi yang sama), nama gudang, interval, lalu nyalakan *Aktifkan Sinkron Stok* dan Simpan.
2. Klik **Tes koneksi** (menampilkan nama data usaha, cek gudang, contoh stok) lalu **Sinkron stok sekarang**.

- Rumus: `stok webstore = stok tersedia Accurate − qty pesanan webstore berstatus Menunggu/Diproses` (opsi *Kurangi Pesanan Belum Dikirim*, karena pesanan itu biasanya belum dicatat keluar di Accurate).
- Selama sinkron aktif, isian stok di form produk dikunci. Produk baru / SKU yang diubah langsung disinkron.
- SKU yang tidak ada di Accurate ditandai di Daftar Produk dan stok lamanya dipertahankan.
- Kredensial disimpan terenkripsi (alternatif `.env`: `ACCURATE_API_TOKEN`, `ACCURATE_SIGNATURE_SECRET`).
- Manual: `php artisan accurate:sync-stock`. Otomatis: jalankan penjadwal Laravel, `php artisan schedule:work`, atau Windows Task Scheduler / cron yang menjalankan `php artisan schedule:run` tiap menit.

## Tes otomatis

```bash
php artisan config:clear   # wajib: tanpa ini tes memakai config cache (database dbmaxmede!)
php artisan test
php artisan config:cache   # kembalikan cache untuk Apache
```
Tes memakai database SQLite di memori, jadi data `dbmaxmede` tidak tersentuh.

## Akses

- Admin: `http://localhost/eramas/maxmede/backend/public/admin`
- Akun hasil seeder: `admin@maxmede.test` / `password` (admin), `staff@maxmede.test` / `password` (staff). **Ganti password ini sebelum dipakai sungguhan.**

Hak akses:
- **Admin** bisa membuka semua menu.
- **Staff** bisa membuka Dashboard, Produk, Kategori, Brand, Pesanan, Ulasan, dan Profil.
- **Customer** tidak bisa login ke backend.

## REST API untuk frontend (`/api/v1`)

Frontend React (`../frontend`) mengambil dan mengelola semua datanya lewat API ini.
- Customer login dengan token **Laravel Sanctum** (`Authorization: Bearer <token>`).
- Origin yang diizinkan diatur di `CORS_ALLOWED_ORIGINS`.
- Rate limit: 300 request/menit per user atau IP, dan 10/menit untuk login/daftar.

**Publik**

| Endpoint | Keterangan |
|---|---|
| `GET /settings` | info toko (nama, kontak, ongkir, batas gratis ongkir) |
| `GET /banners` | slide beranda yang sedang tayang: `main` (Main Slider) dan `promo` (Special Promotion) |
| `GET /flash-sale` | flash sale yang berlangsung (atau terdekat akan dimulai) + produknya, `server_time` untuk hitung mundur |
| `GET /recipes` | video resep aktif (urut), untuk slider di posisi Special Promotion |
| `GET /categories` | kategori aktif, sub-kategori, jumlah produk |
| `GET /brands` | brand aktif dan jumlah produk |
| `GET /products` | filter: `q`, `category` (slug, pisahkan koma), `brand`, `featured`, `on_sale`, `in_stock`, `min_price`, `max_price`. `sort`: `latest`, `price_asc`, `price_desc`, `name_asc`, `name_desc`, `rating`. Juga `page`, `per_page` |
| `GET /products/{slug}` | detail, galeri, ulasan, rincian rating, produk terkait |
| `POST /cart/quote` | hitung keranjang `{items:[{product_id,quantity,flash}], coupon_code, shipping:{destination_id,courier,service}}` → subtotal, diskon, pajak, ongkir, potongan ongkir, total |
| `GET /shipping/destinations?search=` 🔒 | cari kecamatan / kelurahan tujuan (RajaOngkir) |
| `POST /shipping/rates` 🔒 | layanan kurir + ongkir `{destination_id, items}` (berat dihitung dari produk) |
| `POST /auth/register`, `POST /auth/login` | menghasilkan `token` dan `user` |

**Perlu login (Bearer token)**

| Endpoint | Keterangan |
|---|---|
| `GET /auth/me`, `POST /auth/logout` | user aktif / hapus token |
| `GET /account/dashboard` | ringkasan pesanan |
| `PUT /account/profile`, `PUT /account/password` | ubah profil / password |
| `GET/POST /account/addresses`, `PUT/DELETE /account/addresses/{id}` | alamat pengiriman |
| `GET /orders`, `GET /orders/{nomor}` | riwayat dan detail pesanan |
| `POST /orders` | checkout. Mengurangi stok dan memakai kupon. `payment_method`: `Transfer Bank` atau `COD` |
| `POST /orders/{nomor}/cancel` | batalkan pesanan yang masih *pending* dan belum dibayar. Stok dan kuota kupon dikembalikan |
| `POST /products/{slug}/reviews` | kirim ulasan. Tampil setelah disetujui admin |
