<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateOwner extends Command
{
    protected $signature = 'app:create-owner';

    protected $description = 'Membuat akun Owner pertama (wajib ganti password saat login pertama)';

    public function handle(): int
    {
        if (User::where('role', User::ROLE_OWNER)->exists()) {
            $this->error('Akun Owner sudah ada. Untuk pemulihan gunakan: php artisan app:reset-owner-password');

            return self::FAILURE;
        }

        $data = [
            'name' => text('Nama lengkap', required: true),
            'username' => text('Username', required: true),
            'password' => password('Password sementara (min. 8 karakter)', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'max:100'],
            'username' => ['required', 'min:3', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'password' => ['required', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create([...$data, 'role' => User::ROLE_OWNER, 'must_change_password' => true]);
        $this->info('Owner dibuat. Ia wajib mengganti password saat masuk pertama kali.');

        return self::SUCCESS;
    }
}
