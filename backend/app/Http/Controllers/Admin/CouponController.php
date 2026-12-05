<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $coupons = Coupon::when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%{$s}%")->orWhere('title', 'like', "%{$s}%")))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        return view('admin.coupons.form', [
            'coupon' => new Coupon(['type' => 'percent', 'scope' => 'order', 'is_active' => true, 'min_purchase' => 0]),
            'products' => $this->productOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $productIds] = $this->validated($request);
        Coupon::create($data)->products()->sync($productIds);

        return redirect()->route('admin.coupons.index')->with('success', 'Kupon berhasil dibuat.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', ['coupon' => $coupon->load('products:id'), 'products' => $this->productOptions()]);
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        [$data, $productIds] = $this->validated($request, $coupon);
        $coupon->update($data);
        $coupon->products()->sync($productIds);

        return redirect()->route('admin.coupons.index')->with('success', 'Kupon berhasil diperbarui.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', 'Kupon berhasil dihapus.');
    }

    private function productOptions()
    {
        return Product::orderBy('name')->get(['id', 'name', 'sku']);
    }

    /** @return array{0: array, 1: array<int, int>} [data kupon, id produk untuk voucher potongan harga produk] */
    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('coupons', 'code')->ignore($coupon)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(array_keys(Coupon::TYPES))],
            'scope' => ['required', Rule::in(array_keys(Coupon::SCOPES))],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'distinct', Rule::exists('products', 'id')],
            'value' => array_merge(['required', 'numeric', 'min:0'], $request->type === 'percent' ? ['max:100'] : []),
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        $data['min_purchase'] = $data['min_purchase'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $productIds = $data['scope'] === 'product' ? array_map('intval', $data['product_ids'] ?? []) : [];
        unset($data['product_ids']);

        return [$data, $productIds];
    }
}
