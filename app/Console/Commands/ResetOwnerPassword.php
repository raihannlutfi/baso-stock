<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\password;

/**
 * Pemulihan akun Owner. Dijalankan dari komputer pengembang yang terhubung ke database produksi;
 * satu-satunya jalur reset Owner karena Owner tidak berada di bawah atasan mana pun.
 */
class ResetOwnerPassword extends Command
{
    protected $signature = 'app:reset-owner-password {username? : Username Owner (bawaan: Owner satu-satunya)}';

    protected $description = 'Reset password Owner, buka kunci akun, dan akhiri semua sesinya';

    public function handle(): int
    {
        $owner = User::where('role', User::ROLE_OWNER)
            ->when($this->argument('username'), fn ($q, $u) => $q->where('username', $u))
            ->first();

        if (! $owner) {
            $this->error('Akun Owner tidak ditemukan.');

            return self::FAILURE;
        }

        $new = password('Password sementara baru (min. 8 karakter)', required: true);

        if (mb_strlen($new) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        $owner->forceFill([
            'password' => $new, 'must_change_password' => true, 'is_active' => true,
            'failed_login_attempts' => 0, 'locked_until' => null,
        ])->save();
        DB::table('sessions')->where('user_id', $owner->id)->delete();

        ActivityLogger::record('user.reset_password', "Pemulihan akun Owner {$owner->username} via artisan.", $owner, null, null, $owner);
        $this->info("Password {$owner->username} direset. Wajib diganti saat login.");

        return self::SUCCESS;
    }
}
