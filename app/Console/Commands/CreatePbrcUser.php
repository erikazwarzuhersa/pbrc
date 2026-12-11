<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('pbrc:user:create {--role=admin}')]
#[Description('Create an internal PBRC administrator or RPC staff account.')]
class CreatePbrcUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = (string) $this->option('role');
        if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_RPC_STAFF], true)) {
            $this->error('Role must be admin or rpc_staff.');

            return self::FAILURE;
        }
        $name = $this->ask('Nama akun');
        $email = mb_strtolower((string) $this->ask('Email login'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
            $this->error('Email tidak valid atau sudah terdaftar.');

            return self::FAILURE;
        }
        $password = (string) $this->secret('Kata sandi sementara (minimal 12 karakter)');
        if (strlen($password) < 12) {
            $this->error('Kata sandi minimal 12 karakter.');

            return self::FAILURE;
        }
        User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'role' => $role, 'email_verified_at' => now()]);
        $this->info("Akun {$role} berhasil dibuat: {$email}");

        return self::SUCCESS;
    }
}
