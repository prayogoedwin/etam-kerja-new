<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etam_blk_pelatihan_petugas_eksternal', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('blk_pelatihan_id');
            $table->string('nama', 255);
            $table->string('username', 100);
            $table->string('kode_akses', 6);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['blk_pelatihan_id', 'username'], 'blk_petugas_username_idx');
        });

        Schema::table('etam_blk_pelatihan_peserta', function (Blueprint $table) {
            $table->unsignedInteger('wawancara_petugas_id')->nullable()->after('hasil_wawancara');
        });

        Schema::table('etam_blk_pelatihan_peserta_perusahaan', function (Blueprint $table) {
            $table->unsignedInteger('wawancara_petugas_id')->nullable()->after('hasil_wawancara');
        });
    }

    public function down(): void
    {
        Schema::table('etam_blk_pelatihan_peserta', function (Blueprint $table) {
            $table->dropColumn('wawancara_petugas_id');
        });

        Schema::table('etam_blk_pelatihan_peserta_perusahaan', function (Blueprint $table) {
            $table->dropColumn('wawancara_petugas_id');
        });

        Schema::dropIfExists('etam_blk_pelatihan_petugas_eksternal');
    }
};
