<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_integrasi', function (Blueprint $table) {
            if (! Schema::hasColumn('user_integrasi', 'kode_integrasi')) {
                $table->string('kode_integrasi', 50)->nullable()->after('username');
            }
            if (! Schema::hasColumn('user_integrasi', 'nama_instansi')) {
                $table->string('nama_instansi', 150)->nullable()->after('kode_integrasi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_integrasi', function (Blueprint $table) {
            if (Schema::hasColumn('user_integrasi', 'nama_instansi')) {
                $table->dropColumn('nama_instansi');
            }
            if (Schema::hasColumn('user_integrasi', 'kode_integrasi')) {
                $table->dropColumn('kode_integrasi');
            }
        });
    }
};
