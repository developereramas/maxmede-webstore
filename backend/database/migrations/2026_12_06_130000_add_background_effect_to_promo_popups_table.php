<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Animasi latar popup promosi (salju natal, kembang api, konfeti, dll.). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_popups', function (Blueprint $table) {
            $table->string('background_effect', 20)->default('none')->after('music_volume');
            $table->string('effect_density', 10)->default('normal')->after('background_effect'); // light | normal | heavy
        });
    }

    public function down(): void
    {
        Schema::table('promo_popups', function (Blueprint $table) {
            $table->dropColumn(['background_effect', 'effect_density']);
        });
    }
};
