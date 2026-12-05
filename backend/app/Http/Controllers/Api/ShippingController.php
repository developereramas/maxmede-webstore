<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartPricing;
use App\Services\RajaOngkir;
use App\Services\ShippingException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cek ongkir kurir (RajaOngkir) untuk halaman checkout & alamat. Butuh login agar kuota API tidak disalahgunakan. */
class ShippingController extends Controller
{
    public function __construct(private RajaOngkir $rajaOngkir) {}

    /** Cari kecamatan / kelurahan tujuan. */
    public function destinations(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['required', 'string', 'min:3', 'max:100']]);

        if (! $this->rajaOngkir->enabled()) {
            return response()->json(['data' => [], 'enabled' => false]);
        }

        try {
            return response()->json(['data' => $this->rajaOngkir->searchDestinations($data['search']), 'enabled' => true]);
        } catch (ShippingException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    /** Daftar layanan kurir + ongkir untuk isi keranjang ke tujuan tertentu. */
    public function rates(Request $request, CartPricing $pricing): JsonResponse
    {
        $data = $request->validate([
            'destination_id' => ['required', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.flash' => ['nullable', 'boolean'],
        ]);

        if (! $this->rajaOngkir->enabled()) {
            return response()->json(['message' => 'Pengiriman kurir belum diatur oleh toko.'], 422);
        }

        // Berat & subtotal dihitung dari database, bukan dari browser
        $quote = $pricing->quote($data['items']);

        try {
            $rates = $this->rajaOngkir->rates($data['destination_id'], $quote['weight']);
        } catch (ShippingException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'data' => $rates,
            'weight' => $quote['weight'],
            'free_shipping' => $quote['shipping_info']['free'],
        ]);
    }
}
