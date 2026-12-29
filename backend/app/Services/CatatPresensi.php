<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CatatPresensi
{
    public function aksi(?object $row): ?string
    {
        if (! $row) {
            return 'masuk';
        }

        return $row->jam_pulang === null ? 'pulang' : null;
    }

    public function masuk(int $pegawaiId, ?string $tanggal = null): object
    {
        return $this->simpan($pegawaiId, $tanggal, 'masuk');
    }

    public function pulang(int $pegawaiId, ?string $tanggal = null): object
    {
        return $this->simpan($pegawaiId, $tanggal, 'pulang');
    }

    private function simpan(int $pegawaiId, ?string $tanggal, string $aksi): object
    {
        return DB::transaction(function () use ($pegawaiId, $tanggal, $aksi): object {
            $pegawai = DB::table('pegawai')->where('id', $pegawaiId)->lockForUpdate()->first(['id']);
            abort_unless($pegawai, 404, 'Pegawai tidak ditemukan.');

            $now = now('Asia/Jakarta');
            $today = $now->toDateString();
            abort_if($tanggal !== null && $tanggal !== $today, 409, 'Tanggal berubah. Masukkan ulang NIP.');
            $key = ['pegawai_id' => $pegawaiId, 'tanggal' => $today];
            $query = DB::table('presensi')->where($key);
            $row = $query->first();
            $stamp = $now->copy()->utc();

            if ($aksi === 'masuk') {
                abort_if($row !== null, 409, 'Sudah presensi masuk hari ini.');
                $jadwal = DB::table('jam_kerja')->find(1);
                $batas = $now->copy()->setTimeFromTimeString($jadwal->masuk)->addMinutes($jadwal->toleransi);
                DB::table('presensi')->insert($key + [
                    'status' => $now->format('H:i') > $batas->format('H:i') ? 'terlambat' : 'hadir',
                    'jadwal_pulang' => $jadwal->pulang,
                    'jam_masuk' => $now->toIso8601String(),
                    'created_at' => $stamp,
                    'updated_at' => $stamp,
                ]);
            } else {
                abort_unless($row, 409, 'Belum presensi masuk hari ini.');
                abort_if($row->jam_pulang !== null, 409, 'Sudah presensi pulang hari ini.');
                $query->update(['pulang_awal' => $row->jadwal_pulang === null ? null : $now->format('H:i') < substr($row->jadwal_pulang, 0, 5), 'jam_pulang' => $now->toIso8601String(), 'updated_at' => $stamp]);
            }

            return DB::table('presensi')->where($key)->first();
        });
    }
}
