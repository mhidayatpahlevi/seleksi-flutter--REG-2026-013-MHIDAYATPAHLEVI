<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JamKerjaController extends Controller
{
    public function edit(): View
    {
        return view('admin.jam-kerja', ['jadwal' => DB::table('jam_kerja')->find(1)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['masuk' => 'required|date_format:H:i', 'pulang' => 'required|date_format:H:i|after:masuk', 'toleransi' => 'required|integer|min:0|max:1439'], ['pulang.after' => 'Jam pulang harus setelah jam masuk.', 'toleransi.min' => 'Toleransi tidak boleh negatif.']);
        if (Carbon::parse($data['masuk'])->addMinutes((int) $data['toleransi'])->gte(Carbon::parse($data['pulang']))) {
            return back()->withInput()->withErrors(['toleransi' => 'Batas toleransi harus sebelum jam pulang.']);
        }
        DB::table('jam_kerja')->where('id', 1)->update($data);

        return to_route('admin.jam')->with('success', 'Jam kerja diperbarui untuk presensi masuk berikutnya.');
    }
}
