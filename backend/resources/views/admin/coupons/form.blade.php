@extends('admin.layouts.app')

@section('title', $coupon->exists ? 'Edit Kupon' : 'Buat Kupon')

@section('content')
    <div class="row">
        <div class="col-sm-8 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $coupon->exists ? 'Edit Kupon' : 'Buat Kupon' }}</h5></div>

                    <form method="POST" class="theme-form theme-form-2 mega-form"
                        action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
                        @csrf
                        @if ($coupon->exists) @method('PUT') @endif

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Kode *</label>
                            <div class="col-sm-9"><input class="form-control text-uppercase" name="code" value="{{ old('code', $coupon->code) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Judul *</label>
                            <div class="col-sm-9"><input class="form-control" name="title" value="{{ old('title', $coupon->title) }}" required></div>
                        </div>
                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Deskripsi</label>
                            <div class="col-sm-9"><textarea class="form-control" name="description" rows="2">{{ old('description', $coupon->description) }}</textarea></div>
                        </div>
                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Jenis Voucher *</label>
                            <div class="col-sm-9">
                                <div class="scope-grid">
                                    @foreach ([
                                        'product' => ['ri-price-tag-3-line', 'Potongan harga produk tertentu (atau semua produk). Tidak berlaku untuk produk flash sale.'],
                                        'order' => ['ri-shopping-bag-3-line', 'Potongan dari total belanja (subtotal).'],
                                        'shipping' => ['ri-truck-line', 'Potongan dari ongkos kirim kurir yang dipilih pembeli.'],
                                    ] as $k => [$icon, $hint])
                                        <label class="scope-card">
                                            <input type="radio" name="scope" value="{{ $k }}" @checked(old('scope', $coupon->scope ?? 'order') === $k)>
                                            <span><i class="{{ $icon }}"></i> <strong>{{ \App\Models\Coupon::SCOPES[$k] }}</strong><small>{{ $hint }}</small></span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('scope') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="mb-4 row" id="productScope">
                            <label class="form-label-title col-sm-3 mb-0">Produk</label>
                            <div class="col-sm-9">
                                @php($picked = collect(old('product_ids', $coupon->exists ? $coupon->products->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all())
                                <select class="form-select" name="product_ids[]" multiple size="6">
                                    @foreach ($products as $p)
                                        <option value="{{ $p->id }}" @selected(in_array($p->id, $picked))>{{ $p->name }} ({{ $p->sku }})</option>
                                    @endforeach
                                </select>
                                <div class="form-hint">Tahan Ctrl / Cmd untuk memilih beberapa produk. Kosongkan agar berlaku untuk semua produk.
                                    Tipe <strong>Nominal</strong> = potongan per unit produk.</div>
                                @error('product_ids.*') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Tipe & Nilai *</label>
                            <div class="col-sm-4">
                                <select class="form-select" name="type">
                                    @foreach (\App\Models\Coupon::TYPES as $k => $v)
                                        <option value="{{ $k }}" @selected(old('type', $coupon->type) === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-5"><input type="number" step="0.01" min="0" class="form-control" name="value" value="{{ old('value', $coupon->value) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Min. Belanja (Rp)</label>
                            <div class="col-sm-9"><input type="number" step="0.01" min="0" class="form-control" name="min_purchase" value="{{ old('min_purchase', $coupon->min_purchase) }}"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Maks. Diskon (Rp)</label>
                            <div class="col-sm-9"><input type="number" step="0.01" min="0" class="form-control" name="max_discount" value="{{ old('max_discount', $coupon->max_discount) }}" placeholder="Kosongkan bila tanpa batas"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Batas Pemakaian</label>
                            <div class="col-sm-9"><input type="number" min="1" class="form-control" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}" placeholder="Kosongkan bila tanpa batas"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Periode</label>
                            <div class="col-sm-4"><input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-5"><input type="datetime-local" class="form-control" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>
                        <div class="text-end">
                            <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .form-hint { font-size: 13px; color: #8a8a8a; margin-top: 4px; }
        .scope-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }
        .scope-card { position: relative; margin: 0; cursor: pointer; }
        .scope-card input { position: absolute; opacity: 0; }
        .scope-card span { display: flex; flex-direction: column; gap: 4px; height: 100%; border: 1px solid #e3e3e3; border-radius: 8px; padding: 12px; transition: .2s; }
        .scope-card i { font-size: 20px; color: #4b481d; }
        .scope-card small { color: #8a8a8a; font-size: 12px; line-height: 1.4; }
        .scope-card input:checked + span { border-color: #4b481d; background: #f4f2e4; box-shadow: 0 0 0 1px #4b481d; }
        .scope-card input:focus-visible + span { outline: 2px solid #b8913a; }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            const row = document.getElementById('productScope');
            const sync = () => { row.hidden = document.querySelector('input[name=scope]:checked')?.value !== 'product'; };
            document.querySelectorAll('input[name=scope]').forEach((r) => r.addEventListener('change', sync));
            sync();
        })();
    </script>
@endpush
