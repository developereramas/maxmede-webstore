<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Recipe;
use App\Models\Brand;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API publik read-only untuk front-end webstore.
 */
class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        $count = fn ($q) => $q->where('status', 'published');

        $categories = Category::where('is_active', true)->whereNull('parent_id')
            ->withCount(['products' => $count])
            ->with(['children' => fn ($q) => $q->where('is_active', true)->withCount(['products' => $count])->orderBy('sort_order')])
            ->orderBy('sort_order')->get()
            ->map(fn ($c) => $this->categoryData($c) + [
                'children' => $c->children->map(fn ($ch) => $this->categoryData($ch)),
            ]);

        return response()->json(['data' => $categories]);
    }

    public function brands(): JsonResponse
    {
        $brands = $this->brandQuery()->orderBy('name')->get()->map(fn ($b) => $this->brandData($b));

        return response()->json(['data' => $brands]);
    }

    /** Pesan promosi header (pojok kiri atas) yang sedang tayang. */
    public function announcements(): JsonResponse
    {
        $items = \App\Models\Announcement::live()->ordered()->get()
            ->map(fn ($a) => $a->only(['id', 'highlight', 'message', 'link_url', 'link_text']));

        return response()->json(['data' => $items]);
    }

    /** Detail satu brand (halaman brand di webstore). */
    public function brand(string $slug): JsonResponse
    {
        $brand = $this->brandQuery()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => $this->brandData($brand)]);
    }

    private function brandQuery()
    {
        return Brand::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('status', 'published')]);
    }

    private function brandData(Brand $b): array
    {
        return ['id' => $b->id, 'name' => $b->name, 'slug' => $b->slug, 'logo' => $b->logoUrl(), 'products_count' => $b->products_count];
    }

    public function products(Request $request): JsonResponse
    {
        $query = $this->listQuery()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('tags', 'like', "%{$s}%")))
            ->when($request->category, function ($q, $slugs) {
                // slug kategori (boleh beberapa, dipisah koma); sub-kategori ikut tercakup
                $ids = Category::whereIn('slug', explode(',', $slugs))->pluck('id');
                $ids = $ids->merge(Category::whereIn('parent_id', $ids)->pluck('id'));
                $q->whereIn('category_id', $ids);
            })
            ->when($request->brand, fn ($q, $slugs) => $q->whereHas('brand', fn ($b) => $b->whereIn('slug', explode(',', $slugs))))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->when($request->boolean('on_sale'), fn ($q) => $q->whereNotNull('sale_price')->where('sale_price', '>', 0))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
            ->when(is_numeric($request->min_price), fn ($q) => $q->whereRaw('COALESCE(NULLIF(sale_price, 0), price) >= ?', [$request->min_price]))
            ->when(is_numeric($request->max_price), fn ($q) => $q->whereRaw('COALESCE(NULLIF(sale_price, 0), price) <= ?', [$request->max_price]));

        match ($request->sort) {
            'price_asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) desc'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'rating' => $query->orderByDesc('reviews_avg_rating'),
            default => $query->latest(),
        };

        $products = $query->paginate(max(1, min((int) $request->input('per_page', 12), 48)));

        return response()->json([
            'data' => collect($products->items())->map(fn ($p) => $this->productData($p)),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function product(string $slug): JsonResponse
    {
        $product = $this->listQuery()->with('images', 'tax')->where('slug', $slug)->firstOrFail();

        $approved = $product->reviews()->where('is_approved', true);
        $breakdown = (clone $approved)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $reviews = (clone $approved)->with('user:id,name')->latest()->limit(20)->get()
            ->map(fn ($r) => [
                'rating' => $r->rating,
                'comment' => $r->comment,
                'user' => $r->user?->name ?? 'Pelanggan',
                'date' => $r->created_at->toIso8601String(),
            ]);

        $related = $this->listQuery()
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->inRandomOrder()->limit(6)->get()
            ->map(fn ($p) => $this->productData($p));

        // Harga flash sale hanya berlaku bila dibeli lewat halaman/bagian Flash Sale.
        // Di halaman produk cukup diberi info + link ke Flash Sale.
        $offer = FlashSaleItem::liveFor([$product->id])->get($product->id);

        return response()->json(['data' => $this->productData($product) + [
            'description' => $product->description,
            'weight' => $product->weight,
            'tags' => $product->tags ? array_map('trim', explode(',', $product->tags)) : [],
            'tax' => $product->tax ? ['name' => $product->tax->name, 'rate' => (float) $product->tax->rate] : null,
            'images' => collect([$product->thumbnailUrl()])->merge($product->images->map(fn ($i) => $i->url()))->values(),
            'rating_breakdown' => collect(range(5, 1))->mapWithKeys(fn ($n) => [$n => (int) ($breakdown[$n] ?? 0)]),
            'reviews' => $reviews,
            'related' => $related,
            'flash_offer' => $offer ? [
                'price' => (float) $offer->flash_price,
                'quota_left' => $offer->quotaLeft(),
                'ends_at' => $offer->flashSale->ends_at->toIso8601String(),
            ] : null,
        ]]);
    }

    public function settings(): JsonResponse
    {
        $keys = ['store_name', 'store_tagline', 'store_email', 'store_phone', 'store_whatsapp',
            'store_address', 'currency', 'shipping_flat_rate', 'free_shipping_min', 'bank_accounts'];
        $data = collect($keys)->mapWithKeys(fn ($k) => [$k => Setting::get($k)]);

        // Peta halaman Kontak: dari pengaturan, atau otomatis dari alamat toko (tanpa API key)
        $address = trim((string) $data['store_address']);
        $data['store_map_embed'] = Setting::get('store_map_embed')
            ?: ($address !== '' ? 'https://www.google.com/maps?q='.rawurlencode($address).'&output=embed' : null);
        $data['store_map_link'] = $address !== '' ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address) : null;

        // Pengiriman: "courier" = pilih kurir + ongkir RajaOngkir saat checkout, "flat" = ongkir flat
        $rajaOngkir = app(\App\Services\RajaOngkir::class);
        $data['shipping_mode'] = $rajaOngkir->enabled() ? 'courier' : 'flat';
        $data['shipping_couriers'] = $rajaOngkir->enabled()
            ? collect($rajaOngkir->couriers())->map(fn ($c) => \App\Services\RajaOngkir::COURIERS[$c])->values()
            : [];

        return response()->json(['data' => $data]);
    }

    /** Banner beranda yang sedang tayang: main (Main Slider) dan promo (Special Promotion). */
    public function banners(): JsonResponse
    {
        $banners = Banner::live()->ordered()->get()->groupBy('type');
        $map = fn (Banner $b) => [
            'id' => $b->id,
            'tag' => $b->tag,
            'badge' => $b->badge,
            'title' => $b->title,
            'highlight' => $b->highlight,
            'subtitle' => $b->subtitle,
            'description' => $b->description,
            'button_text' => $b->button_text,
            'link_url' => $b->link_url,
            'image' => $b->imageUrl(),
            'text_theme' => $b->text_theme,
        ];

        return response()->json(['data' => [
            'main' => ($banners['main'] ?? collect())->map($map)->values(),
            'promo' => ($banners['promo'] ?? collect())->map($map)->values(),
        ]]);
    }

    /**
     * Flash sale untuk halaman /flash-sale dan beranda: yang sedang berlangsung (paling cepat berakhir),
     * atau bila tidak ada, yang terdekat akan dimulai. data = null bila tidak ada keduanya.
     */
    public function flashSale(): JsonResponse
    {
        $sale = FlashSale::live()->orderBy('ends_at')->first() ?? FlashSale::upcoming()->orderBy('starts_at')->first();
        if (! $sale) {
            return response()->json(['data' => null, 'server_time' => now()->toIso8601String()]);
        }

        $items = $sale->items()->with('flashSale')->get()->keyBy('product_id');
        $products = $this->listQuery()->whereIn('id', $items->keys())->get()->keyBy('id');

        return response()->json([
            'data' => [
                'id' => $sale->id,
                'title' => $sale->title,
                'description' => $sale->description,
                'starts_at' => $sale->starts_at->toIso8601String(),
                'ends_at' => $sale->ends_at->toIso8601String(),
                'is_live' => $sale->isLive(),
                // urutan mengikuti admin; produk yang tidak published dilewati
                'products' => $items->filter(fn ($i) => $products->has($i->product_id))
                    ->map(fn ($i) => $this->productData($products[$i->product_id], $i))->values(),
            ],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /** Video resep aktif untuk slider di posisi Special Promotion beranda. */
    public function recipes(): JsonResponse
    {
        $recipes = Recipe::active()->ordered()->get()->map(fn (Recipe $r) => [
            'id' => $r->id,
            'title' => $r->title,
            'description' => $r->description,
            'video' => $r->videoUrl(),
            'poster' => $r->posterUrl(),
            'button_text' => $r->button_text,
            'link_url' => $r->link_url,
        ]);

        return response()->json(['data' => $recipes]);
    }

    /** Popup promosi yang sedang tayang (urutan terkecil), atau null. */
    public function popup(): JsonResponse
    {
        $popup = \App\Models\PromoPopup::live()->ordered()->first();

        return response()->json(['data' => $popup?->toApi()]);
    }

    private function listQuery(): Builder
    {
        return Product::published()->with('category', 'brand')
            ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('is_approved', true)]);
    }

    private function categoryData(Category $c): array
    {
        return [
            'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug,
            'image' => $c->imageUrl(), 'products_count' => $c->products_count ?? 0,
        ];
    }

    /**
     * Data produk untuk webstore. $flashItem hanya diisi oleh endpoint Flash Sale: harga flash sale
     * (dan kuotanya) khusus untuk pembelian lewat Flash Sale, bukan untuk daftar produk biasa.
     */
    private function productData(Product $p, ?FlashSaleItem $flashItem = null): array
    {
        $onSale = $p->sale_price !== null && $p->sale_price > 0 && $p->sale_price < $p->price;
        $live = $flashItem && $flashItem->flashSale?->isLive() && $flashItem->isAvailable();
        $final = $live ? min((float) $flashItem->flash_price, $p->finalPrice()) : $p->finalPrice();

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'sku' => $p->sku,
            'unit' => $p->unit,
            'short_description' => $p->short_description,
            'price' => (float) $p->price,
            'sale_price' => $onSale ? (float) $p->sale_price : null,
            'final_price' => $final,
            'discount_percent' => $p->price > 0 && $final < $p->price ? (int) round((1 - $final / $p->price) * 100) : 0,
            'stock' => $p->stock,
            'in_stock' => $p->stock > 0,
            'is_featured' => $p->is_featured,
            'thumbnail' => $p->thumbnailUrl(),
            'rating' => round((float) $p->reviews_avg_rating, 1),
            'reviews_count' => (int) $p->reviews_count,
            'category' => $p->category ? ['name' => $p->category->name, 'slug' => $p->category->slug] : null,
            'brand' => $p->brand ? ['name' => $p->brand->name, 'slug' => $p->brand->slug] : null,
            'shopee_url' => $p->shopee_url,
            'tiktok_url' => $p->tiktok_url,
            // Flash sale yang sedang berlangsung untuk produk ini (null bila tidak ada)
            'flash_sale' => $flashItem ? [
                'is_live' => $live,
                'price' => (float) $flashItem->flash_price,
                'quota' => $flashItem->quota,
                'sold' => $flashItem->sold,
                'quota_left' => $flashItem->quotaLeft(),
                'starts_at' => $flashItem->flashSale->starts_at->toIso8601String(),
                'ends_at' => $flashItem->flashSale->ends_at->toIso8601String(),
            ] : null,
        ];
    }
}
