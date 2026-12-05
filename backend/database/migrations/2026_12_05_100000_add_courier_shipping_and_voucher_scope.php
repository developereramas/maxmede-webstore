<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Jenis voucher (scope): potongan harga produk, potongan total transaksi, potongan ongkos kirim.
 * - Kurir pengiriman via RajaOngkir: ID kecamatan tujuan di alamat & pesanan, layanan kurir, potongan ongkir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('scope', 20)->default('order')->after('type'); // product | order | shipping
        });

        // Produk yang mendapat voucher potongan harga produk (kosong = semua produk)
        Schema::create('coupon_product', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->primary(['coupon_id', 'product_id']);
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->unsignedInteger('destination_id')->nullable()->after('postal_code'); // ID tujuan RajaOngkir
            $table->string('destination_label')->nullable()->after('destination_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('shipping_discount', 15, 2)->default(0)->after('shipping_cost');
            $table->string('shipping_service', 100)->nullable()->after('shipping_courier');
            $table->string('shipping_etd', 50)->nullable()->after('shipping_service');
            $table->unsignedInteger('shipping_destination_id')->nullable()->after('shipping_etd');
            $table->unsignedInteger('shipping_weight')->nullable()->after('shipping_destination_id'); // gram
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_discount', 'shipping_service', 'shipping_etd', 'shipping_destination_id', 'shipping_weight']);
        });
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn(['destination_id', 'destination_label']);
        });
        Schema::dropIfExists('coupon_product');
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('scope');
        });
    }
};
