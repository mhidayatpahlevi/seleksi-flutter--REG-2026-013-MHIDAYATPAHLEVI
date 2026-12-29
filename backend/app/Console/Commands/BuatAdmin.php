<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('admin:buat {email} {nama}')]
#[Description('Buat akun administrator baru')]
class BuatAdmin extends Command
{
    public function handle(): int
    {
        $validator = Validator::make($this->arguments() + ['password' => $this->secret('Password')], [
            'email' => 'required|email|max:255|unique:users,email', 'nama' => 'required|string|max:150', 'password' => 'required|string|min:12|max:72']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $data = $validator->validated();
        $user = new User(['name' => $data['nama'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = 'admin';
        $user->save();
        $this->info('Akun admin dibuat.');

        return self::SUCCESS;
    }
}
