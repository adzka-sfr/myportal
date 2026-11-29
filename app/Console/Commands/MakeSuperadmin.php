<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeSuperadmin extends Command
{
    protected $signature = 'portal:make-superadmin {name?} {username?} {email?}';
    protected $description = 'Create or promote a portal Superadmin account';

    public function handle(): int
    {
        $name = $this->argument('name') ?: $this->ask('Nama Superadmin');
        $username = $this->argument('username') ?: $this->ask('Username Superadmin');
        $email = $this->argument('email') ?: $this->ask('Email Superadmin (opsional, kosongkan jika tidak ada)');
        $email = is_string($email) && trim($email) !== '' ? Str::lower(trim($email)) : null;
        if (! is_string($name) || trim($name) === '') {
            $this->error('Nama wajib diisi.');
            return self::FAILURE;
        }

        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');
            return self::FAILURE;
        }

        if (! is_string($username) || ! preg_match('/^[A-Za-z0-9._-]{3,60}$/', trim($username))) {
            $this->error('Username harus 3-60 karakter (huruf, angka, titik, garis bawah, strip).');
            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi (minimal 8 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi');
        if (! is_string($password) || strlen($password) < 8 || ! hash_equals($password, (string) $confirmation)) {
            $this->error('Kata sandi tidak cocok atau kurang dari 8 karakter.');
            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['username' => trim($username)],
            ['name' => trim($name), 'email' => $email, 'password' => $password, 'is_superadmin' => true, 'is_active' => true],
        );
        $this->info("Superadmin siap: {$user->username}");

        return self::SUCCESS;
    }
}
