@extends('admin.layouts.app')

@section('title', 'Produk')

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card card-table">
                <div class="card-body">
                    <div class="title-header option-title d-sm-flex d-block">
                        <h5>Daftar Produk</h5>
                        <div class="right-options">
                            <ul>
                                @if ($accurateSync)
                                    <li>
                                        <form method="POST" action="{{ route('admin.settings.sync-accurate') }}" class="m-0">
                                            @csrf
                                            <button class="btn btn-outline-secondary text-nowrap" title="Ambil stok terbaru dari Accurate Online"><i class="ri-refresh-line me-1"></i> Sinkron Stok Accurate</button>
                                        </form>
                                    </li>
                                @endif
                                <li><a class="btn btn-solid" href="{{ route('admin.products.create') }}">Tambah Produk</a></li>
                            </ul>
                        </div>
                    </div>

                    <form class="row g-2 mb-3 filter-bar" method="GET">
                        <div class="col-md-4"><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama / SKU"></div>
                        <div class="col-md-3">
                            <select name="category_id" class="form-select">
                                <option value="">Semua kategori</option>
                                @foreach ($categories as $c)
                                    <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">Semua status</option>
                                @foreach (\App\Models\Product::STATUSES as $k => $v)
                                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2"><button class="btn btn-theme w-100">Filter</button></div>
                    </form>

                    <div class="table-responsive">
                        <table class="table all-package theme-table table-product">
                            <thead>
                                <tr>
                                    <th>Gambar</th><th>Nama Produk</th><th>SKU</th><th>Kategori</th><th>Stok</th><th>Harga</th><th>Status</th><th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($products as $product)
                                    <tr>
                                        <td><div class="table-image"><img src="{{ $product->thumbnailUrl() }}" class="img-fluid" alt=""></div></td>
                                        <td>{{ $product->name }} @if ($product->is_featured)<i class="ri-star-fill text-warning" title="Unggulan"></i>@endif</td>
                                        <td>{{ $product->sku }}</td>
                                        <td>{{ $product->category?->name ?? '-' }}</td>
                                        <td class="{{ $product->stock <= 5 ? 'text-danger fw-bold' : '' }}">
                                            {{ $product->stock }} {{ $product->unit }}
                                            @if ($accurateSync)
                                                @if ($product->accurate_sync_error)
                                                    <i class="ri-error-warning-line text-danger" title="{{ $product->accurate_sync_error }}"></i>
                                                @elseif ($product->accurate_synced_at)
                                                    <div class="small text-muted" title="Stok Accurate {{ $product->accurate_stock }}">Accurate · {{ $product->accurate_synced_at->diffForHumans() }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="td-price">
                                            @if ($product->sale_price)
                                                <del class="text-muted small">{{ rupiah($product->price) }}</del><br>{{ rupiah($product->sale_price) }}
                                            @else
                                                {{ rupiah($product->price) }}
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ ['published' => 'badge-light-success', 'draft' => 'badge-light-warning', 'archived' => 'badge-light-secondary'][$product->status] }}">
                                                {{ \App\Models\Product::STATUSES[$product->status] }}
                                            </span>
                                        </td>
                                        <td>
                                            <ul>
                                                <li><a href="{{ route('admin.products.show', $product) }}"><i class="ri-eye-line"></i></a></li>
                                                <li><a href="{{ route('admin.products.edit', $product) }}"><i class="ri-pencil-line"></i></a></li>
                                                <li><a href="#" class="btn-delete" data-url="{{ route('admin.products.destroy', $product) }}" data-text="Hapus produk {{ $product->name }}?"><i class="ri-delete-bin-line"></i></a></li>
                                            </ul>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada produk.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
