<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pesan promosi di pojok kiri atas header webstore (bisa diklik, bergantian bila lebih dari satu). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('highlight', 100)->nullable(); // teks tebal di depan, mis. "Promo 12.12!"
            $table->string('message', 255);
            $table->string('link_url', 255)->nullable();  // "/shop?on_sale=1" atau "https://..."
            $table->string('link_text', 50)->nullable();  // mis. "Belanja sekarang"
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Pesan awal = teks sambutan yang selama ini tampil, kini bisa diklik ke halaman Shop
        DB::table('announcements')->insert([
            'highlight' => 'Selamat datang di Max Mede!',
            'message' => 'Gratis ongkir untuk belanja min. Rp 250.000',
            'link_url' => '/shop',
            'link_text' => 'Belanja sekarang',
            'is_active' => true,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
