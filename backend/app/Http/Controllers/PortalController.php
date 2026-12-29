<?php

namespace App\Http\Controllers;

use App\Services\ExportPresensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PortalController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau kata sandi salah.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    private function pegawai(): object
    {
        return DB::table('pegawai')->join('unit_kerja', 'unit_kerja.id', '=', 'pegawai.unit_kerja_id')->where('user_id', Auth::id())->first(['pegawai.*', 'nama_unit']) ?? abort(403, 'Profil pegawai belum tersedia.');
    }

    public function profil(): View
    {
        return view('profil', ['pegawai' => $this->pegawai()]);
    }

    public function dashboard(): View|RedirectResponse
    {
        if (Gate::allows('admin')) {
            return to_route('admin.dashboard');
        }
        $pegawai = $this->pegawai();
        $today = now('Asia/Jakarta');
        $query = DB::table('presensi')->where('pegawai_id', $pegawai->id);
        $hariIni = (clone $query)->where('tanggal', $today->toDateString())->first();
        $jumlah = (clone $query)->whereBetween('tanggal', [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()])->count();
        $records = $query->latest('tanggal')->limit(5)->get();

        return view('dashboard', compact('pegawai', 'hariIni', 'jumlah', 'records'));
    }

    public function riwayat(Request $request, ExportPresensi $export): View|Response
    {
        $request->validate(['bulan' => 'sometimes|date_format:Y-m', 'export' => 'sometimes|in:pdf,xlsx']);
        $bulan = $request->input('bulan', now('Asia/Jakarta')->format('Y-m'));
        $start = Carbon::parse($bulan.'-01');
        $pegawai = $this->pegawai();
        $records = DB::table('presensi')->where('pegawai_id', $pegawai->id)->whereBetween('tanggal', [$start->toDateString(), $start->endOfMonth()->toDateString()])->latest('tanggal')->get();

        if ($request->has('export')) {
            return $export->download($records, 'riwayat', $bulan, $request->input('export'), $pegawai);
        }

        return view('riwayat', compact('records', 'bulan'));
    }
}
