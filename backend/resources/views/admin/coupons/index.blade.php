@extends('admin.layouts.app')

@section('title', 'Kupon')

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Daftar Kupon</h5>
                <form class="d-inline-flex align-items-center gap-2" method="GET">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Kode / judul">
                    <a class="btn btn-solid text-nowrap" href="{{ route('admin.coupons.create') }}">Buat Kupon</a>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead><tr><th>Kode</th><th>Judul</th><th>Jenis</th><th>Diskon</th><th>Min. Belanja</th><th>Terpakai</th><th>Berlaku</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($coupons as $coupon)
                            <tr>
                                <td class="fw-bold">{{ $coupon->code }}</td>
                                <td>{{ $coupon->title }}</td>
                                <td><span class="badge badge-light-{{ ['product' => 'primary', 'order' => 'success', 'shipping' => 'warning'][$coupon->scope] ?? 'success' }}">{{ $coupon->scopeLabel() }}</span></td>
                                <td>{{ $coupon->valueLabel() }}</td>
                                <td>{{ rupiah($coupon->min_purchase) }}</td>
                                <td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</td>
                                <td class="small">{{ $coupon->starts_at?->format('d/m/Y') ?? '∞' }} &ndash; {{ $coupon->expires_at?->format('d/m/Y') ?? '∞' }}</td>
                                <td>
                                    @php $expired = $coupon->expires_at && $coupon->expires_at->isPast(); @endphp
                                    <span class="badge {{ $coupon->is_active && ! $expired ? 'badge-light-success' : 'badge-light-danger' }}">
                                        {{ $expired ? 'Kedaluwarsa' : ($coupon->is_active ? 'Aktif' : 'Nonaktif') }}
                                    </span>
                                </td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.coupons.edit', $coupon) }}"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.coupons.destroy', $coupon) }}" data-text="Hapus kupon {{ $coupon->code }}?"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada kupon.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $coupons->links() }}
        </div>
    </div>
@endsection
