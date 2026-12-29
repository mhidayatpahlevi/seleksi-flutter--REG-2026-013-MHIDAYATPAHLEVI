<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jam_kerja', function (Blueprint $table): void {
            $table->id();
            $table->time('masuk');
            $table->time('pulang');
            $table->unsignedSmallInteger('toleransi');
        });
        DB::table('jam_kerja')->insert(['masuk' => '08:00', 'pulang' => '16:00', 'toleransi' => 15]);
        Schema::table('presensi', function (Blueprint $table): void {
            $table->time('jadwal_pulang')->nullable();
            $table->boolean('pulang_awal')->nullable();
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::table('presensi', function (Blueprint $table): void {
            $table->dropIndex(['tanggal']);
            $table->dropColumn(['jadwal_pulang', 'pulang_awal']);
        });
        Schema::dropIfExists('jam_kerja');
    }
};
