@extends('admin.layouts.app')

@php
    $typeLabel = \App\Models\Banner::TYPES[$type];
    $isMain = $type === 'main';
    $heading = ($banner->exists ? 'Edit Slide' : 'Tambah Slide').' — '.$typeLabel;
@endphp

@section('title', $heading)

@push('styles')
    <style>
        .banner-preview { border-radius: 8px; background: #f3f3f3 center / cover no-repeat; max-width: 100%; margin-bottom: 10px; }
        .banner-preview.main { width: 420px; aspect-ratio: 1155 / 670; }
        .banner-preview.promo { width: 220px; aspect-ratio: 1; }
        .form-hint { font-size: 13px; color: #8a8a8a; margin-top: 4px; }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-9 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $heading }}</h5></div>

                    <form method="POST" enctype="multipart/form-data" class="theme-form theme-form-2 mega-form"
                        action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store', $type) }}">
                        @csrf
                        @if ($banner->exists) @method('PUT') @endif

                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Gambar {{ $banner->exists ? '' : '*' }}</label>
                            <div class="col-sm-9">
                                <div class="banner-preview {{ $type }}" id="bannerPreview"
                                    style="{{ $banner->image ? "background-image:url('".$banner->imageUrl()."')" : 'display:none' }}"></div>
                                <input type="file" class="form-control form-choose" name="image" id="bannerImage" accept="image/jpeg,image/png,image/webp" @required(! $banner->exists)>
                                <div class="form-hint">Disarankan {{ \App\Models\Banner::IMAGE_SIZES[$type] }} Format JPG/PNG/WEBP, maks. 4 MB.</div>
                            </div>
                        </div>


                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">{{ $isMain ? 'Nama Slide *' : 'Judul *' }}</label>
                            <div class="col-sm-9">
                                <input class="form-control" name="title" value="{{ old('title', $banner->title) }}" required
                                    placeholder="{{ $isMain ? 'mis. Promo kacang Desember' : 'mis. PROMO' }}">
                                @if ($isMain)
                                    <div class="form-hint">Tidak ditampilkan di slider. Dipakai sebagai penanda di admin dan teks alternatif gambar. Main Slider hanya menampilkan gambar dan tombol, jadi tulis teks promosi langsung di gambarnya.</div>
                                @endif
                            </div>
                        </div>

                        @unless ($isMain)
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-3 mb-0">Sub Judul</label>
                                <div class="col-sm-9"><input class="form-control" name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}" placeholder="mis. Harga Spesial"></div>
                            </div>
                        @endunless

                        @unless ($isMain)
                            <div class="mb-4 row align-items-center">
                                <label class="form-label-title col-sm-3 mb-0">Deskripsi</label>
                                <div class="col-sm-9"><textarea class="form-control" name="description" rows="2" maxlength="500">{{ old('description', $banner->description) }}</textarea></div>
                            </div>
                        @endunless

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Tombol</label>
                            <div class="col-sm-4">
                                <input class="form-control" name="button_text" value="{{ old('button_text', $banner->button_text) }}" placeholder="Teks, mis. Belanja Sekarang">
                            </div>
                            <div class="col-sm-5">
                                <input class="form-control" name="link_url" value="{{ old('link_url', $banner->link_url) }}" placeholder="Link, mis. /shop?category=mede">
                            </div>
                            <div class="col-sm-9 offset-sm-3 form-hint">
                                Link halaman toko diawali <code>/</code>: <code>/shop</code>, <code>/shop?on_sale=1</code> (promo),
                                <code>/shop?featured=1</code> (unggulan), <code>/shop?category=slug-kategori</code>, <code>/product/slug-produk</code>.
                                Bisa juga URL lengkap <code>https://...</code>. Bila teks tombol kosong, seluruh slide menjadi link.
                                @if ($isMain) Di Main Slider tombol tampil di pojok kiri bawah gambar. @endif
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Warna Teks</label>
                            <div class="col-sm-9">
                                <select class="form-control" name="text_theme">
                                    @foreach (\App\Models\Banner::TEXT_THEMES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('text_theme', $banner->text_theme) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Periode Tayang</label>
                            <div class="col-sm-4"><input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $banner->starts_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-5"><input type="datetime-local" class="form-control" name="ends_at" value="{{ old('ends_at', $banner->ends_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-9 offset-sm-3 form-hint">Kosongkan bila slide selalu tayang.</div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Urutan</label>
                            <div class="col-sm-3"><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $banner->sort_order) }}"></div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>

                        <div class="text-end">
                            <a href="{{ route('admin.banners.index', $type) }}" class="btn btn-outline-secondary">Batal</a>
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
        // Pratinjau gambar sebelum disimpan
        document.getElementById('bannerImage').addEventListener('change', function () {
            const file = this.files[0];
            const box = document.getElementById('bannerPreview');
            if (!file) return;
            box.style.backgroundImage = 'url(' + URL.createObjectURL(file) + ')';
            box.style.display = 'block';
        });
    </script>
@endpush
