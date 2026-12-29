<?php

namespace App\Http\Controllers;

use App\Services\CatatPresensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AbsenNipController extends Controller
{
    public function buka(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('absen_sampai', now()->addHours(12)->timestamp);

        return to_route('absen.index');
    }

    private function cek(Request $request): void
    {
        abort_unless(Auth::guest() && $request->session()->get('absen_sampai', 0) > now()->timestamp, 403, 'Mode absen tidak aktif. Minta admin membuka kembali Absen NIP.');
    }

    public function index(Request $request): View
    {
        $this->cek($request);

        return view('absen');
    }

    public function tutup(Request $request): RedirectResponse
    {
        $request->session()->forget('absen_sampai');

        return to_route('login');
    }

    private function pegawai(Request $request): object
    {
        $this->cek($request);
        $data = $request->validate(['nip' => 'required|string|max:30']);

        return DB::table('pegawai')->join('unit_kerja', 'unit_kerja.id', '=', 'pegawai.unit_kerja_id')->where('nip', $data['nip'])->first(['pegawai.id', 'nama', 'jabatan', 'nama_unit']) ?? abort(404, 'NIP tidak ditemukan.');
    }

    public function cari(Request $request, CatatPresensi $presensi): JsonResponse
    {
        $pegawai = $this->pegawai($request);
        $tanggal = now('Asia/Jakarta')->toDateString();
        $row = DB::table('presensi')->where('pegawai_id', $pegawai->id)->where('tanggal', $tanggal)->first();

        return response()->json(['nama' => $pegawai->nama, 'jabatan' => $pegawai->jabatan, 'unit' => $pegawai->nama_unit, 'tanggal' => $tanggal, 'aksi' => $presensi->aksi($row)])->header('Cache-Control', 'no-store');
    }

    public function simpan(Request $request, CatatPresensi $presensi): JsonResponse
    {
        $pegawai = $this->pegawai($request);
        $data = $request->validate(['aksi' => 'required|in:masuk,pulang', 'tanggal' => 'required|date_format:Y-m-d']);
        if ($data['aksi'] === 'masuk') {
            $row = $presensi->masuk($pegawai->id, $data['tanggal']);
        } else {
            $row = $presensi->pulang($pegawai->id, $data['tanggal']);
        }

        $info = $data['aksi'] === 'masuk' ? ucfirst($row->status) : ($row->pulang_awal ? 'Pulang awal' : 'Presensi lengkap');

        return response()->json(['message' => 'Absen '.$data['aksi'].' berhasil dicatat pukul '.now('Asia/Jakarta')->format('H:i').' WIB. '.$info.'.']);
    }
}
