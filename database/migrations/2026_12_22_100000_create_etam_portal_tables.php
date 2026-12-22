<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('etam_portal_settings')) {
            Schema::create('etam_portal_settings', function (Blueprint $table) {
                $table->id();
                $table->string('judul', 150);
                $table->string('judul_sorot', 150)->nullable(); // bagian judul berwarna emas
                $table->text('deskripsi')->nullable();
                $table->enum('bg_type', ['youtube', 'link', 'upload'])->default('youtube');
                $table->string('bg_youtube', 255)->nullable(); // ID video YouTube
                $table->string('bg_link', 500)->nullable();    // URL gambar / video
                $table->string('bg_file', 255)->nullable();    // path di disk public
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });

            DB::table('etam_portal_settings')->insert([
                'judul' => 'Portal Layanan',
                'judul_sorot' => 'Disnakertrans Kaltim',
                'deskripsi' => 'Satu pintu akses aplikasi layanan ketenagakerjaan dan transmigrasi Provinsi Kalimantan Timur.',
                'bg_type' => 'youtube',
                'bg_youtube' => 'hEUUDEcxolc',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('etam_portal_layanan')) {
            Schema::create('etam_portal_layanan', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 150);
                $table->string('singkatan', 50)->nullable();
                $table->string('slug', 180)->unique();
                $table->text('deskripsi')->nullable();
                $table->enum('logo_type', ['icon', 'upload'])->default('icon');
                $table->string('icon', 50)->nullable();
                $table->string('warna', 20)->default('#0b2a4a');
                $table->string('logo_file', 255)->nullable();
                $table->boolean('with_pages')->default(false);
                $table->enum('link_type', ['internal', 'external'])->default('external');
                $table->string('link', 500)->nullable();
                $table->unsignedInteger('urutan')->default(0);
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('etam_portal_layanan');
        Schema::dropIfExists('etam_portal_settings');
    }
};
