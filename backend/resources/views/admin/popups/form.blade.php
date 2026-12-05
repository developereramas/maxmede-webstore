@extends('admin.layouts.app')

@php
    use App\Models\PromoPopup;
    $heading = $popup->exists ? 'Edit Popup Promosi' : 'Tambah Popup Promosi';
    $type = old('media_type', $popup->media_type);
    $videoMb = intdiv(PromoPopup::MAX_VIDEO_KB, 1024);
    $musicMb = intdiv(PromoPopup::MAX_MUSIC_KB, 1024);
    $imageMb = intdiv(PromoPopup::MAX_IMAGE_KB, 1024);
@endphp

@section('title', $heading)

@push('styles')
    <style>
        .popup-preview { max-width: 260px; width: 100%; border-radius: 8px; background: #1d1c0c; display: block; margin-bottom: 10px; }
        .form-hint { font-size: 13px; color: #8a8a8a; margin-top: 4px; }
        .form-hint.text-danger { color: #b5533c !important; }
        .media-switch { display: inline-flex; border: 1px solid #d9d7c3; border-radius: 8px; overflow: hidden; }
        .media-switch label { margin: 0; padding: 8px 18px; cursor: pointer; font-weight: 600; color: #4b481d; }
        .media-switch input { display: none; }
        .media-switch input:checked + span { color: #fff; }
        .media-switch label:has(input:checked) { background: #4b481d; color: #fff; }
        .effect-preview { position: relative; height: 220px; border-radius: 10px; overflow: hidden; background: #2c2b1a; }
        .effect-preview canvas { position: absolute; inset: 0; width: 100%; height: 100%; }
        .effect-preview-box { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); width: 110px; height: 140px; border-radius: 10px; background: #f7f6ef; display: flex; align-items: center; justify-content: center; color: #4b481d; font-weight: 700; box-shadow: 0 10px 30px rgba(0,0,0,.4); }
        .effect-preview-empty { position: absolute; left: 12px; bottom: 10px; color: rgba(255,255,255,.6); font-size: 12px; display: none; }
        .effect-preview.is-none .effect-preview-empty { display: block; }
        .popup-section { font-weight: 700; color: #4b481d; border-bottom: 1px solid #eee; padding-bottom: 6px; margin: 8px 0 18px; }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-9 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $heading }}</h5></div>

                    <form method="POST" enctype="multipart/form-data" class="theme-form theme-form-2 mega-form" id="popupForm"
                        action="{{ $popup->exists ? route('admin.popups.update', $popup) : route('admin.popups.store') }}">
                        @csrf
                        @if ($popup->exists) @method('PUT') @endif

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Judul *</label>
                            <div class="col-sm-9">
                                <input class="form-control" name="title" value="{{ old('title', $popup->title) }}" required maxlength="255" placeholder="mis. Promo 12.12 Diskon 30%">
                                <label class="mt-2 small"><input type="checkbox" name="show_title" value="1" @checked(old('show_title', $popup->show_title))> Tampilkan judul di popup</label>
                            </div>
                        </div>

                        <div class="popup-section">Media</div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Jenis Media *</label>
                            <div class="col-sm-9">
                                <div class="media-switch">
                                    <label><input type="radio" name="media_type" value="image" @checked($type !== 'video')> Gambar</label>
                                    <label><input type="radio" name="media_type" value="video" @checked($type === 'video')> Video</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4 row" data-media="image">
                            <label class="form-label-title col-sm-3 mb-0">Gambar {{ $popup->image ? '' : '*' }}</label>
                            <div class="col-sm-9">
                                <img class="popup-preview" id="imagePreview" alt="" @if ($popup->image) src="{{ $popup->fileUrl('image') }}" @else style="display:none" @endif>
                                <input type="file" class="form-control form-choose" name="image" id="popupImage" accept="image/jpeg,image/png,image/webp,image/gif" data-max-mb="{{ $imageMb }}">
                                <div class="form-hint">JPG/PNG/WEBP/GIF, maks. {{ $imageMb }} MB. Disarankan persegi (1080×1080) atau potret 4:5 (1080×1350). @if ($popup->image) Kosongkan bila tidak mengganti. @endif</div>
                            </div>
                        </div>

                        <div class="mb-4 row" data-media="video">
                            <label class="form-label-title col-sm-3 mb-0">Video {{ $popup->video ? '' : '*' }}</label>
                            <div class="col-sm-9">
                                <video class="popup-preview" id="videoPreview" controls muted playsinline preload="metadata"
                                    @if ($popup->video) src="{{ $popup->fileUrl('video') }}" @else style="display:none" @endif></video>
                                <input type="file" class="form-control form-choose" name="video" id="popupVideo" accept="video/mp4,video/webm,video/quicktime" data-max-mb="{{ $videoMb }}">
                                <div class="form-hint">MP4 (H.264, disarankan), WEBM, atau MOV, maks. {{ $videoMb }} MB. Video diputar otomatis berulang. @if ($popup->video) Kosongkan bila tidak mengganti. @endif</div>
                            </div>
                        </div>

                        <div class="mb-4 row" data-media="video">
                            <label class="form-label-title col-sm-3 mb-0">Gambar Sampul</label>
                            <div class="col-sm-9">
                                <img class="popup-preview" id="posterPreview" alt="" style="max-width:160px;{{ $popup->poster ? '' : 'display:none' }}" @if ($popup->poster) src="{{ $popup->fileUrl('poster') }}" @endif>
                                <input type="file" class="form-control form-choose" name="poster" id="popupPoster" accept="image/jpeg,image/png,image/webp" data-max-mb="{{ $imageMb }}">
                                <div class="form-hint">Opsional. Tampil selagi video dimuat.</div>
                                @if ($popup->poster) <label class="mt-2 small"><input type="checkbox" name="remove_poster" value="1"> Hapus gambar sampul</label> @endif
                            </div>
                        </div>

                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Musik Latar</label>
                            <div class="col-sm-9">
                                <audio id="musicPreview" controls preload="none" style="width:100%;max-width:360px;margin-bottom:8px;{{ $popup->music ? '' : 'display:none' }}" @if ($popup->music) src="{{ $popup->fileUrl('music') }}" @endif></audio>
                                <input type="file" class="form-control form-choose" name="music" id="popupMusic" accept=".mp3,.m4a,.aac,.ogg,.wav,audio/*" data-max-mb="{{ $musicMb }}">
                                <div class="form-hint">Opsional. MP3/M4A/AAC/OGG/WAV, maks. {{ $musicMb }} MB, diputar berulang selama popup terbuka. Bila ada musik, suara video dimatikan.</div>
                                @if ($popup->music) <label class="mt-2 small"><input type="checkbox" name="remove_music" value="1"> Hapus musik</label> @endif
                                <div class="d-flex align-items-center gap-2 mt-3">
                                    <span class="small text-nowrap">Volume</span>
                                    <input type="range" class="form-range" name="music_volume" min="0" max="100" step="5" style="max-width:240px" value="{{ old('music_volume', $popup->music_volume) }}" oninput="this.nextElementSibling.textContent = this.value + '%'">
                                    <span class="small" style="width:40px">{{ old('music_volume', $popup->music_volume) }}%</span>
                                </div>
                            </div>
                        </div>

                        <div class="popup-section">Animasi Latar</div>

                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Animasi</label>
                            <div class="col-sm-9">
                                <div class="row g-2">
                                    <div class="col-sm-8">
                                        <select class="form-select" name="background_effect" id="effectSelect">
                                            @foreach (PromoPopup::EFFECTS as $value => $text)
                                                <option value="{{ $value }}" @selected(old('background_effect', $popup->background_effect) === $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-4">
                                        <select class="form-select" name="effect_density" id="densitySelect" title="Kepadatan animasi">
                                            @foreach (PromoPopup::DENSITIES as $value => $text)
                                                <option value="{{ $value }}" @selected(old('effect_density', $popup->effect_density) === $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="effect-preview mt-3" id="effectPreview">
                                    <canvas id="effectCanvas"></canvas>
                                    <div class="effect-preview-box">Popup</div>
                                    <span class="effect-preview-empty">Tanpa animasi</span>
                                </div>
                                <div class="form-hint">Animasi tampil di layar gelap di belakang popup. Pratinjau di atas berjalan langsung saat pilihan diganti.</div>
                            </div>
                        </div>

                        <div class="popup-section">Tombol &amp; Tampilan</div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Tombol / Link</label>
                            <div class="col-sm-4"><input class="form-control" name="button_text" value="{{ old('button_text', $popup->button_text) }}" maxlength="50" placeholder="Teks, mis. Belanja Sekarang"></div>
                            <div class="col-sm-5"><input class="form-control" name="link_url" value="{{ old('link_url', $popup->link_url) }}" placeholder="Link, mis. /shop?on_sale=1"></div>
                            <div class="col-sm-9 offset-sm-3 form-hint">
                                Opsional. Bila link diisi, gambar/video bisa diklik; teks tombol (bila diisi) tampil di bawah media.
                                Halaman toko diawali <code>/</code> atau URL lengkap <code>https://...</code>.
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Tampil di</label>
                            <div class="col-sm-4">
                                <select class="form-select" name="display_on">
                                    @foreach (PromoPopup::DISPLAY_ON as $value => $text)
                                        <option value="{{ $value }}" @selected(old('display_on', $popup->display_on) === $value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="form-label-title col-sm-2 mb-0 text-sm-end">Muncul setelah</label>
                            <div class="col-sm-3">
                                <div class="input-group"><input type="number" min="0" max="120" class="form-control" name="delay_seconds" value="{{ old('delay_seconds', $popup->delay_seconds) }}"><span class="input-group-text">detik</span></div>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Frekuensi</label>
                            <div class="col-sm-9">
                                <select class="form-select" name="frequency">
                                    @foreach (PromoPopup::FREQUENCIES as $value => $text)
                                        <option value="{{ $value }}" @selected(old('frequency', $popup->frequency) === $value)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                <div class="form-hint">Setelah popup diedit, pengunjung yang sudah menutupnya akan melihatnya lagi.</div>
                            </div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Periode Tayang</label>
                            <div class="col-sm-4"><input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $popup->starts_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-5"><input type="datetime-local" class="form-control @error('ends_at') is-invalid @enderror" name="ends_at" value="{{ old('ends_at', $popup->ends_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-9 offset-sm-3 form-hint">Opsional. Kosongkan untuk tayang mulai sekarang / tanpa batas.</div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Urutan</label>
                            <div class="col-sm-3"><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $popup->sort_order) }}"></div>
                            <div class="col-sm-6 form-hint mt-0">Bila beberapa popup tayang bersamaan, yang urutannya terkecil yang tampil.</div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $popup->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>

                        <div class="text-end">
                            <a href="{{ route('admin.popups.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block" id="popupSubmit">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="module">
        // Mesin animasi yang sama dengan webstore (disalin dari frontend/src/lib/popupEffect.js)
        import { startPopupEffect } from '{{ asset('admin-assets/js/popup-effect.js') }}?v={{ filemtime(public_path('admin-assets/js/popup-effect.js')) }}';

        const effect = document.getElementById('effectSelect');
        const density = document.getElementById('densitySelect');
        const box = document.getElementById('effectPreview');
        let stop = () => {};
        const run = () => {
            stop();
            box.classList.toggle('is-none', effect.value === 'none');
            stop = startPopupEffect(document.getElementById('effectCanvas'), effect.value, density.value);
        };
        effect.addEventListener('change', run);
        density.addEventListener('change', run);
        run();
    </script>
    <script>
        (function () {
            // Tampilkan kolom sesuai jenis media
            const radios = document.querySelectorAll('input[name="media_type"]');
            const syncType = () => {
                const type = document.querySelector('input[name="media_type"]:checked').value;
                document.querySelectorAll('[data-media]').forEach((el) => { el.style.display = el.dataset.media === type ? '' : 'none'; });
            };
            radios.forEach((r) => r.addEventListener('change', syncType));
            syncType();

            // Pratinjau & cek ukuran sebelum diunggah (file terlalu besar ditolak server tanpa pesan jelas)
            const preview = (inputId, previewId) => {
                const input = document.getElementById(inputId);
                const box = document.getElementById(previewId);
                const hint = input.parentElement.querySelector('.form-hint');
                const hintHtml = hint.innerHTML;
                const maxMb = Number(input.dataset.maxMb);
                input.addEventListener('change', function () {
                    const file = this.files[0];
                    hint.classList.remove('text-danger');
                    hint.innerHTML = hintHtml;
                    if (!file) return;
                    if (file.size > maxMb * 1048576) {
                        hint.classList.add('text-danger');
                        hint.textContent = 'Ukuran file ' + (file.size / 1048576).toFixed(1) + ' MB melebihi batas ' + maxMb + ' MB. Kompres terlebih dahulu.';
                        this.value = '';
                        return;
                    }
                    box.src = URL.createObjectURL(file);
                    box.style.display = 'block';
                });
            };
            preview('popupImage', 'imagePreview');
            preview('popupVideo', 'videoPreview');
            preview('popupPoster', 'posterPreview');
            preview('popupMusic', 'musicPreview');

            document.getElementById('popupForm').addEventListener('submit', function () {
                const btn = document.getElementById('popupSubmit');
                const uploading = [...this.querySelectorAll('input[type=file]')].some((i) => i.files.length);
                btn.disabled = true;
                btn.textContent = uploading ? 'Mengunggah…' : 'Menyimpan…';
            });
        })();
    </script>
@endpush
