@extends('admin.layouts.app')

@section('title', 'Receipt — Video Resep')

@push('styles')
    <style>
        .recipe-thumb { width: 84px; height: 112px; border-radius: 6px; background: #1d1c0c; object-fit: cover; display: block; }
        .recipe-help { background: #f7f6ef; border: 1px dashed #c9c6a5; border-radius: 8px; padding: 12px 16px; }
    </style>
@endpush

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Receipt — Video Resep</h5>
                <a class="btn btn-solid text-nowrap" href="{{ route('admin.recipes.create') }}">Tambah Video Resep</a>
            </div>

            <div class="recipe-help mb-4">
                Video resep tampil di beranda pada <strong>posisi Special Promotion</strong> (kolom kanan, di samping Main Slider).
                Bila ada minimal satu video aktif, slider video resep menggantikan slide Special Promotion; bila tidak ada, slide Special Promotion yang tampil.
                Pengunjung bisa mengklik video untuk menontonnya penuh dengan suara.
                Disarankan video <strong>potret 3:4 atau persegi</strong>, MP4 (H.264), maks. {{ intdiv(\App\Models\Recipe::MAX_VIDEO_KB, 1024) }} MB.
            </div>

            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead>
                        <tr><th>Video</th><th>Judul</th><th>Link</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($recipes as $recipe)
                            <tr>
                                <td>
                                    <video class="recipe-thumb" src="{{ $recipe->videoUrl() }}#t=0.5" @if ($recipe->poster) poster="{{ $recipe->posterUrl() }}" @endif preload="metadata" muted playsinline></video>
                                </td>
                                <td class="text-start">
                                    <strong>{{ $recipe->title }}</strong>
                                    @if ($recipe->description) <div class="text-muted small">{{ \Illuminate\Support\Str::limit($recipe->description, 80) }}</div> @endif
                                </td>
                                <td class="small">{{ $recipe->link_url ?: '-' }}</td>
                                <td>{{ $recipe->sort_order }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.recipes.toggle', $recipe) }}">
                                        @csrf @method('PATCH')
                                        <button class="badge {{ $recipe->is_active ? 'badge-light-success' : 'badge-light-danger' }} border-0" title="Klik untuk {{ $recipe->is_active ? 'nonaktifkan' : 'aktifkan' }}">{{ $recipe->is_active ? 'Tayang' : 'Nonaktif' }}</button>
                                    </form>
                                </td>
                                <td>
                                    <ul>
                                        <li><a href="{{ $recipe->videoUrl() }}" target="_blank" rel="noopener" title="Putar"><i class="ri-play-circle-line"></i></a></li>
                                        <li><a href="{{ route('admin.recipes.edit', $recipe) }}" title="Edit"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.recipes.destroy', $recipe) }}" data-text="Hapus video resep &quot;{{ $recipe->title }}&quot;?" title="Hapus"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada video resep. Klik <strong>Tambah Video Resep</strong> untuk mengunggah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
