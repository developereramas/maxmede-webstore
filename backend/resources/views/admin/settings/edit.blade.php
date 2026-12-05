@extends('admin.layouts.app')

@section('title', 'Pengaturan Toko')

@section('content')
    @php $s = fn ($k, $d = null) => old($k, $settings[$k] ?? $d); @endphp
    <div class="row">
        <div class="col-sm-8 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>Pengaturan Toko</h5></div>
                    <form method="POST" action="{{ route('admin.settings.update') }}" class="theme-form theme-form-2 mega-form" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @foreach ([
                            ['store_name', 'Nama Toko *', 'text'],
                            ['store_tagline', 'Tagline', 'text'],
                            ['store_email', 'Email Toko', 'email'],
                            ['store_phone', 'Telepon', 'text'],
                            ['store_whatsapp', 'WhatsApp', 'text'],
                            ['currency', 'Mata Uang *', 'text'],
                            ['shipping_flat_rate', 'Ongkir Flat (Rp)', 'number'],
                            ['free_shipping_min', 'Gratis Ongkir Min. Belanja (Rp)', 'number'],
                        ] as [$key, $label, $type])
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">{{ $label }}</label>
                                <div class="col-sm-8"><input type="{{ $type }}" class="form-control" name="{{ $key }}" value="{{ $s($key, $key === 'currency' ? 'IDR' : null) }}" @if ($type === 'number') min="0" step="any" @endif></div>
                            </div>
                        @endforeach
                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-4 mb-0">Alamat Toko</label>
                            <div class="col-sm-8"><textarea class="form-control" name="store_address" rows="3">{{ $s('store_address') }}</textarea></div>
                        </div>
                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-4 mb-0">Google Maps</label>
                            <div class="col-sm-8">
                                <textarea class="form-control @error('store_map_embed') is-invalid @enderror" name="store_map_embed" id="mapEmbed" rows="3"
                                    placeholder='Tempel kode &lt;iframe src="https://www.google.com/maps/embed?pb=..."&gt; dari Google Maps'>{{ $s('store_map_embed') }}</textarea>
                                @error('store_map_embed') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text small">
                                    Ditampilkan di halaman Kontak webstore. Cara: buka lokasi toko di Google Maps → <strong>Bagikan</strong> → <strong>Sematkan peta</strong> → <strong>Salin HTML</strong>, lalu tempel di sini.
                                    Kosongkan untuk membuat peta otomatis dari Alamat Toko.
                                </div>
                                @php($mapUrl = \App\Http\Controllers\Admin\SettingController::mapEmbedUrl($s('store_map_embed')))
                                @if ($mapUrl && str_starts_with($mapUrl, 'https://'))
                                    <iframe src="{{ $mapUrl }}" class="mt-2 w-100 rounded border" style="height:220px" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Pratinjau peta"></iframe>
                                @endif
                            </div>
                        </div>
                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-4 mb-0">Rekening Pembayaran</label>
                            <div class="col-sm-8"><textarea class="form-control" name="bank_accounts" rows="3" placeholder="BCA 1234567890 a.n. ...">{{ $s('bank_accounts') }}</textarea></div>
                        </div>

                        {{-- ===== Tampilan share link (Open Graph) ===== --}}
                        <div class="border rounded p-3 mb-4" id="share-link">
                            <h5 class="mb-1">Tampilan Share Link</h5>
                            <p class="text-muted small mb-3">Judul, deskripsi &amp; gambar yang muncul saat link webstore dibagikan ke WhatsApp, Facebook, Telegram, dll.
                                Halaman produk otomatis memakai foto, nama, harga &amp; deskripsi singkat produk.</p>
                            <div class="mb-4 row">
                                <label class="form-label-title col-sm-4 mb-0">Deskripsi Beranda</label>
                                <div class="col-sm-8">
                                    <textarea class="form-control @error('seo_description') is-invalid @enderror" name="seo_description" rows="3" maxlength="300"
                                        placeholder="Belanja kacang mede, almond &amp; camilan sehat berkualitas di {{ $s('store_name', 'Max Mede') }}...">{{ old('seo_description', $s('seo_description')) }}</textarea>
                                    @error('seo_description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    <div class="form-text small">Maks. 300 karakter (yang tampil di WhatsApp ±2 baris). Kosongkan untuk teks otomatis.</div>
                                </div>
                            </div>
                            <div class="mb-2 row">
                                <label class="form-label-title col-sm-4 mb-0">Gambar Beranda</label>
                                <div class="col-sm-8">
                                    <input type="file" class="form-control @error('seo_image') is-invalid @enderror" name="seo_image" accept="image/jpeg,image/png,image/webp">
                                    @error('seo_image') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    <div class="form-text small">Disarankan 1200 &times; 630 px (JPG/PNG/WebP, maks. 4 MB). Kosong = memakai banner pertama yang tayang.</div>
                                    @if ($s('seo_image'))
                                        <div class="d-flex align-items-center gap-3 mt-2">
                                            <img src="{{ asset('storage/'.$s('seo_image')) }}" alt="Gambar share link" class="rounded border" style="height:80px">
                                            <label class="form-check-label small"><input type="checkbox" class="form-check-input me-1" name="seo_remove_image" value="1"> Hapus gambar</label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- ===== Pengiriman kurir (RajaOngkir) ===== --}}
                        <div class="shipping-settings">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h5 class="mb-0">Pengiriman Kurir (RajaOngkir)</h5>
                                <span class="badge {{ $shippingEnabled ? 'badge-light-success' : 'badge-light-warning' }}">
                                    {{ $shippingEnabled ? 'Aktif' : 'Belum aktif · memakai Ongkir Flat' }}
                                </span>
                            </div>
                            <p class="form-hint mb-4">
                                Pembeli memilih kurir dan melihat ongkos kirim asli saat checkout. Aktif bila API key, asal pengiriman, dan minimal satu kurir sudah diisi.
                                API key "Shipping Cost" didapat dari <a href="https://collaborator.komerce.id" target="_blank" rel="noopener">dashboard Komerce</a> &rarr; Developer &rarr; Api Key.
                            </p>

                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">API Key</label>
                                <div class="col-sm-8">
                                    <input type="password" class="form-control @error('rajaongkir_api_key') is-invalid @enderror" name="rajaongkir_api_key" autocomplete="new-password"
                                        placeholder="{{ $hasApiKey ? '•••••••• (tersimpan, isi untuk mengganti)' : 'Tempel API key RajaOngkir' }}">
                                    @error('rajaongkir_api_key') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    @if ($hasApiKey && ! empty($settings['rajaongkir_api_key']))
                                        <label class="form-hint d-inline-flex align-items-center gap-1 mt-1">
                                            <input type="checkbox" name="rajaongkir_remove_key" value="1"> Hapus API key tersimpan
                                        </label>
                                    @endif
                                </div>
                            </div>

                            <div class="mb-4 row">
                                <label class="form-label-title col-sm-4 mb-0">Asal Pengiriman</label>
                                <div class="col-sm-8">
                                    <input type="hidden" name="rajaongkir_origin_id" id="originId" value="{{ $s('rajaongkir_origin_id') }}">
                                    <input type="hidden" name="rajaongkir_origin_label" id="originLabel" value="{{ $s('rajaongkir_origin_label') }}">
                                    <div class="origin-picker">
                                        <input type="text" class="form-control" id="originSearch" autocomplete="off"
                                            placeholder="Ketik nama kecamatan / kelurahan gudang, mis. Pakulonan">
                                        <div class="origin-results" id="originResults" hidden></div>
                                    </div>
                                    <div class="form-hint" id="originCurrent">
                                        @if ($s('rajaongkir_origin_id'))
                                            Terpilih: <strong>{{ $s('rajaongkir_origin_label') }}</strong>
                                            <a href="#" id="originClear" class="text-danger ms-1">hapus</a>
                                        @else
                                            Belum dipilih. Simpan API key dulu, lalu cari lokasi gudang.
                                        @endif
                                    </div>
                                    @error('rajaongkir_origin_id') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-4 row">
                                <label class="form-label-title col-sm-4 mb-0">Kurir</label>
                                <div class="col-sm-8">
                                    <div class="courier-grid">
                                        @foreach ($couriers as $code => $name)
                                            <label class="courier-check">
                                                <input type="checkbox" name="rajaongkir_couriers[]" value="{{ $code }}"
                                                    @checked(in_array($code, old('rajaongkir_couriers', $activeCouriers)))>
                                                <span>{{ $name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Berat Default (gram)</label>
                                <div class="col-sm-8">
                                    <input type="number" min="1" class="form-control" name="shipping_default_weight" value="{{ $s('shipping_default_weight', 1000) }}">
                                    <div class="form-hint">Dipakai untuk produk yang beratnya belum diisi di menu Produk.</div>
                                </div>
                            </div>
                        </div>

                        {{-- ===== Notifikasi pesanan baru ===== --}}
                        <div class="shipping-settings" id="notifikasi">
                            <h5 class="mb-2">Notifikasi Pesanan Baru</h5>
                            <p class="form-hint mb-4">Saat pelanggan berhasil checkout: email konfirmasi dikirim ke pelanggan dan ringkasan pesanan dikirim ke grup WhatsApp toko.</p>

                            {{-- WhatsApp grup (Fonnte) --}}
                            <h6 class="notify-sub"><i class="ri-whatsapp-line"></i> WhatsApp Grup (Fonnte)</h6>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Aktif</label>
                                <div class="col-sm-8">
                                    <label class="switch"><input type="checkbox" name="notify_whatsapp_enabled" value="1" @checked(old('notify_whatsapp_enabled', $settings['notify_whatsapp_enabled'] ?? '1') == '1')><span class="switch-state"></span></label>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Token Fonnte</label>
                                <div class="col-sm-8">
                                    <input type="password" class="form-control @error('fonnte_token') is-invalid @enderror" name="fonnte_token" autocomplete="new-password"
                                        placeholder="{{ $hasFonnteToken ? '•••••••• (tersimpan, isi untuk mengganti)' : 'Token perangkat dari fonnte.com → Device' }}">
                                    @error('fonnte_token') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    @if ($hasFonnteToken && ! empty($settings['fonnte_token']))
                                        <label class="form-hint d-inline-flex align-items-center gap-1 mt-1"><input type="checkbox" name="fonnte_remove_token" value="1"> Hapus token tersimpan</label>
                                    @endif
                                </div>
                            </div>
                            <div class="mb-4 row">
                                <label class="form-label-title col-sm-4 mb-0">Grup WhatsApp</label>
                                <div class="col-sm-8">
                                    <input type="hidden" name="fonnte_group_name" id="waGroupName" value="{{ $s('fonnte_group_name') }}">
                                    <div class="d-flex gap-2">
                                        <select class="form-select" id="waGroupSelect" @disabled(! $hasFonnteToken)>
                                            <option value="">{{ $s('fonnte_group_id') ? ($s('fonnte_group_name') ?: $s('fonnte_group_id')) : '— Ambil daftar grup dulu —' }}</option>
                                        </select>
                                        <button type="button" class="btn btn-outline-secondary text-nowrap" id="waGroupLoad" @disabled(! $hasFonnteToken)>Ambil daftar grup</button>
                                    </div>
                                    <input type="text" class="form-control mt-2 @error('fonnte_group_id') is-invalid @enderror" name="fonnte_group_id" id="waGroupId"
                                        value="{{ $s('fonnte_group_id') }}" placeholder="ID grup, mis. 120363xxxxxxxx@g.us">
                                    @error('fonnte_group_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-hint" id="waGroupMsg">
                                        {{ $hasFonnteToken ? 'Pilih grup dari daftar, atau isi ID grup secara manual. Nomor WhatsApp perangkat Fonnte harus sudah menjadi anggota grup.' : 'Isi & simpan token Fonnte dulu untuk mengambil daftar grup.' }}
                                    </div>
                                    <button type="button" class="btn btn-sm btn-theme mt-2" data-test="{{ route('admin.settings.test-whatsapp') }}">Kirim pesan tes</button>
                                    <span class="form-hint ms-2 test-result"></span>
                                </div>
                            </div>

                            {{-- Email --}}
                            <h6 class="notify-sub"><i class="ri-mail-line"></i> Email ke Pelanggan</h6>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Aktif</label>
                                <div class="col-sm-8">
                                    <label class="switch"><input type="checkbox" name="notify_email_enabled" value="1" @checked(old('notify_email_enabled', $settings['notify_email_enabled'] ?? '1') == '1')><span class="switch-state"></span></label>
                                    @if ($mailer === 'log')
                                        <div class="form-hint text-warning">SMTP belum diatur: email saat ini hanya ditulis ke log server, belum benar-benar terkirim.</div>
                                    @endif
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">SMTP Host & Port</label>
                                <div class="col-sm-5"><input class="form-control" name="smtp_host" value="{{ $s('smtp_host') }}" placeholder="mis. smtp.gmail.com / mail.domain.com"></div>
                                <div class="col-sm-3"><input type="number" class="form-control" name="smtp_port" value="{{ $s('smtp_port', 587) }}" min="1" max="65535"></div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Enkripsi</label>
                                <div class="col-sm-8">
                                    <select class="form-select" name="smtp_encryption">
                                        @foreach ($encryptions as $k => $v)
                                            <option value="{{ $k }}" @selected($s('smtp_encryption', 'tls') === $k)>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Username & Password</label>
                                <div class="col-sm-4"><input class="form-control" name="smtp_username" value="{{ $s('smtp_username') }}" autocomplete="off" placeholder="Username / email"></div>
                                <div class="col-sm-4">
                                    <input type="password" class="form-control" name="smtp_password" autocomplete="new-password" placeholder="{{ $hasSmtpPassword ? '•••••••• (tersimpan)' : 'Password / app password' }}">
                                    @if ($hasSmtpPassword)
                                        <label class="form-hint d-inline-flex align-items-center gap-1 mt-1"><input type="checkbox" name="smtp_remove_password" value="1"> Hapus</label>
                                    @endif
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Pengirim</label>
                                <div class="col-sm-4"><input type="email" class="form-control @error('mail_from_address') is-invalid @enderror" name="mail_from_address" value="{{ $s('mail_from_address') }}" placeholder="Email pengirim (default: Email Toko)"></div>
                                <div class="col-sm-4"><input class="form-control" name="mail_from_name" value="{{ $s('mail_from_name') }}" placeholder="Nama pengirim (default: Nama Toko)"></div>
                            </div>
                            <div class="mb-4 row">
                                <div class="col-sm-8 offset-sm-4">
                                    <button type="button" class="btn btn-sm btn-theme" data-test="{{ route('admin.settings.test-email') }}">Kirim email tes ke {{ auth()->user()->email }}</button>
                                    <span class="form-hint ms-2 test-result"></span>
                                    <div class="form-hint">Simpan pengaturan dulu sebelum mengirim tes. Untuk Gmail gunakan <em>App Password</em>, port 587 TLS.</div>
                                </div>
                            </div>
                        </div>

                        {{-- ===== Accurate Online: stok produk ===== --}}
                        <div class="shipping-settings" id="accurate">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h5 class="mb-0">Integrasi Accurate Online (Stok)</h5>
                                <span class="badge {{ ($settings['accurate_sync_enabled'] ?? '0') === '1' && $accurateConfigured ? 'badge-light-success' : 'badge-light-warning' }}">
                                    {{ ($settings['accurate_sync_enabled'] ?? '0') === '1' && $accurateConfigured ? 'Aktif' : 'Belum aktif · stok diisi manual' }}
                                </span>
                            </div>
                            <p class="form-hint mb-4">
                                Stok produk diambil dari Accurate berdasarkan <strong>SKU = No. Barang Accurate</strong> di gudang yang dipilih.
                                Token & signature secret didapat di <a href="https://account.accurate.id/developer" target="_blank" rel="noopener">account.accurate.id/developer</a> &rarr; Aplikasi &rarr; API Token
                                (keduanya harus dari aplikasi & data usaha yang sama).
                            </p>

                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Aktifkan Sinkron Stok</label>
                                <div class="col-sm-8">
                                    <label class="switch"><input type="checkbox" name="accurate_sync_enabled" value="1" @checked(old('accurate_sync_enabled', $settings['accurate_sync_enabled'] ?? '0') == '1')><span class="switch-state"></span></label>
                                    <div class="form-hint">Saat aktif, stok di form produk tidak bisa diubah manual (mengikuti Accurate).</div>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">API Token</label>
                                <div class="col-sm-8">
                                    <input type="password" class="form-control @error('accurate_api_token') is-invalid @enderror" name="accurate_api_token" autocomplete="new-password"
                                        placeholder="{{ $hasAccurateToken ? '•••••••• (tersimpan, isi untuk mengganti)' : 'aat.xxxxx' }}">
                                    @error('accurate_api_token') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Signature Secret</label>
                                <div class="col-sm-8">
                                    <input type="password" class="form-control @error('accurate_signature_secret') is-invalid @enderror" name="accurate_signature_secret" autocomplete="new-password"
                                        placeholder="{{ $hasAccurateSecret ? '•••••••• (tersimpan, isi untuk mengganti)' : 'Signature secret aplikasi' }}">
                                    @error('accurate_signature_secret') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    @if ($hasAccurateToken || $hasAccurateSecret)
                                        <label class="form-hint d-inline-flex align-items-center gap-1 mt-1"><input type="checkbox" name="accurate_remove_credentials" value="1"> Hapus token & secret tersimpan</label>
                                    @endif
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Gudang</label>
                                <div class="col-sm-8">
                                    <input class="form-control" name="accurate_warehouse" value="{{ $s('accurate_warehouse', \App\Services\Accurate::DEFAULT_WAREHOUSE) }}">
                                    <div class="form-hint">Nama gudang persis seperti di Accurate.</div>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Sinkron Otomatis</label>
                                <div class="col-sm-8">
                                    <select class="form-select" name="accurate_sync_interval">
                                        @foreach ($accurateIntervals as $k => $v)
                                            <option value="{{ $k }}" @selected((string) $s('accurate_sync_interval', 15) === (string) $k)>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-hint">Butuh penjadwal Laravel berjalan (<code>php artisan schedule:work</code>, atau Task Scheduler yang menjalankan <code>php artisan schedule:run</code> tiap menit).</div>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-4 mb-0">Kurangi Pesanan Belum Dikirim</label>
                                <div class="col-sm-8">
                                    <label class="switch"><input type="checkbox" name="accurate_subtract_open_orders" value="1" @checked(old('accurate_subtract_open_orders', $settings['accurate_subtract_open_orders'] ?? '1') == '1')><span class="switch-state"></span></label>
                                    <div class="form-hint">Stok webstore = stok Accurate &minus; jumlah di pesanan webstore berstatus Menunggu / Diproses (belum dicatat keluar di Accurate), agar tidak terjual dua kali.</div>
                                </div>
                            </div>
                            <div class="mb-4 row">
                                <div class="col-sm-8 offset-sm-4">
                                    <button type="button" class="btn btn-sm btn-theme" data-test="{{ route('admin.settings.test-accurate') }}">Tes koneksi</button>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" form="accurateSyncForm" @disabled(! $accurateConfigured)>Sinkron stok sekarang</button>
                                    <span class="form-hint ms-2 test-result"></span>
                                    @if ($accurateLastSync)
                                        <div class="form-hint mt-2">
                                            Sinkron terakhir: {{ \Illuminate\Support\Carbon::parse($accurateLastSync['at'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                                            · {{ $accurateLastSync['updated'] }} produk diperbarui
                                            @if ($accurateLastSync['failed']) · <span class="text-danger">{{ $accurateLastSync['failed'] }} gagal</span> @endif
                                        </div>
                                        @foreach (array_slice($accurateLastSync['errors'] ?? [], 0, 5) as $err)
                                            <div class="form-hint text-danger">{{ $err }}</div>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="text-end"><button class="btn btn-theme d-inline-block">Simpan</button></div>
                    </form>
                    {{-- form terpisah: tidak boleh bersarang di form pengaturan (PUT) --}}
                    <form id="accurateSyncForm" method="POST" action="{{ route('admin.settings.sync-accurate') }}" class="d-none">@csrf</form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .shipping-settings { border-top: 1px dashed #ddd; padding-top: 24px; margin-top: 8px; }
        .form-hint { font-size: 13px; color: #8a8a8a; margin-top: 4px; }
        .origin-picker { position: relative; }
        .origin-results { position: absolute; z-index: 20; left: 0; right: 0; top: 100%; background: #fff; border: 1px solid #e3e3e3; border-radius: 6px; box-shadow: 0 8px 20px rgba(0,0,0,.08); max-height: 260px; overflow: auto; }
        .origin-results button { display: block; width: 100%; text-align: left; border: 0; background: none; padding: 9px 12px; font-size: 14px; }
        .origin-results button:hover, .origin-results button:focus { background: #f4f2e4; }
        .origin-results .msg { padding: 9px 12px; font-size: 13px; color: #8a8a8a; }
        .courier-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
        .courier-check { display: flex; align-items: center; gap: 8px; border: 1px solid #e3e3e3; border-radius: 6px; padding: 8px 10px; cursor: pointer; margin: 0; }
        .courier-check:has(input:checked) { border-color: #4b481d; background: #f4f2e4; }
        .notify-sub { font-size: 15px; color: #4b481d; margin: 8px 0 16px; display: flex; align-items: center; gap: 6px; }
        .notify-sub i { font-size: 18px; }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            const search = document.getElementById('originSearch');
            const box = document.getElementById('originResults');
            const id = document.getElementById('originId');
            const label = document.getElementById('originLabel');
            const current = document.getElementById('originCurrent');
            const url = @json(route('admin.settings.shipping-destinations'));
            let timer, ctrl;

            const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const show = (html) => { box.innerHTML = html; box.hidden = false; };
            const setCurrent = () => {
                current.innerHTML = id.value
                    ? 'Terpilih: <strong>' + esc(label.value) + '</strong> <a href="#" id="originClear" class="text-danger ms-1">hapus</a>'
                    : 'Belum dipilih.';
            };

            search.addEventListener('input', () => {
                clearTimeout(timer);
                const q = search.value.trim();
                if (q.length < 3) { box.hidden = true; return; }
                timer = setTimeout(async () => {
                    ctrl?.abort();
                    ctrl = new AbortController();
                    show('<div class="msg">Mencari...</div>');
                    try {
                        const r = await fetch(url + '?search=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, signal: ctrl.signal });
                        const json = await r.json();
                        if (!r.ok) return show('<div class="msg text-danger">' + esc(json.message || 'Gagal mencari lokasi.') + '</div>');
                        if (!json.data.length) return show('<div class="msg">Lokasi tidak ditemukan.</div>');
                        show(json.data.map((d) => '<button type="button" data-id="' + d.id + '" data-label="' + esc(d.label) + '">' + esc(d.label) + '</button>').join(''));
                    } catch (e) {
                        if (e.name !== 'AbortError') show('<div class="msg text-danger">Gagal mencari lokasi.</div>');
                    }
                }, 350);
            });

            box.addEventListener('click', (e) => {
                const b = e.target.closest('button[data-id]');
                if (!b) return;
                id.value = b.dataset.id;
                label.value = b.dataset.label;
                search.value = '';
                box.hidden = true;
                setCurrent();
            });

            current.addEventListener('click', (e) => {
                if (e.target.id !== 'originClear') return;
                e.preventDefault();
                id.value = '';
                label.value = '';
                setCurrent();
            });

            document.addEventListener('click', (e) => { if (!e.target.closest('.origin-picker')) box.hidden = true; });

            // ---- Notifikasi: grup WhatsApp & tombol tes ----
            const csrf = document.querySelector('input[name=_token]').value;
            const groupSelect = document.getElementById('waGroupSelect');
            const groupId = document.getElementById('waGroupId');
            const groupName = document.getElementById('waGroupName');
            const groupMsg = document.getElementById('waGroupMsg');
            const groupBtn = document.getElementById('waGroupLoad');
            const groupsUrl = @json(route('admin.settings.whatsapp-groups'));
            let refreshed = false;

            groupBtn?.addEventListener('click', async () => {
                groupBtn.disabled = true;
                groupMsg.textContent = 'Mengambil daftar grup...';
                try {
                    // klik kedua memperbarui daftar di server Fonnte (untuk grup yang baru dimasuki)
                    const r = await fetch(groupsUrl + (refreshed ? '?refresh=1' : ''), { headers: { Accept: 'application/json' } });
                    const json = await r.json();
                    if (!r.ok) throw new Error(json.message || 'Gagal mengambil grup.');
                    groupSelect.innerHTML = '<option value="">— Pilih grup —</option>' + json.data
                        .map((g) => '<option value="' + esc(g.id) + '"' + (g.id === groupId.value ? ' selected' : '') + '>' + esc(g.name) + '</option>').join('');
                    groupMsg.textContent = json.data.length + ' grup ditemukan. Grup tidak ada di daftar? Klik "Perbarui daftar grup".';
                } catch (e) {
                    groupMsg.innerHTML = '<span class="text-danger">' + esc(e.message) + '</span>';
                } finally {
                    refreshed = true;
                    groupBtn.textContent = 'Perbarui daftar grup';
                    groupBtn.disabled = false;
                }
            });
            groupSelect?.addEventListener('change', () => {
                if (!groupSelect.value) return;
                groupId.value = groupSelect.value;
                groupName.value = groupSelect.selectedOptions[0].textContent;
            });
            groupId.addEventListener('input', () => { groupName.value = ''; });

            document.querySelectorAll('[data-test]').forEach((btn) => btn.addEventListener('click', async () => {
                const out = btn.parentElement.querySelector('.test-result');
                btn.disabled = true;
                out.className = 'form-hint ms-2 test-result';
                out.textContent = 'Mengirim...';
                try {
                    const r = await fetch(btn.dataset.test, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
                    const json = await r.json();
                    out.textContent = json.message || (r.ok ? 'Terkirim.' : 'Gagal.');
                    out.classList.add(r.ok ? 'text-success' : 'text-danger');
                } catch (e) {
                    out.textContent = 'Gagal: ' + e.message;
                    out.classList.add('text-danger');
                } finally {
                    btn.disabled = false;
                }
            }));
            search.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
        })();
    </script>
@endpush
