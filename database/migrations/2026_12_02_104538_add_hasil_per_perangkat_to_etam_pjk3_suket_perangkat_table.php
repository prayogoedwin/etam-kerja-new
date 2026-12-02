<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etam_pjk3_suket_perangkat', function (Blueprint $table) {
            $table->unsignedTinyInteger('is_layak')->nullable()->after('lokasi');
            $table->text('narasi_uji')->nullable()->after('is_layak');
            $table->text('hasil_analisis')->nullable()->after('narasi_uji');
            $table->text('rekomendasi')->nullable()->after('hasil_analisis');
        });
    }

    public function down(): void
    {
        Schema::table('etam_pjk3_suket_perangkat', function (Blueprint $table) {
            $table->dropColumn(['is_layak', 'narasi_uji', 'hasil_analisis', 'rekomendasi']);
        });
    }
};
