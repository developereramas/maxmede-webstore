<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Flash sale: harga khusus beberapa produk dalam periode tertentu, dengan kuota opsional. */
class FlashSaleController extends Controller
{
    public function index(): View
    {
        $sales = FlashSale::withCount('items')->withSum('items', 'sold')->orderByDesc('starts_at')->get();

        return view('admin.flash-sales.index', compact('sales'));
    }

    public function create(): View
    {
        $start = now()->addHour()->startOfHour();
        $flashSale = new FlashSale(['is_active' => true, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(6)]);

        return view('admin.flash-sales.form', ['flashSale' => $flashSale, 'products' => $this->products(), 'items' => collect()]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $items] = $this->validated($request);

        DB::transaction(function () use ($data, $items) {
            $sale = FlashSale::create($data);
            $this->syncItems($sale, $items);
        });

        return redirect()->route('admin.flash-sales.index')->with('success', 'Flash sale berhasil dibuat.');
    }

    public function edit(FlashSale $flashSale): View
    {
        $items = $flashSale->items()->with('product')->get();

        return view('admin.flash-sales.form', ['flashSale' => $flashSale, 'products' => $this->products(), 'items' => $items]);
    }

    public function update(Request $request, FlashSale $flashSale): RedirectResponse
    {
        [$data, $items] = $this->validated($request, $flashSale);

        DB::transaction(function () use ($flashSale, $data, $items) {
            $flashSale->update($data);
            $this->syncItems($flashSale, $items);
        });

        return redirect()->route('admin.flash-sales.index')->with('success', 'Flash sale berhasil diperbarui.');
    }

    public function toggle(FlashSale $flashSale): RedirectResponse
    {
        $flashSale->update(['is_active' => ! $flashSale->is_active]);

        return back()->with('success', $flashSale->is_active ? 'Flash sale diaktifkan.' : 'Flash sale dinonaktifkan.');
    }

    public function destroy(FlashSale $flashSale): RedirectResponse
    {
        $flashSale->delete();

        return back()->with('success', 'Flash sale berhasil dihapus.');
    }

    private function products()
    {
        return Product::published()->orderBy('name')->get(['id', 'name', 'sku', 'price', 'sale_price', 'stock']);
    }

    /** @return array{0: array, 1: array<int, array{product_id:int, flash_price:float, quota:?int}>} */
    private function validated(Request $request, ?FlashSale $sale = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.flash_price' => ['required', 'numeric', 'min:1'],
            'items.*.quota' => ['nullable', 'integer', 'min:1', 'max:999999'],
        ], [
            'ends_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'items.required' => 'Tambahkan minimal satu produk.',
            'items.*.product_id.distinct' => 'Produk yang sama dipilih lebih dari sekali.',
            'items.*.flash_price.required' => 'Harga flash sale wajib diisi.',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['starts_at'] = Carbon::parse($data['starts_at']);
        $data['ends_at'] = Carbon::parse($data['ends_at']);

        $items = array_values($data['items']);
        unset($data['items']);

        $products = Product::whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');
        $sold = $sale ? $sale->items()->pluck('sold', 'product_id') : collect();
        $errors = [];

        foreach ($items as $i => $item) {
            $product = $products[$item['product_id']];
            if ((float) $item['flash_price'] >= $product->finalPrice()) {
                $errors["items.$i.flash_price"] = "Harga flash sale {$product->name} harus lebih murah dari harga jualnya (".rupiah($product->finalPrice()).').';
            }
            $alreadySold = (int) ($sold[$item['product_id']] ?? 0);
            if (! empty($item['quota']) && (int) $item['quota'] < $alreadySold) {
                $errors["items.$i.quota"] = "Kuota {$product->name} tidak boleh kurang dari yang sudah terjual ({$alreadySold}).";
            }
        }

        // Satu produk tidak boleh ada di dua flash sale aktif yang periodenya bertabrakan
        if ($data['is_active']) {
            $clash = FlashSaleItem::with('flashSale', 'product')
                ->whereIn('product_id', $products->keys())
                ->whereHas('flashSale', fn ($q) => $q->where('is_active', true)
                    ->when($sale, fn ($q) => $q->whereKeyNot($sale->id))
                    ->where('starts_at', '<', $data['ends_at'])
                    ->where('ends_at', '>', $data['starts_at']))
                ->get();
            foreach ($clash as $c) {
                $i = array_search($c->product_id, array_map('intval', array_column($items, 'product_id')), true);
                $errors["items.$i.product_id"] = "{$c->product->name} sudah ada di flash sale \"{$c->flashSale->title}\" pada periode yang bertabrakan.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [$data, array_map(fn ($it) => [
            'product_id' => (int) $it['product_id'],
            'flash_price' => (float) $it['flash_price'],
            'quota' => isset($it['quota']) && $it['quota'] !== '' ? (int) $it['quota'] : null,
        ], $items)];
    }

    /** Simpan daftar produk; item yang sudah ada mempertahankan jumlah terjual. */
    private function syncItems(FlashSale $sale, array $items): void
    {
        $keep = [];
        foreach ($items as $order => $item) {
            $row = $sale->items()->firstOrNew(['product_id' => $item['product_id']]);
            $row->fill(['flash_price' => $item['flash_price'], 'quota' => $item['quota'], 'sort_order' => $order]);
            $row->sold ??= 0;
            $row->save();
            $keep[] = $row->id;
        }
        $sale->items()->whereNotIn('id', $keep)->delete();
    }
}
