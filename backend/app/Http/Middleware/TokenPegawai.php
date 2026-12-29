<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TokenPegawai
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        abort_unless($token, 401, 'Token diperlukan.');
        $pegawai = DB::table('pegawai')->join('users', 'users.id', '=', 'pegawai.user_id')->join('unit_kerja', 'unit_kerja.id', '=', 'pegawai.unit_kerja_id')->where('users.token_hash', hash('sha256', $token))->where('users.token_expires_at', '>', now())->first(['pegawai.*', 'users.email', 'users.role', 'unit_kerja.nama_unit']);
        abort_unless($pegawai, 401, 'Token tidak valid atau kedaluwarsa.');
        $request->attributes->set('pegawai', $pegawai);

        return $next($request);
    }
}
