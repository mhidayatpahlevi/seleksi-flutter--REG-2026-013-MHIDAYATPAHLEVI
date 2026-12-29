<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

#[Signature('pegawai:buat {email} {nip} {nama} {jabatan} {unit}')]
#[Description('Buat akun pegawai dan unit kerja jika belum ada')]
class BuatPegawai extends Command
{
    public function handle(): int
    {
        $validator = Validator::make($this->arguments() + ['password' => $this->secret('Password')], [
            'email' => 'required|email|max:255|unique:users,email', 'nip' => 'required|string|max:30|unique:pegawai,nip', 'nama' => 'required|string|max:150', 'jabatan' => 'required|string|max:100', 'unit' => 'required|string|max:150', 'password' => 'required|string|min:12|max:72']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $data = $validator->validated();
        DB::transaction(function () use ($data): void {
            $user = User::create(['name' => $data['nama'], 'email' => $data['email'], 'password' => $data['password']]);
            $times = ['created_at' => now(), 'updated_at' => now()];
            $unit = ['nama_unit' => $data['unit']];
            DB::table('unit_kerja')->insertOrIgnore($unit + $times);
            DB::table('pegawai')->insert($times + ['user_id' => $user->id, 'unit_kerja_id' => DB::table('unit_kerja')->where($unit)->value('id'), 'nama' => $data['nama'], 'nip' => $data['nip'], 'jabatan' => $data['jabatan']]);
        });
        $this->info('Pegawai dibuat.');

        return self::SUCCESS;
    }
}
