@extends('admin.layouts.app')

@php
    $heading = $flashSale->exists ? 'Edit Flash Sale' : 'Buat Flash Sale';
    // Baris produk: dari input lama (gagal validasi) atau dari database
    $rows = old('items', $items->map(fn ($i) => [
        'product_id' => $i->product_id, 'flash_price' => (float) $i->flash_price, 'quota' => $i->quota,
    ])->all());
    $soldByProduct = $items->pluck('sold', 'product_id');
@endphp

@section('title', $heading)

@push('styles')
    <style>
        .form-hint { font-size: 13px; color: #8a8a8a; margin-top: 4px; }
        .flash-items th { font-size: 13px; white-space: nowrap; }
        .flash-items td { vertical-align: top; }
        .flash-items .form-select, .flash-items .form-control { min-width: 120px; }
        .flash-items .product-col { min-width: 260px; }
        .flash-items .meta { font-size: 12px; color: #8a8a8a; margin-top: 4px; }
        .flash-items .off { display: inline-block; margin-top: 8px; font-weight: 600; color: #b5533c; }
        .flash-items .btn-remove { color: #b5533c; font-size: 20px; background: none; border: 0; padding: 6px; }
        .invalid-feedback { display: block; }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-10 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $heading }}</h5></div>

                    <form method="POST" class="theme-form theme-form-2 mega-form"
                        action="{{ $flashSale->exists ? route('admin.flash-sales.update', $flashSale) : route('admin.flash-sales.store') }}">
                        @csrf
                        @if ($flashSale->exists) @method('PUT') @endif

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Judul *</label>
                            <div class="col-sm-9"><input class="form-control" name="title" value="{{ old('title', $flashSale->title) }}" required maxlength="255" placeholder="mis. Flash Sale Gajian"></div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Deskripsi</label>
                            <div class="col-sm-9"><input class="form-control" name="description" value="{{ old('description', $flashSale->description) }}" maxlength="500" placeholder="mis. Diskon kilat kacang pilihan, stok terbatas!"></div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Periode *</label>
                            <div class="col-sm-4"><input type="datetime-local" class="form-control" name="starts_at" required value="{{ old('starts_at', $flashSale->starts_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-5"><input type="datetime-local" class="form-control" name="ends_at" required value="{{ old('ends_at', $flashSale->ends_at?->format('Y-m-d\TH:i')) }}"></div>
                            <div class="col-sm-9 offset-sm-3 form-hint">Mulai dan selesai. Hitung mundur di webstore mengikuti waktu selesai.</div>
                        </div>

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $flashSale->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0 fw-bold">Produk Flash Sale *</h6>
                            <button type="button" class="btn btn-sm btn-theme d-inline-flex align-items-center gap-1" id="addRow"><i class="ri-add-line"></i> Tambah Produk</button>
                        </div>
                        @error('items') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

                        <div class="table-responsive">
                            <table class="table flash-items">
                                <thead>
                                    <tr><th>Produk</th><th>Harga Flash Sale (Rp)</th><th>Kuota</th>@if ($flashSale->exists)<th>Terjual</th>@endif<th></th></tr>
                                </thead>
                                <tbody id="itemRows">
                                    @foreach ($rows as $i => $row)
                                        @include('admin.flash-sales.row', ['i' => $i, 'row' => $row, 'sold' => $soldByProduct[$row['product_id'] ?? 0] ?? null])
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-hint mb-4">
                            Harga flash sale harus lebih murah dari harga jual produk. Kuota = jumlah unit dengan harga flash sale; kosongkan bila tanpa batas (mengikuti stok).
                        </div>

                        <div class="text-end">
                            <a href="{{ route('admin.flash-sales.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block">Simpan</button>
                        </div>
                    </form>

                    <template id="rowTemplate">
                        @include('admin.flash-sales.row', ['i' => '__I__', 'row' => [], 'sold' => null])
                    </template>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const body = document.getElementById('itemRows');
            const tpl = document.getElementById('rowTemplate').innerHTML;
            const showSold = {{ $flashSale->exists ? 'true' : 'false' }};
            let next = {{ count($rows) ? max(array_map('intval', array_keys($rows))) + 1 : 0 }};
            const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

            // Tampilkan harga jual, stok, dan persentase potongan untuk tiap baris
            function refresh(tr) {
                const opt = tr.querySelector('select').selectedOptions[0];
                const meta = tr.querySelector('.meta');
                const off = tr.querySelector('.off');
                const price = opt && opt.value ? Number(opt.dataset.price) : 0;
                const flash = Number(tr.querySelector('.flash-price').value);
                meta.textContent = price ? 'Harga jual ' + rupiah(price) + ' · stok ' + opt.dataset.stock : '';
                off.textContent = price && flash > 0 ? (flash < price ? '-' + Math.round((1 - flash / price) * 100) + '%' : 'harus < harga jual') : '';
            }

            function addRow() {
                body.insertAdjacentHTML('beforeend', tpl.replaceAll('__I__', next++));
                if (!showSold) body.lastElementChild.querySelector('.sold-col')?.remove();
                refresh(body.lastElementChild);
            }

            document.getElementById('addRow').addEventListener('click', addRow);
            body.addEventListener('input', (e) => refresh(e.target.closest('tr')));
            body.addEventListener('change', (e) => refresh(e.target.closest('tr')));
            body.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-remove');
                if (btn) btn.closest('tr').remove();
            });
            body.querySelectorAll('tr').forEach(refresh);
            if (!body.children.length) addRow();
        })();
    </script>
@endpush
