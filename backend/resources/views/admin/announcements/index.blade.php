@extends('admin.layouts.app')

@section('title', 'Pesan Promosi')

@push('styles')
    <style>
        .promo-help { background: #f7f6ef; border: 1px dashed #c9c6a5; border-radius: 8px; padding: 12px 16px; }
        .promo-bar { background: #4b481d; color: #fff; border-radius: 6px; padding: 8px 14px; font-size: 13px; display: inline-block; max-width: 100%; }
        .promo-bar strong { margin-right: 4px; }
        .promo-bar .promo-cta { color: #e8c46a; font-weight: 600; margin-left: 6px; white-space: nowrap; }
    </style>
@endpush

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Pesan Promosi Header</h5>
                <a class="btn btn-solid text-nowrap" href="{{ route('admin.announcements.create') }}">Tambah Pesan</a>
            </div>

            <div class="promo-help mb-4">
                Pesan tampil di <strong>pojok kiri atas header webstore</strong> dan bisa diklik menuju halaman yang ditentukan.
                Bila ada lebih dari satu pesan yang tayang, pesan berganti otomatis tiap 5 detik sesuai kolom <em>Urutan</em> (angka kecil lebih dulu).
                Bila tidak ada pesan yang tayang, header menampilkan teks sambutan bawaan.
            </div>

            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead>
                        <tr><th>Pesan (pratinjau)</th><th>Link</th><th>Periode Tayang</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($announcements as $a)
                            @php([$statusText, $statusClass] = $a->statusLabel())
                            <tr>
                                <td class="text-start">
                                    <span class="promo-bar">
                                        @if ($a->highlight) <strong>{{ $a->highlight }}</strong> @endif
                                        {{ $a->message }}
                                        @if ($a->link_url && $a->link_text) <span class="promo-cta">{{ $a->link_text }} &rarr;</span> @endif
                                    </span>
                                </td>
                                <td class="small">{{ $a->link_url ?: '-' }}</td>
                                <td class="small">
                                    @if ($a->starts_at || $a->ends_at)
                                        {{ $a->starts_at?->format('d/m/Y H:i') ?? 'sekarang' }}<br>s/d {{ $a->ends_at?->format('d/m/Y H:i') ?? 'seterusnya' }}
                                    @else
                                        Selalu
                                    @endif
                                </td>
                                <td>{{ $a->sort_order }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.announcements.toggle', $a) }}">
                                        @csrf @method('PATCH')
                                        <button class="badge {{ $statusClass }} border-0" title="Klik untuk {{ $a->is_active ? 'nonaktifkan' : 'aktifkan' }}">{{ $statusText }}</button>
                                    </form>
                                </td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.announcements.edit', $a) }}" title="Edit"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.announcements.destroy', $a) }}" data-text="Hapus pesan promosi ini?" title="Hapus"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pesan. Klik <strong>Tambah Pesan</strong> untuk membuat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
