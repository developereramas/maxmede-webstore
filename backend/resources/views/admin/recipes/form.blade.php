@extends('admin.layouts.app')

@php
    $heading = $recipe->exists ? 'Edit Video Resep' : 'Tambah Video Resep';
    $maxMb = intdiv(\App\Models\Recipe::MAX_VIDEO_KB, 1024);
@endphp

@section('title', $heading)

@push('styles')
    <style>
        .recipe-video-preview { width: 240px; max-width: 100%; aspect-ratio: 3 / 4; border-radius: 8px; background: #1d1c0c; object-fit: cover; margin-bottom: 10px; display: block; }
        .recipe-poster-preview { width: 150px; aspect-ratio: 3 / 4; border-radius: 8px; background: #f3f3f3 center / cover no-repeat; margin-bottom: 10px; }
        .form-hint { font-size: 13px; color: #8a8a8a; margin-top: 4px; }
        .form-hint.text-danger { color: #b5533c !important; }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-9 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $heading }}</h5></div>

                    <form method="POST" enctype="multipart/form-data" class="theme-form theme-form-2 mega-form" id="recipeForm"
                        action="{{ $recipe->exists ? route('admin.recipes.update', $recipe) : route('admin.recipes.store') }}">
                        @csrf
                        @if ($recipe->exists) @method('PUT') @endif

                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Video {{ $recipe->exists ? '' : '*' }}</label>
                            <div class="col-sm-9">
                                <video class="recipe-video-preview" id="videoPreview" controls muted playsinline preload="metadata"
                                    @if ($recipe->video) src="{{ $recipe->videoUrl() }}" @else style="display:none" @endif></video>
                                <input type="file" class="form-control form-choose" name="video" id="recipeVideo"
                                    accept="video/mp4,video/webm,video/quicktime" data-max-mb="{{ $maxMb }}" @required(! $recipe->exists)>
                                <div class="form-hint" id="videoHint">
                                    Format MP4 (disarankan), WEBM, atau MOV, maks. {{ $maxMb }} MB. Disarankan potret 3:4 atau persegi, durasi 15–60 detik.
                                    @if ($recipe->exists) Kosongkan bila tidak mengganti video. @endif
                                </div>
                            </div>
                        </div>

                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Gambar Sampul</label>
                            <div class="col-sm-9">
                                <div class="recipe-poster-preview" id="posterPreview"
                                    style="{{ $recipe->poster ? "background-image:url('".$recipe->posterUrl()."')" : 'display:none' }}"></div>
                                <input type="file" class="form-control form-choose" name="poster" id="recipePoster" accept="image/jpeg,image/png,image/webp">
                                <div class="form-hint">Opsional. Tampil sebelum video dimuat. JPG/PNG/WEBP, maks. 4 MB.</div>
                                @if ($recipe->poster)
                                    <label class="mt-2 small"><input type="checkbox" name="remove_poster" value="1"> Hapus gambar sampul</label>
                                @endif
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Judul Resep *</label>
                            <div class="col-sm-9"><input class="form-control" name="title" value="{{ old('title', $recipe->title) }}" required maxlength="255" placeholder="mis. Rendang Kacang Mede"></div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Deskripsi</label>
                            <div class="col-sm-9">
                                <textarea class="form-control" name="description" rows="3" maxlength="500" placeholder="Ringkasan bahan / cara membuat">{{ old('description', $recipe->description) }}</textarea>
                                <div class="form-hint">Tampil saat video ditonton penuh.</div>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Tombol</label>
                            <div class="col-sm-4"><input class="form-control" name="button_text" value="{{ old('button_text', $recipe->button_text) }}" maxlength="50" placeholder="Teks, mis. Beli Bahannya"></div>
                            <div class="col-sm-5"><input class="form-control" name="link_url" value="{{ old('link_url', $recipe->link_url) }}" placeholder="Link, mis. /shop?category=mede"></div>
                            <div class="col-sm-9 offset-sm-3 form-hint">
                                Opsional, tampil di bawah video saat ditonton. Link halaman toko diawali <code>/</code> (mis. <code>/product/slug-produk</code>) atau URL lengkap <code>https://...</code>.
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Urutan</label>
                            <div class="col-sm-3"><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $recipe->sort_order) }}"></div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $recipe->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>

                        <div class="text-end">
                            <a href="{{ route('admin.recipes.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block" id="recipeSubmit">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const input = document.getElementById('recipeVideo');
            const video = document.getElementById('videoPreview');
            const hint = document.getElementById('videoHint');
            const hintText = hint.innerHTML;
            const maxMb = Number(input.dataset.maxMb);

            // Pratinjau video & cek ukuran sebelum diunggah (file terlalu besar ditolak server tanpa pesan jelas)
            input.addEventListener('change', function () {
                const file = this.files[0];
                hint.classList.remove('text-danger');
                hint.innerHTML = hintText;
                if (!file) return;
                if (file.size > maxMb * 1024 * 1024) {
                    hint.classList.add('text-danger');
                    hint.textContent = 'Ukuran video ' + (file.size / 1048576).toFixed(1) + ' MB melebihi batas ' + maxMb + ' MB. Kompres video terlebih dahulu.';
                    this.value = '';
                    return;
                }
                video.src = URL.createObjectURL(file);
                video.style.display = 'block';
            });

            document.getElementById('recipePoster').addEventListener('change', function () {
                const file = this.files[0];
                const box = document.getElementById('posterPreview');
                if (!file) return;
                box.style.backgroundImage = 'url(' + URL.createObjectURL(file) + ')';
                box.style.display = 'block';
            });

            document.getElementById('recipeForm').addEventListener('submit', function () {
                const btn = document.getElementById('recipeSubmit');
                btn.disabled = true;
                btn.textContent = input.files.length ? 'Mengunggah video…' : 'Menyimpan…';
            });
        })();
    </script>
@endpush
