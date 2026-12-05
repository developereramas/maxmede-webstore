@extends('admin.layouts.app')

@section('title', 'Flash Sale')

@push('styles')
    <style>
        .flash-help { background: #fbf3ec; border: 1px dashed #d9a98f; border-radius: 8px; padding: 12px 16px; }
    </style>
@endpush

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Flash Sale</h5>
                <a class="btn btn-solid text-nowrap" href="{{ route('admin.flash-sales.create') }}">Buat Flash Sale</a>
            </div>

            <div class="flash-help mb-4">
                Selama periode flash sale, produk yang dipilih dijual dengan <strong>harga flash sale</strong> di webstore, keranjang, dan checkout.
                Bila <em>kuota</em> diisi, harga flash sale hanya berlaku sampai kuota terjual; setelah itu produk kembali ke harga biasa.
                Flash sale yang berlangsung tampil di beranda dan halaman <strong>Flash Sale</strong> (tombol petir di header) lengkap dengan hitung mundur.
            </div>

            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead>
                        <tr><th>Judul</th><th>Periode</th><th>Produk</th><th>Terjual</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $sale)
                            @php([$statusText, $statusClass] = $sale->statusLabel())
                            <tr>
                                <td class="text-start">
                                    <strong>{{ $sale->title }}</strong>
                                    @if ($sale->description) <div class="text-muted small">{{ \Illuminate\Support\Str::limit($sale->description, 70) }}</div> @endif
                                </td>
                                <td class="small">{{ $sale->starts_at->format('d/m/Y H:i') }}<br>s/d {{ $sale->ends_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $sale->items_count }}</td>
                                <td>{{ (int) $sale->items_sum_sold }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.flash-sales.toggle', $sale) }}">
                                        @csrf @method('PATCH')
                                        <button class="badge {{ $statusClass }} border-0" title="Klik untuk {{ $sale->is_active ? 'nonaktifkan' : 'aktifkan' }}">{{ $statusText }}</button>
                                    </form>
                                </td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.flash-sales.edit', $sale) }}" title="Edit"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.flash-sales.destroy', $sale) }}" data-text="Hapus flash sale &quot;{{ $sale->title }}&quot;?" title="Hapus"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada flash sale. Klik <strong>Buat Flash Sale</strong> untuk membuat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
