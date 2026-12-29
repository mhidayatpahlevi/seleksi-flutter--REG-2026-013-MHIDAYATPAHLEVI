<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JamKerjaTest extends TestCase
{
    use RefreshDatabase;

    public function test_jadwal_rekap_dan_unit(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/rekap')->assertForbidden();
        $this->put('/admin/jam-kerja')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/jam-kerja')->assertOk();
        $this->put('/admin/jam-kerja', ['masuk' => '09:00', 'pulang' => '09:15', 'toleransi' => 15])->assertSessionHasErrors('toleransi');
        $this->put('/admin/jam-kerja', ['masuk' => '09:00', 'pulang' => '08:00', 'toleransi' => 0])->assertSessionHasErrors('pulang');
        $this->artisan('pegawai:buat', ['email' => 'sari@example.org', 'nama' => 'Sari', 'nip' => '001', 'jabatan' => 'Staf', 'unit' => 'TI'])->expectsQuestion('Password', 'Rahasia12345')->assertSuccessful();
        $unit = DB::table('unit_kerja')->value('id');
        $this->delete("/admin/unit-kerja/$unit")->assertSessionHasErrors('unit');
        $this->post('/admin/unit-kerja', ['nama_unit' => 'Baru']);
        $id = DB::table('unit_kerja')->where('nama_unit', 'Baru')->value('id');
        $url = "/admin/unit-kerja/$id";
        $this->get("$url/edit")->assertOk()->assertSee('Baru');
        $this->put($url, ['nama_unit' => 'TI'])->assertSessionHasErrors('nama_unit');
        $this->put($url, ['nama_unit' => 'Humas'])->assertRedirect('/admin/unit-kerja');
        $this->assertDatabaseHas('unit_kerja', ['nama_unit' => 'Humas']);
        $this->delete($url)->assertRedirect('/admin/unit-kerja');
        $this->assertDatabaseMissing('unit_kerja', ['id' => $id]);
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 5, 1)->setTime(8, 15, 59));
        $token = $this->postJson('/api/v1/login', ['email' => 'sari@example.org', 'password' => 'Rahasia12345'])->json('token');
        $this->withToken($token)->postJson('/api/v1/presensi/masuk')->assertCreated()->assertJsonPath('data.status', 'hadir');
        $this->travel(1)->day();
        $this->travel(1)->second();
        $this->postJson('/api/v1/presensi/masuk')->assertCreated()->assertJsonPath('data.status', 'terlambat');
        $this->put('/admin/jam-kerja', ['masuk' => '09:00', 'pulang' => '14:00', 'toleransi' => 0])->assertRedirect('/admin/jam-kerja');
        $this->travelTo(now('Asia/Jakarta')->setTime(15, 0));
        $this->postJson('/api/v1/presensi/pulang')->assertOk()->assertJsonPath('data.status', 'terlambat');
        $this->travelTo(now('Asia/Jakarta')->addDay()->setTime(8, 30));
        $this->postJson('/api/v1/presensi/masuk')->assertJsonPath('data.status', 'hadir');
        $this->travelTo(now('Asia/Jakarta')->setTime(14, 0));
        $this->postJson('/api/v1/presensi/pulang')->assertOk();
        $this->get("/admin/rekap?bulan=2026-05&unit_id=$unit")->assertOk()->assertSee('Sari')->assertViewHas('rows', function ($rows): bool {
            $row = $rows->first();

            return $row->hadir == 3 && $row->terlambat == 1 && $row->lengkap == 2 && $row->awal == 1;
        });
        $this->get('/admin/rekap?bulan=2026-04')->assertOk()->assertSee('Sari')->assertViewHas('rows', fn ($rows): bool => $rows->first()->hadir === null);
    }
}
