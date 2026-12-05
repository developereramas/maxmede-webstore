<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Banner slider beranda (tabel ws_banners):
     * - main  = Main Slider (slide besar di kiri)
     * - promo = Special Promotion (slide di kanan)
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();          // main | promo
            $table->string('tag')->nullable();            // teks kecil di atas judul (main)
            $table->string('badge')->nullable();          // label kecil berwarna (main)
            $table->string('title');
            $table->string('highlight')->nullable();      // bagian judul yang diwarnai (main)
            $table->string('subtitle')->nullable();       // sub judul (promo)
            $table->text('description')->nullable();
            $table->string('button_text')->nullable();
            $table->string('link_url')->nullable();       // /shop?... atau https://...
            $table->string('image');
            $table->string('text_theme', 10)->default('dark'); // dark = teks gelap, light = teks putih
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
