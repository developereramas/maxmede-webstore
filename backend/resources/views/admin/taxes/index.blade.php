@extends('admin.layouts.app')

@section('title', 'Pajak')

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Daftar Pajak</h5>
                <div class="right-options">
                    <ul><li><a class="btn btn-solid" href="{{ route('admin.taxes.create') }}">Tambah Pajak</a></li></ul>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead><tr><th>Nama</th><th>Tarif</th><th>Produk</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($taxes as $tax)
                            <tr>
                                <td>{{ $tax->name }}</td>
                                <td>{{ (float) $tax->rate }}%</td>
                                <td>{{ $tax->products_count }}</td>
                                <td><span class="badge {{ $tax->is_active ? 'badge-light-success' : 'badge-light-danger' }}">{{ $tax->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.taxes.edit', $tax) }}"><i class="ri-pencil-line"></i></a></li>
                                        <li><a href="#" class="btn-delete" data-url="{{ route('admin.taxes.destroy', $tax) }}" data-text="Hapus pajak {{ $tax->name }}? Produk terkait jadi tanpa pajak."><i class="ri-delete-bin-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pajak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $taxes->links() }}
        </div>
    </div>
@endsection
