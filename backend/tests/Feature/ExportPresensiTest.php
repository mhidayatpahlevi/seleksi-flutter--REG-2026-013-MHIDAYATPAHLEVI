<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportPresensiTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_mengikuti_filter_dan_hak_akses(): void
    {
        foreach (['Sari', 'Budi'] as $i => $name) {
            $this->artisan('pegawai:buat', ['email' => $name.'@example.org', 'nama' => $name, 'nip' => '00123456789012345'.$i, 'jabatan' => 'Staf', 'unit' => 'Unit '.$i])->expectsQuestion('Password', 'Rahasia12345')->assertSuccessful();
            $id = DB::table('pegawai')->where('nama', $name)->value('id');
            foreach (range(1, 21) as $day) {
                $date = sprintf('2026-02-%02d', $day);
                DB::table('presensi')->insert(['pegawai_id' => $id, 'tanggal' => $date, 'jam_masuk' => $date.'T01:00:00+00:00']);
            }
        }
        $this->actingAs(User::where('name', 'Sari')->firstOrFail());
        $this->get('/admin/rekap?export=xlsx')->assertForbidden();
        $this->get('/admin/riwayat?export=pdf')->assertForbidden();
        $this->checkExcel('/riwayat?bulan=2026-02&pegawai_id=2&export=xlsx', 23);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $unit = DB::table('unit_kerja')->where('nama_unit', 'Unit 0')->value('id');
        foreach (['riwayat', 'rekap'] as $type) {
            $url = "/admin/$type?bulan=2026-02&unit_id=$unit&page=2";
            $this->get($url)->assertSee('Ekspor PDF')->assertSee('Ekspor Excel');
            $pdf = $this->get($url.'&export=pdf')->assertOk()->assertDownload("$type-presensi-2026-02.pdf");
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            $this->checkExcel($url.'&export=xlsx', $type === 'rekap' ? 3 : 23);
        }
        $this->get('/admin/riwayat?bulan=2026-01&export=pdf')->assertOk();
    }

    private function checkExcel(string $url, int $lines): void
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        try {
            file_put_contents($file, $this->get($url)->assertOk()->streamedContent());
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame($lines, $sheet->getHighestDataRow());
            $this->assertSame('001234567890123450', $sheet->getCell('A3')->getValue());
            $this->assertSame('Sari', $sheet->getCell('B3')->getValue());
            if ($lines === 3) {
                $this->assertSame(21, $sheet->getCell('D3')->getValue());
            } else {
                $this->assertSame('08:00', $sheet->getCell('E3')->getValue());
            }
        } finally {
            unlink($file);
        }
    }
}
