<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ExportPresensi;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminPegawaiController extends Controller
{
    private function employees(): Builder
    {
        return DB::table('pegawai')->join('users', 'users.id', '=', 'pegawai.user_id')->join('unit_kerja', 'unit_kerja.id', '=', 'pegawai.unit_kerja_id')->where('users.role', 'pegawai')->select('pegawai.*', 'users.email', 'unit_kerja.nama_unit');
    }

    private function find(int $id): object
    {
        return $this->employees()->where('pegawai.id', $id)->first() ?? abort(404);
    }

    private function units(): Collection
    {
        return DB::table('unit_kerja')->orderBy('nama_unit')->pluck('nama_unit', 'id');
    }

    private function filtered(Request $request): Builder
    {
        $request->validate(['unit_id' => 'nullable|integer|exists:unit_kerja,id', 'q' => 'nullable|string|max:150']);
        $query = $this->employees();
        if ($request->filled('unit_id')) {
            $query->where('pegawai.unit_kerja_id', $request->integer('unit_id'));
        }
        if ($request->filled('q')) {
            $term = '%'.$request->input('q').'%';
            $query->where(function (Builder $query) use ($term): void {
                $query->whereLike('nama', $term)->orWhereLike('nip', $term)->orWhereLike('nama_unit', $term);
            });
        }

        return $query;
    }

    private function attendance(Request $request): Builder
    {
        return $this->filtered($request)->join('presensi', 'presensi.pegawai_id', '=', 'pegawai.id')
            ->addSelect('tanggal', 'jam_masuk', 'jam_pulang', 'status', 'pulang_awal')->latest('tanggal')->latest('jam_masuk')->latest('presensi.id');
    }

    public function dashboard(Request $request): View
    {
        $total = $this->filtered($request)->count();
        $today = $this->attendance($request)->where('tanggal', now('Asia/Jakarta')->toDateString());
        $hadir = (clone $today)->count();
        $records = $today->limit(8)->get();

        return view('admin.dashboard', compact('total', 'hadir', 'records') + ['units' => $this->units()]);
    }

    public function riwayat(Request $request, ExportPresensi $export): View|Response
    {
        $request->validate(['bulan' => 'sometimes|date_format:Y-m', 'export' => 'sometimes|in:pdf,xlsx']);
        $bulan = $request->input('bulan', now('Asia/Jakarta')->format('Y-m'));
        $start = Carbon::parse($bulan.'-01');
        $query = $this->attendance($request)->whereBetween('tanggal', [$start->toDateString(), $start->endOfMonth()->toDateString()]);
        if ($request->has('export')) {
            return $export->download($query->cursor(), 'riwayat', $bulan, $request->input('export'));
        }
        $records = $query->paginate(20)->withQueryString();

        return view('admin.riwayat', compact('records', 'bulan') + ['units' => $this->units()]);
    }

    public function rekap(Request $request, ExportPresensi $export): View|Response
    {
        $request->validate(['bulan' => 'sometimes|date_format:Y-m', 'export' => 'sometimes|in:pdf,xlsx']);
        $bulan = $request->input('bulan', now('Asia/Jakarta')->format('Y-m'));
        $start = Carbon::parse($bulan.'-01');
        $summary = DB::table('presensi')->whereBetween('tanggal', [$start->toDateString(), $start->endOfMonth()->toDateString()])
            ->select('pegawai_id')->selectRaw("COUNT(*) AS hadir, SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) AS terlambat, COUNT(jam_pulang) AS lengkap, SUM(CASE WHEN pulang_awal THEN 1 ELSE 0 END) AS awal")->groupBy('pegawai_id');
        $query = $this->filtered($request)->leftJoinSub($summary, 'rekap', 'rekap.pegawai_id', '=', 'pegawai.id')
            ->addSelect('rekap.hadir', 'rekap.terlambat', 'rekap.lengkap', 'rekap.awal')->orderBy('pegawai.nama')->orderBy('pegawai.id');
        if ($request->has('export')) {
            return $export->download($query->cursor(), 'rekap', $bulan, $request->input('export'));
        }
        $rows = $query->paginate(20)->withQueryString();

        return view('admin.rekap', compact('bulan', 'rows') + ['units' => $this->units()]);
    }

    public function index(Request $request): View
    {
        $rows = $this->filtered($request)->leftJoin('presensi', function (JoinClause $join): void {
            $join->on('presensi.pegawai_id', '=', 'pegawai.id')->where('tanggal', now('Asia/Jakarta')->toDateString());
        })->addSelect('jam_masuk', 'jam_pulang', 'status')->orderByDesc('pegawai.id')->paginate(15)->withQueryString();

        return view('admin.index', compact('rows') + ['units' => $this->units()]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    private function form(?object $employee): View
    {
        return view('admin.form', ['employee' => $employee, 'units' => $this->units()]);
    }

    public function edit(int $pegawai): View
    {
        return $this->form($this->find($pegawai));
    }

    public function show(int $pegawai): View
    {
        return view('admin.show', ['employee' => $this->find($pegawai), 'records' => DB::table('presensi')->where('pegawai_id', $pegawai)->latest('tanggal')->limit(10)->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, int $pegawai): RedirectResponse
    {
        return $this->save($request, $this->find($pegawai));
    }

    private function save(Request $request, ?object $employee): RedirectResponse
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'nip' => ['required', 'string', 'max:30', Rule::unique('pegawai')->ignore($employee?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($employee?->user_id)],
            'jabatan' => 'required|string|max:100', 'unit_id' => 'nullable|integer|exists:unit_kerja,id', 'unit' => 'required_without:unit_id|nullable|string|max:150',
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:12', 'max:72', 'confirmed'],
        ], ['nip.unique' => 'NIP sudah terdaftar.', 'email.unique' => 'Email sudah terdaftar.', 'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.', 'password.min' => 'Kata sandi minimal 12 karakter.']);
        DB::transaction(function () use ($employee, $data): void {
            $user = $employee ? User::where('role', 'pegawai')->lockForUpdate()->findOrFail($employee->user_id) : new User;
            $user->name = $data['nama'];
            $user->email = $data['email'];
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            if ($user->isDirty(['email', 'password'])) {
                $user->token_hash = null;
                $user->token_expires_at = null;
            }
            $user->save();
            $unitId = $data['unit_id'] ?? null;
            if (! $unitId) {
                $unit = ['nama_unit' => $data['unit']];
                DB::table('unit_kerja')->insertOrIgnore($unit + ['created_at' => now(), 'updated_at' => now()]);
                $unitId = DB::table('unit_kerja')->where($unit)->value('id');
            }
            $values = ['nama' => $data['nama'], 'nip' => $data['nip'], 'jabatan' => $data['jabatan'], 'unit_kerja_id' => $unitId, 'updated_at' => now()];
            if ($employee) {
                DB::table('pegawai')->where('id', $employee->id)->update($values);
            } else {
                DB::table('pegawai')->insert($values + ['user_id' => $user->id, 'created_at' => now()]);
            }
        });

        return to_route('pegawai.index')->with('success', $employee ? 'Data pegawai diperbarui.' : 'Pegawai berhasil ditambahkan.');
    }

    public function destroy(int $pegawai): RedirectResponse
    {
        return DB::transaction(function () use ($pegawai): RedirectResponse {
            $row = DB::table('pegawai')->where('id', $pegawai)->lockForUpdate()->first() ?? abort(404);
            $user = User::where('role', 'pegawai')->lockForUpdate()->findOrFail($row->user_id);
            if (DB::table('presensi')->where('pegawai_id', $pegawai)->exists()) {
                return back()->withErrors(['pegawai' => 'Pegawai dengan riwayat presensi tidak dapat dihapus.']);
            }
            DB::table('pegawai')->where('id', $pegawai)->delete();
            $user->delete();

            return to_route('pegawai.index')->with('success', 'Pegawai dan akun login dihapus.');
        });
    }
}
