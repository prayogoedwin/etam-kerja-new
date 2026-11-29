<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etam_pjk3_suket_riwayat', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('suket_id');
            $table->string('aksi', 50);
            $table->unsignedTinyInteger('dari_status')->nullable();
            $table->unsignedTinyInteger('ke_status')->nullable();
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->foreign('suket_id')->references('id')->on('etam_pjk3_suket')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['suket_id', 'created_at']);
        });

        // Status lama 4 = TTD Kadis/Selesai → 7 (beri ruang 4–6 untuk rantai persetujuan)
        DB::table('etam_pjk3_suket')->where('status', 4)->update(['status' => 7]);
    }

    public function down(): void
    {
        DB::table('etam_pjk3_suket')->where('status', 7)->update(['status' => 4]);
        Schema::dropIfExists('etam_pjk3_suket_riwayat');
    }
};
