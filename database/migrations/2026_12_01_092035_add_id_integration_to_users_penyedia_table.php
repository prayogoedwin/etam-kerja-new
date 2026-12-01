<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users_penyedia', function (Blueprint $table) {
            if (! Schema::hasColumn('users_penyedia', 'id_integration')) {
                $table->unsignedBigInteger('id_integration')->nullable()->after('posted_by');
                $table->index('id_integration');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users_penyedia', function (Blueprint $table) {
            if (Schema::hasColumn('users_penyedia', 'id_integration')) {
                $table->dropIndex(['id_integration']);
                $table->dropColumn('id_integration');
            }
        });
    }
};
