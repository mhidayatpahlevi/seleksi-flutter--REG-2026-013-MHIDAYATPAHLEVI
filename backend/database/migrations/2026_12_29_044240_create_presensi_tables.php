<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('pegawai');
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestampTz('token_expires_at')->nullable();
        });
        Schema::create('unit_kerja', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_unit', 150)->unique();
            $table->timestampsTz();
        });
        Schema::create('pegawai', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja');
            $table->string('nip', 30)->unique();
            $table->string('nama', 150);
            $table->string('jabatan', 100);
            $table->string('foto')->nullable();
            $table->timestampsTz();
        });
        Schema::create('presensi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->date('tanggal');
            $table->timestampTz('jam_masuk');
            $table->timestampTz('jam_pulang')->nullable();
            $table->string('status', 30)->default('hadir');
            $table->timestampsTz();
            $table->unique(['pegawai_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('unit_kerja');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['token_hash']);
            $table->dropColumn(['role', 'token_hash', 'token_expires_at']);
        });
    }
};
