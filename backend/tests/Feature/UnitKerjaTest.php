<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitKerjaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menambah_unit_tanpa_pegawai(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $url = '/admin/unit-kerja';
        $this->get($url)->assertOk()->assertSee('Tambah unit kerja');
        $this->post($url, ['nama_unit' => '  Keuangan  '])->assertRedirect($url);
        $this->assertDatabaseHas('unit_kerja', ['nama_unit' => 'Keuangan']);
        $this->assertDatabaseCount('pegawai', 0);
        foreach ([$url, '/admin/pegawai/create', '/admin/dashboard', '/admin/riwayat'] as $page) {
            $this->get($page)->assertOk()->assertSee('Keuangan');
        }
        foreach (['', 'Keuangan', str_repeat('a', 151)] as $name) {
            $this->post($url, ['nama_unit' => $name])->assertSessionHasErrors('nama_unit');
        }
        $this->assertDatabaseCount('unit_kerja', 1);
    }

    public function test_pegawai_tidak_bisa_membuat_unit(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/unit-kerja')->assertForbidden();
        $this->post('/admin/unit-kerja', ['nama_unit' => 'TI'])->assertForbidden();
        $this->assertDatabaseCount('unit_kerja', 0);
    }
}
