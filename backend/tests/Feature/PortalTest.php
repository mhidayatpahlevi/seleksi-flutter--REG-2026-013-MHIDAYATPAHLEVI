<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_pegawai(): void
    {
        $this->get('/dashboard')->assertRedirect('/');
        $email = 'sari@example.org';
        $password = 'Rahasia12345';
        $this->artisan('pegawai:buat', ['email' => $email, 'nama' => 'Sari', 'nip' => '001', 'jabatan' => 'Staf', 'unit' => 'Keuangan'])->expectsQuestion('Password', $password)->assertSuccessful();
        $this->post('/login', compact('email', 'password'))->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Belum tercatat');
        $this->get('/profil')->assertOk()->assertSee('Keuangan');
        $this->travelTo(now()->setDate(2026, 5, 10));
        $token = $this->postJson('/api/v1/login', compact('email', 'password'))->json('token');
        $this->withToken($token)->postJson('/api/v1/presensi/masuk')->assertCreated();
        $this->get('/dashboard')->assertSee('1 hari');
        $this->get('/riwayat?bulan=2026-05')->assertSee('Mei 2026');
        $this->get('/riwayat?bulan=2026-04')->assertSee('Belum ada data');
        $this->post('/logout')->assertRedirect('/');
        $this->getJson('/api/v1/me')->assertOk();
    }
}
