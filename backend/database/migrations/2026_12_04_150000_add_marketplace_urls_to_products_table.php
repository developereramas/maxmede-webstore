<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Link produk yang sama di marketplace (Shopee & TikTok Shop), per produk. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('shopee_url', 500)->nullable()->after('tags');
            $table->string('tiktok_url', 500)->nullable()->after('shopee_url');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['shopee_url', 'tiktok_url']);
        });
    }
};
