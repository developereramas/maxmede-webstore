<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Popup promosi webstore: gambar atau video, opsional musik latar, dengan jadwal & frekuensi tayang. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_popups', function (Blueprint $table) {
            $table->id();
            $table->string('title');                          // nama internal / judul (opsional ditampilkan)
            $table->boolean('show_title')->default(false);
            $table->string('media_type', 10)->default('image'); // image | video
            $table->string('image')->nullable();
            $table->string('video')->nullable();
            $table->string('poster')->nullable();             // sampul video sebelum dimuat
            $table->string('music')->nullable();              // musik latar (mp3/m4a/ogg/wav)
            $table->unsignedTinyInteger('music_volume')->default(60); // 0-100
            $table->string('button_text', 50)->nullable();
            $table->string('link_url')->nullable();
            $table->string('display_on', 10)->default('home'); // home | all
            $table->string('frequency', 10)->default('session'); // always | session | daily | once
            $table->unsignedSmallInteger('delay_seconds')->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_popups');
    }
};
