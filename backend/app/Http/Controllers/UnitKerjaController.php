<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitKerjaController extends Controller
{
    public function index(): View
    {
        $units = DB::table('unit_kerja')
            ->leftJoin('pegawai', 'pegawai.unit_kerja_id', '=', 'unit_kerja.id')
            ->select('unit_kerja.id', 'nama_unit')
            ->selectRaw('count(pegawai.id) as jumlah')
            ->groupBy('unit_kerja.id', 'nama_unit')
            ->orderByDesc('unit_kerja.id')
            ->paginate(15);

        return view('admin.unit-kerja', compact('units'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['nama_unit' => 'required|string|max:150|unique:unit_kerja,nama_unit'], [
            'nama_unit.required' => 'Masukkan nama unit kerja.',
            'nama_unit.max' => 'Nama unit kerja maksimal 150 karakter.',
            'nama_unit.unique' => 'Nama unit kerja sudah terdaftar.',
        ]);
        DB::table('unit_kerja')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return to_route('admin.unit.index')->with('success', 'Unit kerja '.$data['nama_unit'].' berhasil ditambahkan.');
    }

    private function find(int $unit): object
    {
        return DB::table('unit_kerja')->find($unit) ?? abort(404);
    }

    public function edit(int $unit): View
    {
        return view('admin.unit-edit', ['unit' => $this->find($unit)]);
    }

    public function update(Request $request, int $unit): RedirectResponse
    {
        $row = $this->find($unit);
        $data = $request->validate(['nama_unit' => ['required', 'string', 'max:150', Rule::unique('unit_kerja')->ignore($row->id)]], ['nama_unit.unique' => 'Nama unit kerja sudah terdaftar.']);
        DB::table('unit_kerja')->where('id', $unit)->update($data + ['updated_at' => now()]);

        return to_route('admin.unit.index')->with('success', 'Nama unit kerja diperbarui.');
    }

    public function destroy(int $unit): RedirectResponse
    {
        return DB::transaction(function () use ($unit): RedirectResponse {
            DB::table('unit_kerja')->where('id', $unit)->lockForUpdate()->first() ?? abort(404);
            if (DB::table('pegawai')->where('unit_kerja_id', $unit)->exists()) {
                return back()->withErrors(['unit' => 'Pindahkan pegawai ke unit lain sebelum menghapus unit ini.']);
            }
            DB::table('unit_kerja')->where('id', $unit)->delete();

            return to_route('admin.unit.index')->with('success', 'Unit kerja dihapus.');
        });
    }
}
