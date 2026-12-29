<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PresensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_pegawai(): void
    {
        $this->travelTo(now('Asia/Jakarta')->startOfDay()->addHours(8));
        $this->getJson('/api/v1/me')->assertUnauthorized();
        foreach (['ana', 'budi'] as $index => $nama) {
            $email = $nama.'@example.com';
            $this->artisan('pegawai:buat', ['email' => $email, 'nip' => '001'.$index, 'nama' => $nama, 'jabatan' => 'Staf', 'unit' => 'IT'])->expectsQuestion('Password', 'Rahasia12345')->assertSuccessful();
            $this->postJson('/api/v1/login', compact('email') + ['password' => 'salah'])->assertUnauthorized();
            $token = $this->postJson('/api/v1/login', compact('email') + ['password' => 'Rahasia12345'])->assertOk()->json('token');
            $this->withToken($token);
            $this->getJson('/api/v1/me')->assertJsonPath('data.nama', $nama);
            $this->getJson('/api/v1/presensi')->assertJsonCount(0, 'data');
            $this->getJson('/api/v1/presensi/hari-ini')->assertJsonPath('aksi', 'masuk')->assertJsonPath('data', null)->assertJsonCount(0, 'riwayat_bulan_ini')->assertJsonPath('jadwal.toleransi', 15);
            $this->postJson('/api/v1/presensi/pulang')->assertConflict()->assertJsonPath('message', 'Belum presensi masuk hari ini.');
            $this->postJson('/api/v1/presensi/masuk')->assertCreated()->assertJsonPath('aksi', 'pulang');
            $this->postJson('/api/v1/presensi/masuk')->assertConflict()->assertJsonPath('message', 'Sudah presensi masuk hari ini.');
            $this->getJson('/api/v1/presensi/hari-ini')->assertJsonPath('data.status', 'hadir')->assertJsonPath('aksi', 'pulang');
            $this->postJson('/api/v1/presensi/pulang')->assertOk();
            $this->postJson('/api/v1/presensi/pulang')->assertConflict()->assertJsonPath('message', 'Sudah presensi pulang hari ini.');
            $this->getJson('/api/v1/presensi/hari-ini')->assertJsonPath('aksi', null)->assertJsonCount(1, 'riwayat_bulan_ini')->assertJsonStructure(['waktu_server', 'jadwal' => ['masuk', 'pulang']]);
            $this->getJson('/api/v1/presensi')->assertJsonCount(1, 'data');
            $this->postJson('/api/v1/logout')->assertNoContent();
            $this->getJson('/api/v1/me')->assertUnauthorized();
        }
    }

    public function test_gagal_simpan_dibatalkan_dan_bisa_dicoba_lagi(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Simulasi trigger menggunakan SQLite.');
        }
        $this->travelTo(now('Asia/Jakarta')->startOfDay()->addHours(9));
        $this->artisan('pegawai:buat', ['email' => 'test@example.org', 'nip' => '009', 'nama' => 'Rani', 'jabatan' => 'Staf', 'unit' => 'TI'])->expectsQuestion('Password', 'Rahasia12345')->assertSuccessful();
        $token = $this->postJson('/api/v1/login', ['email' => 'test@example.org', 'password' => 'Rahasia12345'])->json('token');
        $this->withToken($token);

        foreach (['masuk' => 'INSERT', 'pulang' => 'UPDATE'] as $aksi => $sql) {
            DB::unprepared("CREATE TEMP TRIGGER gagal AFTER $sql ON presensi BEGIN SELECT RAISE(FAIL, 'simulasi gagal'); END");
            $this->postJson('/api/v1/presensi/'.$aksi)->assertStatus(503)->assertExactJson(['message' => 'Penyimpanan presensi tidak dapat dikonfirmasi. Periksa status presensi sebelum mencoba lagi.']);
            $this->getJson('/api/v1/presensi/hari-ini')->assertJsonPath('aksi', $aksi);
            DB::unprepared('DROP TRIGGER gagal');
            $this->postJson('/api/v1/presensi/'.$aksi)->assertSuccessful();
            $before = DB::table('presensi')->first();
            $this->travel(1)->second();
            $this->postJson('/api/v1/presensi/'.$aksi)->assertConflict();
            $this->assertEquals($before, DB::table('presensi')->first());
        }
    }
}
