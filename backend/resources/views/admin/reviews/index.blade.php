@extends('admin.layouts.app')

@section('title', 'Ulasan Produk')

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Ulasan Produk</h5>
                <form method="GET" class="d-inline-flex gap-2">
                    <select name="approved" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('approved') === '1')>Ditampilkan</option>
                        <option value="0" @selected(request('approved') === '0')>Menunggu / disembunyikan</option>
                    </select>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead><tr><th>Tanggal</th><th>Produk</th><th>Customer</th><th>Rating</th><th>Komentar</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($reviews as $review)
                            <tr>
                                <td>{{ $review->created_at->format('d/m/Y') }}</td>
                                <td>{{ $review->product?->name ?? '-' }}</td>
                                <td>{{ $review->user?->name ?? 'Anonim' }}</td>
                                <td class="text-warning text-nowrap">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td>
                                <td class="text-start" style="max-width:320px">{{ \Illuminate\Support\Str::limit($review->comment, 120) }}</td>
                                <td><span class="badge {{ $review->is_approved ? 'badge-light-success' : 'badge-light-warning' }}">{{ $review->is_approved ? 'Tampil' : 'Disembunyikan' }}</span></td>
                                <td>
                                    <ul>
                                        <li>
                                            <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" title="{{ $review->is_approved ? 'Sembunyikan' : 'Setujui' }}">
                                                    <i class="{{ $review->is_approved ? 'ri-eye-off-line' : 'ri-check-line' }} text-success"></i>
                                                </button>
                                            </form>
                                        </li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.reviews.destroy', $review) }}" data-text="Hapus ulasan ini?"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada ulasan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $reviews->links() }}
        </div>
    </div>
@endsection
