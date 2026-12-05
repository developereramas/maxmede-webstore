<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sinkron stok produk dengan Accurate Online (berdasarkan SKU = no. barang Accurate). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('accurate_stock')->nullable()->after('stock');       // stok tersedia di gudang Accurate
            $table->timestamp('accurate_synced_at')->nullable()->after('accurate_stock');
            $table->string('accurate_sync_error')->nullable()->after('accurate_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['accurate_stock', 'accurate_synced_at', 'accurate_sync_error']);
        });
    }
};
