@extends('admin.layouts.app')

@section('title', 'Kategori')

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Daftar Kategori</h5>
                <form class="d-inline-flex align-items-center gap-2" method="GET">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kategori">
                    <a class="btn btn-solid text-nowrap" href="{{ route('admin.categories.create') }}">Tambah Kategori</a>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead>
                        <tr><th>Gambar</th><th>Nama</th><th>Slug</th><th>Induk</th><th>Produk</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>
                                    <div class="table-image">
                                        <img src="{{ $category->imageUrl() ?? asset('admin-assets/svg/grocery.svg') }}" class="img-fluid" alt="">
                                    </div>
                                </td>
                                <td>{{ $category->name }}</td>
                                <td>{{ $category->slug }}</td>
                                <td>{{ $category->parent?->name ?? '-' }}</td>
                                <td>{{ $category->products_count }}</td>
                                <td>{{ $category->sort_order }}</td>
                                <td><span class="badge {{ $category->is_active ? 'badge-light-success' : 'badge-light-danger' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.categories.edit', $category) }}"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.categories.destroy', $category) }}" data-text="Hapus kategori {{ $category->name }}?"><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $categories->links() }}
        </div>
    </div>
@endsection
