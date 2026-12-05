@extends('admin.layouts.app')

@section('title', 'Brand')

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Daftar Brand</h5>
                <form class="d-inline-flex align-items-center gap-2" method="GET">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari brand">
                    <a class="btn btn-solid text-nowrap" href="{{ route('admin.brands.create') }}">Tambah Brand</a>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead><tr><th>Logo</th><th>Nama</th><th>Slug</th><th>Produk</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($brands as $brand)
                            <tr>
                                <td><div class="table-image"><img src="{{ $brand->logoUrl() ?? asset('admin-assets/images/logo/maxmede-icon.png') }}" class="img-fluid" alt=""></div></td>
                                <td>{{ $brand->name }}</td>
                                <td>{{ $brand->slug }}</td>
                                <td>{{ $brand->products_count }}</td>
                                <td><span class="badge {{ $brand->is_active ? 'badge-light-success' : 'badge-light-danger' }}">{{ $brand->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.brands.edit', $brand) }}"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.brands.destroy', $brand) }}" data-text="Hapus brand {{ $brand->name }}?"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada brand.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $brands->links() }}
        </div>
    </div>
@endsection
