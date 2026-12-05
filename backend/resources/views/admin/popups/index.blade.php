@extends('admin.layouts.app')

@section('title', 'Popup Promosi')

@push('styles')
    <style>
        .popup-help { background: #f7f6ef; border: 1px dashed #c9c6a5; border-radius: 8px; padding: 12px 16px; }
        .popup-thumb { width: 96px; height: 96px; border-radius: 6px; background: #1d1c0c; object-fit: cover; display: block; }
        .popup-tags { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
        .popup-tags span { background: #f1f0e6; color: #4b481d; border-radius: 4px; padding: 1px 6px; font-size: 11px; }
        .popup-live { color: #2e7d32; font-size: 11px; font-weight: 700; }
    </style>
@endpush

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Popup Promosi</h5>
                <a class="btn btn-solid text-nowrap" href="{{ route('admin.popups.create') }}">Tambah Popup</a>
            </div>

            <div class="popup-help mb-4">
                Popup muncul di webstore beberapa detik setelah halaman dibuka, berisi <strong>gambar</strong> atau <strong>video</strong>, dan bisa diberi <strong>musik latar</strong>.
                Hanya <strong>satu popup</strong> yang tampil: popup yang sedang tayang dengan <em>Urutan</em> terkecil (ditandai <span class="popup-live">● DITAMPILKAN</span>).
                Browser biasanya memblokir suara otomatis, jadi musik mulai saat pengunjung menyentuh popup atau menekan tombol musik.
            </div>

            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead>
                        <tr><th>Media</th><th>Popup</th><th>Periode</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($popups as $popup)
                            @php [$label, $badge] = $popup->statusLabel(); @endphp
                            <tr>
                                <td>
                                    @if ($popup->media_type === 'video')
                                        <video class="popup-thumb" src="{{ $popup->fileUrl('video') }}#t=0.5" @if ($popup->poster) poster="{{ $popup->fileUrl('poster') }}" @endif preload="metadata" muted playsinline></video>
                                    @else
                                        <img class="popup-thumb" src="{{ $popup->fileUrl('image') }}" alt="">
                                    @endif
                                </td>
                                <td class="text-start">
                                    <strong>{{ $popup->title }}</strong>
                                    @if ($popup->id === $liveId) <div class="popup-live">● DITAMPILKAN</div> @endif
                                    <div class="popup-tags">
                                        <span>{{ $popup->media_type === 'video' ? 'Video' : 'Gambar' }}</span>
                                        @if ($popup->music) <span>♪ Musik</span> @endif
                                        @if ($popup->background_effect && $popup->background_effect !== 'none')
                                            <span>{{ \App\Models\PromoPopup::EFFECTS[$popup->background_effect] ?? $popup->background_effect }}</span>
                                        @endif
                                        <span>{{ \App\Models\PromoPopup::DISPLAY_ON[$popup->display_on] ?? $popup->display_on }}</span>
                                        <span>{{ \Illuminate\Support\Str::before(\App\Models\PromoPopup::FREQUENCIES[$popup->frequency] ?? $popup->frequency, ' (') }}</span>
                                    </div>
                                </td>
                                <td class="small">
                                    {{ $popup->starts_at?->format('d/m/Y H:i') ?? 'Sekarang' }}<br>s/d {{ $popup->ends_at?->format('d/m/Y H:i') ?? 'Seterusnya' }}
                                </td>
                                <td>{{ $popup->sort_order }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.popups.toggle', $popup) }}">
                                        @csrf @method('PATCH')
                                        <button class="badge {{ $badge }} border-0" title="Klik untuk {{ $popup->is_active ? 'nonaktifkan' : 'aktifkan' }}">{{ $label }}</button>
                                    </form>
                                </td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.popups.edit', $popup) }}" title="Edit"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.popups.destroy', $popup) }}" data-text="Hapus popup &quot;{{ $popup->title }}&quot;?" title="Hapus"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada popup. Klik <strong>Tambah Popup</strong> untuk membuat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
