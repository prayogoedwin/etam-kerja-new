<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etam_blk_pelatihan_peserta', function (Blueprint $table) {
            $table->string('hasil_wawancara', 30)->nullable()->after('alasan_status');
        });

        Schema::table('etam_blk_pelatihan_peserta_perusahaan', function (Blueprint $table) {
            $table->string('hasil_wawancara', 30)->nullable()->after('alasan_status');
        });
    }

    public function down(): void
    {
        Schema::table('etam_blk_pelatihan_peserta', function (Blueprint $table) {
            $table->dropColumn('hasil_wawancara');
        });

        Schema::table('etam_blk_pelatihan_peserta_perusahaan', function (Blueprint $table) {
            $table->dropColumn('hasil_wawancara');
        });
    }
};
