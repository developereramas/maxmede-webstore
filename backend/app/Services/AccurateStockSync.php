<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sinkron stok produk webstore dari Accurate Online.
 *
 *   stok webstore = stok tersedia di gudang Accurate (SKU = no. barang)
 *                   - jumlah di pesanan webstore yang belum dikirim (pending / diproses)
 *
 * Pesanan yang belum dikirim dikurangkan karena biasanya belum dicatat di Accurate,
 * sehingga barangnya tidak terjual dua kali. Bisa dimatikan di pengaturan.
 */
class AccurateStockSync
{
    /** Status pesanan yang dianggap belum tercatat keluar di Accurate. */
    public const OPEN_STATUSES = ['pending', 'processing'];

    public const INTERVALS = [5 => 'Setiap 5 menit', 15 => 'Setiap 15 menit', 30 => 'Setiap 30 menit', 60 => 'Setiap 1 jam', 0 => 'Manual saja'];

    /** jeda antar permintaan (Accurate membatasi ±8 permintaan/detik) */
    public int $throttleMs = 200;

    public function __construct(private Accurate $accurate) {}

    public function subtractOpenOrders(): bool
    {
        return Setting::get('accurate_subtract_open_orders', '1') === '1';
    }

    public function interval(): int
    {
        return (int) Setting::get('accurate_sync_interval', 15);
    }

    /** Sudah waktunya sinkron otomatis? (dipakai penjadwal) */
    public function due(): bool
    {
        if (! $this->accurate->stockSyncEnabled() || $this->interval() <= 0) {
            return false;
        }
        $last = $this->lastResult()['at'] ?? null;

        return ! $last || Carbon::parse($last)->diffInMinutes(now()) >= $this->interval() - 0.5;
    }

    public function lastResult(): array
    {
        return json_decode((string) Setting::get('accurate_last_sync'), true) ?: [];
    }

    /**
     * @param  Collection<int, Product>|null  $products  null = semua produk ber-SKU
     * @return array{at:string, warehouse:string, total:int, updated:int, failed:int, errors:array<int,string>, changes:array<int,array>}
     */
    public function sync(?Collection $products = null): array
    {
        $all = $products === null; // hanya sinkron penuh yang dicatat sebagai "sinkron terakhir"
        $products ??= Product::whereNotNull('sku')->where('sku', '!=', '')->orderBy('id')->get();
        $warehouse = $this->accurate->warehouse();
        $result = ['at' => now()->toIso8601String(), 'warehouse' => $warehouse, 'total' => $products->count(),
            'updated' => 0, 'failed' => 0, 'errors' => [], 'changes' => []];

        foreach ($products->values() as $i => $product) {
            if ($i > 0 && $this->throttleMs > 0) {
                usleep($this->throttleMs * 1000);
            }

            try {
                $available = (int) floor($this->accurate->availableStock($product->sku, $warehouse));
            } catch (Throwable $e) {
                $message = $this->friendly($e->getMessage(), $product->sku, $warehouse);
                $product->forceFill(['accurate_sync_error' => mb_substr($message, 0, 250)])->save();
                $result['failed']++;
                $result['errors'][] = "{$product->name} ({$product->sku}): {$message}";

                continue;
            }

            $change = DB::transaction(function () use ($product, $available) {
                $locked = Product::withTrashed()->lockForUpdate()->find($product->id);
                $reserved = $this->subtractOpenOrders() ? $this->openOrderQuantity($locked->id) : 0;
                $stock = max(0, $available - $reserved);
                $before = $locked->stock;
                $locked->forceFill([
                    'stock' => $stock,
                    'accurate_stock' => $available,
                    'accurate_synced_at' => now(),
                    'accurate_sync_error' => null,
                ])->save();

                return ['sku' => $locked->sku, 'name' => $locked->name, 'before' => $before, 'accurate' => $available, 'reserved' => $reserved, 'stock' => $stock];
            });

            $result['updated']++;
            if ($change['before'] !== $change['stock']) {
                $result['changes'][] = $change;
            }
        }

        if ($result['failed']) {
            Log::warning('Sinkron stok Accurate: '.$result['failed'].' produk gagal', $result['errors']);
        }
        if ($all) {
            Setting::put(['accurate_last_sync' => json_encode($result, JSON_UNESCAPED_UNICODE)]);
        }

        return $result;
    }

    /** Jumlah produk di pesanan webstore yang belum dikirim. */
    public function openOrderQuantity(int $productId): int
    {
        return (int) OrderItem::where('product_id', $productId)
            ->whereHas('order', fn ($q) => $q->whereIn('status', self::OPEN_STATUSES))
            ->sum('quantity');
    }

    private function friendly(string $message, string $sku, string $warehouse): string
    {
        $lower = mb_strtolower($message);
        if (str_contains($lower, 'tidak ditemukan') || str_contains($lower, 'not found') || str_contains($lower, 'tidak ada')) {
            return "SKU {$sku} tidak ditemukan di Accurate (atau tidak ada di {$warehouse}).";
        }

        return $message;
    }
}
