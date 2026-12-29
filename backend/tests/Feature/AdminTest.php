<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_crud(): void
    {
        $password = 'Rahasia12345';
        $email = 'admin@example.org';
        $this->artisan('admin:buat', ['email' => $email, 'nama' => 'Admin'])->expectsQuestion('Password', $password)->assertSuccessful();
        $this->post('/login', compact('email', 'password'))->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/admin/dashboard');
        $url = '/admin/pegawai';
        $this->get($url)->assertOk()->assertSee('Tambah pegawai');
        $this->get("$url/create")->assertOk();
        $data = ['nama' => 'Sari', 'email' => 'sari@example.org', 'nip' => '001', 'jabatan' => 'Staf', 'unit' => 'TI', 'password' => $password, 'password_confirmation' => $password, 'role' => 'admin'];
        $this->post($url, $data)->assertRedirect($url);
        $this->assertDatabaseHas('users', ['email' => $data['email'], 'role' => 'pegawai']);
        $this->post($url, $data)->assertSessionHasErrors(['nip', 'email']);
        $id = DB::table('pegawai')->value('id');
        $this->get("$url/$id")->assertOk()->assertSee('Hapus pegawai');
        $this->get("$url/$id/edit")->assertOk()->assertSee('Sari');
        unset($data['password'],$data['password_confirmation']);
        $data['nama'] = 'Sinta';
        $this->put("$url/$id", $data)->assertRedirect($url);
        $this->get("$url?q=sinta")->assertSee('Sinta');
        $this->get("$url?q=xyz")->assertDontSee('Sinta');
        $this->postJson('/api/v1/login', ['email' => $data['email'], 'password' => $password])->assertOk();
        $this->delete("$url/$id")->assertRedirect($url);
        $this->assertDatabaseMissing('users', ['email' => $data['email']]);
        $this->assertDatabaseCount('pegawai', 0);
    }

    public function test_akses_dan_riwayat_dilindungi(): void
    {
        $this->get('/admin/pegawai')->assertRedirect('/');
        $this->actingAs(User::factory()->create())->post('/admin/pegawai')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->artisan('pegawai:buat', ['email' => 'a@example.org', 'nip' => '003', 'nama' => 'A', 'jabatan' => 'Staf', 'unit' => 'TI'])->expectsQuestion('Password', 'Rahasia12345')->assertSuccessful();
        $id = DB::table('pegawai')->value('id');
        DB::table('presensi')->insert(['pegawai_id' => $id, 'tanggal' => now()->toDateString(), 'jam_masuk' => now()]);
        $this->delete("/admin/pegawai/$id")->assertSessionHasErrors('pegawai');
        $this->assertDatabaseCount('pegawai', 1);
    }

    public function test_filter_unit_dan_bulan(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/riwayat')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 5, 15)->setTime(10, 0));
        foreach (['Sari' => 'Keuangan', 'Budi' => 'Teknik'] as $nama => $unit) {
            $this->artisan('pegawai:buat', ['email' => $nama.'@example.org', 'nip' => 'NIP'.$nama, 'nama' => $nama, 'jabatan' => 'Staf', 'unit' => $unit])->expectsQuestion('Password', 'Rahasia12345')->assertSuccessful();
            $id = DB::table('pegawai')->where('nama', $nama)->value('id');
            DB::table('presensi')->insert(['pegawai_id' => $id, 'tanggal' => '2026-05-15', 'jam_masuk' => now()]);
        }
        $unit = DB::table('unit_kerja')->where('nama_unit', 'Keuangan')->value('id');
        $this->get("/admin/dashboard?unit_id=$unit")->assertOk()->assertViewHas('total', 1)->assertViewHas('hadir', 1)->assertSee('Sari')->assertDontSee('Budi');
        $this->get("/admin/pegawai?unit_id=$unit")->assertSee('Sari')->assertDontSee('Budi');
        $this->get("/admin/riwayat?bulan=2026-05&unit_id=$unit")->assertOk()->assertSee('Sari')->assertDontSee('Budi');
        $this->get('/admin/riwayat?bulan=2026-04')->assertSee('Belum ada data');
        $this->get('/admin/riwayat?unit_id=999')->assertSessionHasErrors('unit_id');
        $this->put("/admin/pegawai/$id", ['nama' => 'Budi', 'email' => 'Budi@example.org', 'jabatan' => 'Staf', 'nip' => 'NIPBudi', 'unit_id' => $unit])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['id' => $id, 'unit_kerja_id' => $unit]);
    }
}
