<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etam_blk', function (Blueprint $table) {
            $table->unsignedBigInteger('bkk_id')->nullable()->after('kabkota_id');
            $table->index('bkk_id');
        });
    }

    public function down(): void
    {
        Schema::table('etam_blk', function (Blueprint $table) {
            $table->dropIndex(['bkk_id']);
            $table->dropColumn('bkk_id');
        });
    }
};
