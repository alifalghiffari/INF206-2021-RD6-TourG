<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('tourg:user {username} {email} {--admin : Buat akun admin}', function () {
    $details = Validator::make([
        'username' => $this->argument('username'),
        'email' => $this->argument('email'),
        'name' => $this->ask('Nama'),
    ], [
        'username' => ['required', 'alpha_dash:ascii', 'max:255', 'unique:users'],
        'email' => ['required', 'email', 'max:255', 'unique:users'],
        'name' => ['required', 'string', 'max:255'],
    ]);

    if ($details->fails()) {
        foreach ($details->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $password = $this->secret('Kata sandi (minimal 12 karakter)');

    if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Kata sandi harus memiliki minimal 12 karakter dan maksimal 72 byte.');

        return 1;
    }

    if ($password !== $this->secret('Ulangi kata sandi')) {
        $this->error('Konfirmasi kata sandi tidak cocok.');

        return 1;
    }

    User::create($details->validated() + [
        'level' => $this->option('admin') ? 'admin' : 'user',
        'password' => Hash::make($password),
    ]);

    $this->info('Akun berhasil dibuat.');

    return 0;
})->purpose('Buat akun TourG dengan kata sandi yang dimasukkan secara interaktif');
