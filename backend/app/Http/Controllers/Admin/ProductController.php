<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Tax;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with('category', 'brand')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")))
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(20)->withQueryString();

        $categories = Category::orderBy('name')->get();

        $accurateSync = app(\App\Services\Accurate::class)->stockSyncEnabled();

        return view('admin.products.index', compact('products', 'categories', 'accurateSync'));
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product(['status' => 'draft', 'unit' => 'pcs', 'stock' => 0])));
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($this->validated($request));
        $this->storeGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil ditambahkan.'.$this->syncStock($product));
    }

    public function show(Product $product): View
    {
        $product->load('category', 'brand', 'tax', 'images');
        $reviews = $product->reviews()->with('user')->latest()->limit(10)->get();
        $sold = (int) $product->orderItems()->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))->sum('quantity');

        return view('admin.products.show', compact('product', 'reviews', 'sold'));
    }

    public function edit(Product $product): View
    {
        $product->load('images');

        return view('admin.products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        if (isset($data['thumbnail']) && $product->thumbnail) {
            Storage::disk('public')->delete($product->thumbnail);
        }
        $skuChanged = $product->sku !== $data['sku'];
        $product->update($data);
        $this->storeGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.'.($skuChanged ? $this->syncStock($product) : ''));
    }

    public function destroy(Product $product): RedirectResponse
    {
        // Soft delete: riwayat pesanan tetap utuh.
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('success', 'Gambar dihapus.');
    }

    /** Produk baru / SKU berubah: langsung ambil stoknya dari Accurate (bila sinkron aktif). */
    private function syncStock(Product $product): string
    {
        if (! app(\App\Services\Accurate::class)->stockSyncEnabled()) {
            return '';
        }
        $r = app(\App\Services\AccurateStockSync::class)->sync(collect([$product]));

        return $r['failed']
            ? ' Stok Accurate belum terambil: '.($r['errors'][0] ?? 'gagal').'.'
            : ' Stok dari Accurate: '.$product->fresh()->stock.'.';
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'taxes' => Tax::where('is_active', true)->orderBy('name')->get(),
            'accurateSync' => app(\App\Services\Accurate::class)->stockSyncEnabled(),
            'accurateWarehouse' => app(\App\Services\Accurate::class)->warehouse(),
        ];
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product)],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'tax_id' => ['nullable', 'exists:taxes,id'],
            'unit' => ['required', 'string', 'max:30'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            // Sinkron Accurate aktif: stok mengikuti Accurate, isian manual diabaikan
            'stock' => app(\App\Services\Accurate::class)->stockSyncEnabled() ? ['nullable'] : ['required', 'integer'],
            'weight' => ['nullable', 'integer', 'min:0'],
            'tags' => ['nullable', 'string', 'max:255'],
            // Link produk di marketplace, tampil sebagai ikon Shopee / TikTok Shop di kartu produk webstore
            'shopee_url' => ['nullable', 'url:https', 'max:500'],
            'tiktok_url' => ['nullable', 'url:https', 'max:500'],
            'status' => ['required', Rule::in(array_keys(Product::STATUSES))],
            'thumbnail' => ['nullable', 'image', 'max:2048'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'max:2048'],
        ], [
            'shopee_url.url' => 'Link Shopee harus berupa URL lengkap yang diawali https://',
            'tiktok_url.url' => 'Link TikTok Shop harus berupa URL lengkap yang diawali https://',
        ]);

        if (app(\App\Services\Accurate::class)->stockSyncEnabled()) {
            unset($data['stock']); // produk baru mulai 0, terisi saat sinkron berikutnya
        }
        $data['slug'] = Str::slug(($data['slug'] ?? null) ?: $data['name']);
        $data['weight'] = $data['weight'] ?? 0;
        $data['is_featured'] = $request->boolean('is_featured');
        unset($data['images']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('products', 'public');
        } else {
            unset($data['thumbnail']);
        }

        return $data;
    }

    private function storeGallery(Request $request, Product $product): void
    {
        $order = (int) $product->images()->max('sort_order');
        foreach ($request->file('images', []) as $file) {
            $product->images()->create([
                'path' => $file->store('products/gallery', 'public'),
                'sort_order' => ++$order,
            ]);
        }
    }
}
