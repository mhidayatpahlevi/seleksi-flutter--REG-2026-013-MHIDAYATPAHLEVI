<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CatatPresensi;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PresensiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Email atau password salah.');
        abort_unless(DB::table('pegawai')->where('user_id', $user->id)->exists(), 403, 'Profil pegawai belum tersedia.');
        $token = bin2hex(random_bytes(32));
        $expires = now()->addDays(30);
        $user->token_hash = hash('sha256', $token);
        $user->token_expires_at = $expires;
        $user->save();

        return response()->json(['token' => $token, 'expires_at' => $expires]);
    }

    public function logout(Request $request): Response
    {
        User::where('token_hash', hash('sha256', $request->bearerToken()))->update(['token_hash' => null, 'token_expires_at' => null]);

        return response()->noContent();
    }

    public function profil(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->attributes->get('pegawai')]);
    }

    private function riwayatPegawai(Request $request): Builder
    {
        return DB::table('presensi')->where('pegawai_id', $request->attributes->get('pegawai')->id);
    }

    public function riwayat(Request $request): JsonResponse
    {
        $data = $request->validate(['bulan' => 'sometimes|date_format:Y-m', 'page' => 'sometimes|integer|min:1']);
        $query = $this->riwayatPegawai($request);
        if (isset($data['bulan'])) {
            $awal = Carbon::parse($data['bulan'].'-01');
            $query->whereBetween('tanggal', [$awal->toDateString(), $awal->endOfMonth()->toDateString()]);
        }

        return response()->json($query->orderByDesc('tanggal')->paginate(31));
    }

    public function hariIni(Request $request, CatatPresensi $presensi): JsonResponse
    {
        $now = now('Asia/Jakarta');
        $history = $this->riwayatPegawai($request)
            ->whereBetween('tanggal', [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()])
            ->latest('tanggal')->get();
        $row = $history->firstWhere('tanggal', $now->toDateString());

        return response()->json([
            'data' => $row,
            'aksi' => $presensi->aksi($row),
            'waktu_server' => $now->toIso8601String(),
            'jadwal' => DB::table('jam_kerja')->find(1, ['masuk', 'pulang', 'toleransi']),
            'riwayat_bulan_ini' => $history,
        ]);
    }

    public function masuk(Request $request, CatatPresensi $presensi): JsonResponse
    {
        $row = $presensi->masuk($request->attributes->get('pegawai')->id);

        return response()->json(['data' => $row, 'aksi' => $presensi->aksi($row)], 201);
    }

    public function pulang(Request $request, CatatPresensi $presensi): JsonResponse
    {
        $row = $presensi->pulang($request->attributes->get('pegawai')->id);

        return response()->json(['data' => $row, 'aksi' => $presensi->aksi($row)]);
    }
}
