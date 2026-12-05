@extends('admin.layouts.app')

@php($typeLabel = \App\Models\Banner::TYPES[$type])

@section('title', $typeLabel)

@push('styles')
    <style>
        .banner-thumb { width: 150px; height: 84px; border-radius: 6px; background: #f3f3f3 center / cover no-repeat; display: block; }
        .banner-thumb.promo { width: 84px; }
        .banner-type-tabs .btn { min-width: 170px; }
        .banner-help { background: #f7f6ef; border: 1px dashed #c9c6a5; border-radius: 8px; padding: 12px 16px; }
    </style>
@endpush

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Banner Slider — {{ $typeLabel }}</h5>
                <a class="btn btn-solid text-nowrap" href="{{ route('admin.banners.create', $type) }}">Tambah Slide</a>
            </div>

            <div class="banner-type-tabs d-flex flex-wrap gap-2 mb-3">
                @foreach (\App\Models\Banner::TYPES as $key => $label)
                    <a href="{{ route('admin.banners.index', $key) }}" class="btn {{ $key === $type ? 'btn-theme' : 'btn-outline-secondary' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="banner-help mb-4">
                @if ($type === 'main')
                    <strong>Main Slider</strong>: slide besar di sebelah kiri beranda, berganti otomatis tiap 5 detik. Hanya gambar dan tombol (pojok kiri bawah) yang ditampilkan, jadi tulis teks promosi langsung di gambar.
                @else
                    <strong>Special Promotion</strong>: slide promo di sebelah kanan beranda, berganti otomatis tiap 4 detik.
                @endif
                Ukuran gambar disarankan <strong>{{ \App\Models\Banner::IMAGE_SIZES[$type] }}</strong>
                Slide tampil berurutan menurut kolom <em>Urutan</em> (angka kecil lebih dulu).
            </div>

            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead>
                        <tr><th>Gambar</th><th>Judul</th><th>Link</th><th>Periode Tayang</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($banners as $banner)
                            @php([$statusText, $statusClass] = $banner->statusLabel())
                            <tr>
                                <td><span class="banner-thumb {{ $type }}" style="background-image:url('{{ $banner->imageUrl() }}')"></span></td>
                                <td class="text-start">
                                    <strong>{{ $banner->title }}</strong>
                                    @if ($banner->subtitle) <div class="text-muted small">{{ $banner->subtitle }}</div> @endif
                                </td>
                                <td class="small">{{ $banner->link_url ?: '-' }}</td>
                                <td class="small">
                                    @if ($banner->starts_at || $banner->ends_at)
                                        {{ $banner->starts_at?->format('d/m/Y H:i') ?? 'sekarang' }}<br>s/d {{ $banner->ends_at?->format('d/m/Y H:i') ?? 'seterusnya' }}
                                    @else
                                        Selalu
                                    @endif
                                </td>
                                <td>{{ $banner->sort_order }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.banners.toggle', $banner) }}">
                                        @csrf @method('PATCH')
                                        <button class="badge {{ $statusClass }} border-0" title="Klik untuk {{ $banner->is_active ? 'nonaktifkan' : 'aktifkan' }}">{{ $statusText }}</button>
                                    </form>
                                </td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.banners.edit', $banner) }}" title="Edit"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.banners.destroy', $banner) }}" data-text="Hapus slide &quot;{{ $banner->title }}&quot;?" title="Hapus"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada slide. Klik <strong>Tambah Slide</strong> untuk membuat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
