<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Aliases;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Aliases(['app:create-admin'])]
class CreateAdminCommand extends Command
{
    protected $signature = 'nkm-invoice:create-admin';

    protected $description = 'Create an initial NKM invoice administrator account';

    public function handle(): int
    {
        $name = $this->ask('Nama Admin');
        $email = $this->ask('Email Admin');
        $password = $this->secret('Kata sandi (minimal 12 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi');

        $validator = Validator::make(
            compact('name', 'email', 'password', 'confirmation'),
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'same:confirmation', Password::min(12)],
                'confirmation' => ['required'],
            ],
            [
                'password.same' => 'Konfirmasi kata sandi tidak cocok. Masukkan ulang kedua kata sandi dengan sama persis.',
            ],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->info('Akun Admin dibuat.');

        return self::SUCCESS;
    }
}
