<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etam_hi_pp_ajuan', function (Blueprint $table) {
            // NULL menandai ajuan lama yang tidak melalui tahap kabid.
            $table->tinyInteger('verifikasi_kabid')->nullable()->default(null);
            $table->unsignedInteger('verifikasi_kabid_by')->nullable();
            $table->timestamp('verifikasi_kabid_at')->nullable();
            $table->text('keterangan_revisi_kabid')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('etam_hi_pp_ajuan', function (Blueprint $table) {
            $table->dropColumn([
                'verifikasi_kabid',
                'verifikasi_kabid_by',
                'verifikasi_kabid_at',
                'keterangan_revisi_kabid',
            ]);
        });
    }
};
