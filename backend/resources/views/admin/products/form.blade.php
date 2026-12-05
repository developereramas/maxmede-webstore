@extends('admin.layouts.app')

@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')

@section('content')
    <form method="POST" enctype="multipart/form-data"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        class="theme-form theme-form-2 mega-form">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body">
                        <div class="card-header-2"><h5>Informasi Produk</h5></div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Nama Produk *</label>
                            <div class="col-sm-9"><input class="form-control" type="text" name="name" value="{{ old('name', $product->name) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Slug</label>
                            <div class="col-sm-9"><input class="form-control" type="text" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="Otomatis dari nama bila kosong"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">SKU *</label>
                            <div class="col-sm-9"><input class="form-control" type="text" name="sku" value="{{ old('sku', $product->sku) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="col-sm-3 col-form-label form-label-title">Kategori</label>
                            <div class="col-sm-9">
                                <select class="js-select2" name="category_id">
                                    <option value="">- Tanpa kategori -</option>
                                    @foreach ($categories as $c)
                                        <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="col-sm-3 col-form-label form-label-title">Brand</label>
                            <div class="col-sm-9">
                                <select class="js-select2" name="brand_id">
                                    <option value="">- Tanpa brand -</option>
                                    @foreach ($brands as $b)
                                        <option value="{{ $b->id }}" @selected(old('brand_id', $product->brand_id) == $b->id)>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="col-sm-3 col-form-label form-label-title">Satuan *</label>
                            <div class="col-sm-9"><input class="form-control" type="text" name="unit" value="{{ old('unit', $product->unit) }}" placeholder="pcs, kg, pack..." required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="col-sm-3 col-form-label form-label-title">Tags</label>
                            <div class="col-sm-9"><input class="form-control" type="text" name="tags" value="{{ old('tags', $product->tags) }}" placeholder="Pisahkan dengan koma"></div>
                        </div>
                        <div class="mb-4 row">
                            <label class="col-sm-3 col-form-label form-label-title">Deskripsi Singkat</label>
                            <div class="col-sm-9"><textarea class="form-control" name="short_description" rows="2" maxlength="500">{{ old('short_description', $product->short_description) }}</textarea></div>
                        </div>
                        <div class="row">
                            <label class="col-sm-3 col-form-label form-label-title">Deskripsi</label>
                            <div class="col-sm-9"><textarea class="form-control" name="description" rows="8">{{ old('description', $product->description) }}</textarea></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="card-header-2"><h5>Gambar Produk</h5></div>
                        <div class="mb-4 row align-items-center">
                            <label class="col-sm-3 col-form-label form-label-title">Thumbnail</label>
                            <div class="col-sm-9">
                                @if ($product->thumbnail)
                                    <div class="gallery-thumb"><img src="{{ $product->thumbnailUrl() }}" alt=""></div>
                                @endif
                                <input class="form-control form-choose" type="file" name="thumbnail" accept="image/*">
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <label class="col-sm-3 col-form-label form-label-title">Galeri</label>
                            <div class="col-sm-9">
                                <input class="form-control form-choose" type="file" name="images[]" accept="image/*" multiple>
                                <small class="text-muted">Maks. 10 file, masing-masing 2MB.</small>
                            </div>
                        </div>
                        @if ($product->exists && $product->images->isNotEmpty())
                            <div class="row mt-3">
                                <div class="col-sm-9 offset-sm-3">
                                    @foreach ($product->images as $img)
                                        <div class="gallery-thumb">
                                            <img src="{{ $img->url() }}" alt="">
                                            <button type="button" class="btn btn-danger btn-sm btn-delete" data-url="{{ route('admin.products.images.destroy', $img) }}" data-text="Hapus gambar ini?">&times;</button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-body">
                        <div class="card-header-2"><h5>Harga & Stok</h5></div>
                        <div class="mb-3">
                            <label class="form-label-title">Harga (Rp) *</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">Harga Diskon (Rp)</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">Pajak</label>
                            <select class="form-select" name="tax_id">
                                <option value="">- Tanpa pajak -</option>
                                @foreach ($taxes as $t)
                                    <option value="{{ $t->id }}" @selected(old('tax_id', $product->tax_id) == $t->id)>{{ $t->name }} ({{ (float) $t->rate }}%)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">Stok{{ $accurateSync ? '' : ' *' }}</label>
                            @if ($accurateSync)
                                <input class="form-control" type="number" value="{{ $product->stock }}" readonly>
                                <div class="form-text small">
                                    <i class="ri-refresh-line"></i> Mengikuti Accurate Online ({{ $accurateWarehouse }}), dicocokkan dengan SKU.
                                    @if ($product->accurate_synced_at)
                                        Stok Accurate {{ $product->accurate_stock }}, sinkron {{ $product->accurate_synced_at->diffForHumans() }}.
                                    @elseif ($product->exists)
                                        Belum pernah tersinkron.
                                    @endif
                                    @if ($product->accurate_sync_error) <span class="text-danger d-block">{{ $product->accurate_sync_error }}</span> @endif
                                </div>
                            @else
                                <input class="form-control" type="number" name="stock" value="{{ old('stock', $product->stock) }}" required>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">Berat (gram)</label>
                            <input class="form-control" type="number" min="0" name="weight" value="{{ old('weight', $product->weight) }}">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="card-header-2"><h5>Link Marketplace</h5></div>
                        <div class="mb-3">
                            <label class="form-label-title">URL Shopee</label>
                            <input class="form-control @error('shopee_url') is-invalid @enderror" type="url" name="shopee_url" maxlength="500" value="{{ old('shopee_url', $product->shopee_url) }}" placeholder="https://shopee.co.id/...">
                            @error('shopee_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">URL TikTok Shop</label>
                            <input class="form-control @error('tiktok_url') is-invalid @enderror" type="url" name="tiktok_url" maxlength="500" value="{{ old('tiktok_url', $product->tiktok_url) }}" placeholder="https://www.tiktok.com/...">
                            @error('tiktok_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="text-muted small">Opsional. Bila diisi, ikon Shopee / TikTok Shop muncul saat kartu produk di webstore dihover dan membuka link ini di tab baru.</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="card-header-2"><h5>Publikasi</h5></div>
                        <div class="mb-3">
                            <label class="form-label-title">Status *</label>
                            <select class="form-select" name="status">
                                @foreach (\App\Models\Product::STATUSES as $k => $v)
                                    <option value="{{ $k }}" @selected(old('status', $product->status) === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-4 d-flex align-items-center justify-content-between">
                            <label class="form-label-title mb-0">Produk Unggulan</label>
                            <label class="switch">
                                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))><span class="switch-state"></span>
                            </label>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary w-50">Batal</a>
                            <button type="submit" class="btn btn-theme w-50">Simpan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
