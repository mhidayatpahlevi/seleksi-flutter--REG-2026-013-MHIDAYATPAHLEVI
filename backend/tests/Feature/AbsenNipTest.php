<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AbsenNipTest extends TestCase
{
    use RefreshDatabase;

    public function test_absen_nip_di_perangkat_admin(): void
    {
        $this->postJson('/absen/cari', ['nip' => '001'])->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/admin/absen')->assertForbidden();
        $this->artisan('pegawai:buat', ['email' => 'sari@example.org', 'nama' => 'Sari', 'unit' => 'TI', 'jabatan' => 'Staf', 'nip' => '001'])->expectsQuestion('Password', 'Rahasia12345')->assertSuccessful();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/absen')->assertRedirect('/absen');
        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirect('/');
        $this->get('/absen')->assertOk()->assertSee('NIP');
        $this->postJson('/absen/cari', ['nip' => 'invalid'])->assertNotFound();
        $input = ['nip' => '001'];
        $lookup = $this->postJson('/absen/cari', $input)->assertOk()->assertJsonPath('nama', 'Sari')->assertJsonPath('aksi', 'masuk')->assertJsonMissingPath('email');
        $input['tanggal'] = $lookup->json('tanggal');
        $this->postJson('/absen', $input + ['aksi' => 'pulang'])->assertConflict();
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TEMP TRIGGER gagal_nip AFTER INSERT ON presensi BEGIN SELECT RAISE(FAIL, 'simulasi gagal'); END");
            $this->postJson('/absen', $input + ['aksi' => 'masuk'])->assertStatus(503)->assertDontSee('simulasi gagal');
            $this->assertDatabaseCount('presensi', 0);
            DB::unprepared('DROP TRIGGER gagal_nip');
        }
        $this->postJson('/absen', $input + ['aksi' => 'masuk'])->assertOk();
        $this->postJson('/absen', $input + ['aksi' => 'masuk'])->assertConflict();
        $this->postJson('/absen/cari', ['nip' => '001'])->assertJsonPath('aksi', 'pulang');
        $this->postJson('/absen', $input + ['aksi' => 'pulang'])->assertOk();
        $this->postJson('/absen/cari', ['nip' => '001'])->assertJsonPath('aksi', null);
        $this->assertDatabaseCount('presensi', 1);
        $this->post('/absen/tutup')->assertRedirect('/');
        $this->postJson('/absen/cari', ['nip' => '001'])->assertForbidden();
    }
}
