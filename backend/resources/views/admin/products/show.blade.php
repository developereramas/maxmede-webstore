@extends('admin.layouts.app')

@section('title', $product->name)

@section('content')
    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="{{ $product->thumbnailUrl() }}" class="img-fluid rounded mb-3" style="max-height:280px" alt="">
                    <div>
                        @foreach ($product->images as $img)
                            <div class="gallery-thumb"><img src="{{ $img->url() }}" alt=""></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-body">
                    <div class="title-header option-title d-sm-flex d-block">
                        <h5>{{ $product->name }}</h5>
                        <div class="right-options">
                            <ul><li><a class="btn btn-solid" href="{{ route('admin.products.edit', $product) }}">Edit</a></li></ul>
                        </div>
                    </div>
                    <table class="table">
                        <tr><th style="width:200px">SKU</th><td>{{ $product->sku }}</td></tr>
                        <tr><th>Slug</th><td>{{ $product->slug }}</td></tr>
                        <tr><th>Kategori</th><td>{{ $product->category?->name ?? '-' }}</td></tr>
                        <tr><th>Brand</th><td>{{ $product->brand?->name ?? '-' }}</td></tr>
                        <tr><th>Harga</th><td>{{ rupiah($product->price) }} @if ($product->sale_price) &rarr; <strong>{{ rupiah($product->sale_price) }}</strong> @endif</td></tr>
                        <tr><th>Pajak</th><td>{{ $product->tax ? $product->tax->name.' ('.(float) $product->tax->rate.'%)' : '-' }}</td></tr>
                        <tr><th>Stok</th><td>{{ $product->stock }} {{ $product->unit }}</td></tr>
                        <tr><th>Terjual</th><td>{{ number_format($sold) }} {{ $product->unit }}</td></tr>
                        <tr><th>Berat</th><td>{{ number_format($product->weight) }} gram</td></tr>
                        <tr><th>Status</th><td>{{ \App\Models\Product::STATUSES[$product->status] }} @if ($product->is_featured) &middot; Unggulan @endif</td></tr>
                        <tr><th>Tags</th><td>{{ $product->tags ?: '-' }}</td></tr>
                        <tr><th>Shopee</th><td>@if ($product->shopee_url)<a href="{{ $product->shopee_url }}" target="_blank" rel="noopener" class="text-break">{{ $product->shopee_url }}</a>@else - @endif</td></tr>
                        <tr><th>TikTok Shop</th><td>@if ($product->tiktok_url)<a href="{{ $product->tiktok_url }}" target="_blank" rel="noopener" class="text-break">{{ $product->tiktok_url }}</a>@else - @endif</td></tr>
                        <tr><th>Deskripsi Singkat</th><td>{{ $product->short_description ?: '-' }}</td></tr>
                        <tr><th>Deskripsi</th><td>{!! nl2br(e($product->description)) ?: '-' !!}</td></tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>Ulasan Terbaru</h5></div>
                    @forelse ($reviews as $r)
                        <div class="border-bottom py-2">
                            <strong>{{ $r->user?->name ?? 'Anonim' }}</strong>
                            <span class="text-warning">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</span>
                            @unless ($r->is_approved)<span class="badge badge-light-warning">Belum disetujui</span>@endunless
                            <p class="mb-0">{{ $r->comment }}</p>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada ulasan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
