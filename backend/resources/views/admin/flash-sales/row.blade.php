{{-- Satu baris produk flash sale. $i = indeks, $row = [product_id, flash_price, quota], $sold = sudah terjual --}}
<tr>
    <td class="product-col">
        <select class="form-select" name="items[{{ $i }}][product_id]" required>
            <option value="">Pilih produk…</option>
            @foreach ($products as $p)
                <option value="{{ $p->id }}" data-price="{{ $p->finalPrice() }}" data-stock="{{ $p->stock }}" @selected((string) ($row['product_id'] ?? '') === (string) $p->id)>
                    {{ $p->name }}{{ $p->sku ? ' ('.$p->sku.')' : '' }}
                </option>
            @endforeach
        </select>
        <div class="meta"></div>
        @if (is_int($i) || ctype_digit((string) $i))
            @error("items.$i.product_id") <div class="invalid-feedback">{{ $message }}</div> @enderror
        @endif
    </td>
    <td>
        <input type="number" class="form-control flash-price" name="items[{{ $i }}][flash_price]" min="1" step="1" required value="{{ $row['flash_price'] ?? '' }}" placeholder="mis. 45000">
        <span class="off"></span>
        @if (is_int($i) || ctype_digit((string) $i))
            @error("items.$i.flash_price") <div class="invalid-feedback">{{ $message }}</div> @enderror
        @endif
    </td>
    <td>
        <input type="number" class="form-control" name="items[{{ $i }}][quota]" min="1" step="1" value="{{ $row['quota'] ?? '' }}" placeholder="Tanpa batas">
        @if (is_int($i) || ctype_digit((string) $i))
            @error("items.$i.quota") <div class="invalid-feedback">{{ $message }}</div> @enderror
        @endif
    </td>
    @if ($flashSale->exists)
        <td class="sold-col pt-3">{{ $sold ?? 0 }}</td>
    @endif
    <td><button type="button" class="btn-remove" title="Hapus baris"><i class="ri-delete-bin-line"></i></button></td>
</tr>
