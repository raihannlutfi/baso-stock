<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountService
{
    /** @return array{0: User, 1: string} akun dan password sementara (ditampilkan sekali) */
    public function create(User $actor, array $data): array
    {
        $password = $this->temporaryPassword();

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'password' => $password,
            'role' => $data['role'],
            'branch_id' => $data['role'] === User::ROLE_PIC ? $data['branch_id'] : ($data['branch_id'] ?? null),
            'permissions' => $data['role'] === User::ROLE_ADMIN ? [] : null,
            'must_change_password' => true,
            'created_by' => $actor->id,
        ]);

        ActivityLogger::record('user.create', "Membuat akun {$user->username} ({$user->roleLabel()}).", $user,
            ['role' => $user->role, 'branch_id' => $user->branch_id], $user->branch_id, $actor);

        return [$user, $password];
    }

    public function update(User $actor, User $target, array $data): User
    {
        $old = $target->only(['name', 'email', 'branch_id']);
        $target->update([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'branch_id' => $target->isPic() ? $data['branch_id'] : ($data['branch_id'] ?? null),
        ]);

        ActivityLogger::record('user.update', "Mengubah data akun {$target->username}.", $target,
            ['old' => $old, 'new' => $target->only(['name', 'email', 'branch_id'])], $target->branch_id, $actor);

        return $target;
    }

    public function setActive(User $actor, User $target, bool $active): void
    {
        $target->update(['is_active' => $active]);

        if (! $active) {
            $this->endSessions($target);
        }

        ActivityLogger::record('user.update', ($active ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$target->username}.", $target,
            ['is_active' => $active], $target->branch_id, $actor);
    }

    /** @return string password sementara baru */
    public function resetPassword(User $actor, User $target): string
    {
        $password = $this->temporaryPassword();

        $target->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
        $this->endSessions($target);

        ActivityLogger::record('user.reset_password', "Reset password akun {$target->username}.", $target, null, $target->branch_id, $actor);

        return $password;
    }

    public function unlock(User $actor, User $target): void
    {
        $target->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();

        ActivityLogger::record('account.unlocked', "Membuka kunci akun {$target->username}.", $target, null, $target->branch_id, $actor);
    }

    public function forceLogout(User $actor, User $target): void
    {
        $this->endSessions($target);

        ActivityLogger::record('account.force_logout', "Paksa logout akun {$target->username}.", $target, null, $target->branch_id, $actor);
    }

    public function setPermissions(User $actor, User $target, array $permissions): void
    {
        $valid = array_values(array_intersect(array_keys(User::PERMISSIONS), $permissions));

        // export_reports tidak berarti tanpa view_reports.
        if (! in_array('view_reports', $valid, true)) {
            $valid = array_values(array_diff($valid, ['export_reports']));
        }

        $old = $target->permissions ?? [];
        $target->update(['permissions' => $valid]);

        ActivityLogger::record('user.permissions', "Mengubah izin akun {$target->username}.", $target,
            ['old' => $old, 'new' => $valid], $target->branch_id, $actor);
    }

    public function changeOwnPassword(User $user, string $newPassword): void
    {
        $user->forceFill(['password' => $newPassword, 'must_change_password' => false])->save();

        ActivityLogger::record('password.change', "{$user->name} mengganti password.", $user, null, $user->branch_id, $user);
    }

    /** Menghapus sesi di database dan merotasi remember_token (paksa logout). */
    private function endSessions(User $target): void
    {
        DB::table('sessions')->where('user_id', $target->id)->delete();
        $target->forceFill(['remember_token' => Str::random(60)])->save();
    }

    private function temporaryPassword(): string
    {
        // Tanpa karakter yang mudah tertukar (0/O, 1/l/I) karena password dibacakan ke pengguna.
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '';

        for ($i = 0; $i < 10; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }
}
