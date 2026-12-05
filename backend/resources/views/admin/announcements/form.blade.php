@extends('admin.layouts.app')

@php($heading = $announcement->exists ? 'Edit Pesan Promosi' : 'Tambah Pesan Promosi')

@section('title', $heading)

@push('styles')
    <style>
        .form-hint { font-size: 13px; color: #8a8a8a; margin-top: 4px; }
        .promo-preview { background: #4b481d; color: #fff; border-radius: 6px; padding: 10px 16px; font-size: 14px; }
        .promo-preview strong { margin-right: 4px; }
        .promo-preview .promo-cta { color: #e8c46a; font-weight: 600; margin-left: 6px; white-space: nowrap; }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-9 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $heading }}</h5></div>

                    <div class="mb-4">
                        <div class="form-label-title mb-2">Pratinjau di header webstore</div>
                        <div class="promo-preview" id="promoPreview">
                            <strong data-p="highlight"></strong><span data-p="message"></span><span class="promo-cta" data-p="cta"></span>
                        </div>
                    </div>

                    <form method="POST" class="theme-form theme-form-2 mega-form" id="promoForm"
                        action="{{ $announcement->exists ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}">
                        @csrf
                        @if ($announcement->exists) @method('PUT') @endif

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Teks Tebal</label>
                            <div class="col-sm-9">
                                <input class="form-control @error('highlight') is-invalid @enderror" name="highlight" maxlength="100" value="{{ old('highlight', $announcement->highlight) }}" placeholder="mis. Promo 12.12!">
                                @error('highlight') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                <div class="form-hint">Opsional. Ditampilkan tebal di depan pesan.</div>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Pesan *</label>
                            <div class="col-sm-9">
                                <input class="form-control @error('message') is-invalid @enderror" name="message" maxlength="255" required value="{{ old('message', $announcement->message) }}" placeholder="mis. Diskon s/d 50% semua kacang mede">
                                @error('message') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                <div class="form-hint">Usahakan singkat (±70 karakter) agar muat satu baris.</div>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Link Tujuan</label>
                            <div class="col-sm-5">
                                <input class="form-control @error('link_url') is-invalid @enderror" name="link_url" maxlength="255" value="{{ old('link_url', $announcement->link_url) }}" placeholder="mis. /shop?on_sale=1">
                            </div>
                            <div class="col-sm-4">
                                <input class="form-control" name="link_text" maxlength="50" value="{{ old('link_text', $announcement->link_text) }}" placeholder="Teks ajakan, mis. Belanja sekarang">
                            </div>
                            <div class="col-sm-9 offset-sm-3">
                                @error('link_url') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                <div class="form-hint">
                                    Halaman toko diawali <code>/</code>: <code>/shop</code>, <code>/shop?on_sale=1</code> (promo), <code>/flash-sale</code>,
                                    <code>/shop?category=slug-kategori</code>, <code>/brands/slug-brand</code>, <code>/product/slug-produk</code>.
                                    Bisa juga URL lengkap <code>https://...</code> (dibuka di tab baru). Kosongkan bila pesan tidak perlu diklik.
                                </div>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Periode Tayang</label>
                            <div class="col-sm-4"><input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $announcement->starts_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-5"><input type="datetime-local" class="form-control @error('ends_at') is-invalid @enderror" name="ends_at" value="{{ old('ends_at', $announcement->ends_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-9 offset-sm-3">
                                @error('ends_at') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                <div class="form-hint">Kosongkan bila pesan selalu tayang.</div>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Urutan</label>
                            <div class="col-sm-3"><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $announcement->sort_order) }}"></div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $announcement->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>

                        <div class="text-end">
                            <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Pratinjau langsung saat mengetik
        (function () {
            const form = document.getElementById('promoForm');
            const box = document.getElementById('promoPreview');
            const set = (key, text) => { box.querySelector('[data-p="' + key + '"]').textContent = text; };
            function render() {
                const v = (n) => form.elements[n].value.trim();
                set('highlight', v('highlight'));
                set('message', v('message') || 'Isi pesan promosi...');
                set('cta', v('link_url') && v('link_text') ? v('link_text') + ' →' : '');
            }
            form.addEventListener('input', render);
            render();
        })();
    </script>
@endpush
