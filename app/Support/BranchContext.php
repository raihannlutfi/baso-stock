<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Cakupan cabang pengguna yang sedang login. `branch_id` tidak pernah dipercaya dari form;
 * hanya Owner dan Admin lintas cabang yang boleh memilih cabang aktif (disimpan di sesi).
 */
class BranchContext
{
    public const SESSION_KEY = 'active_branch_id';
    public const ALL = 'all';

    /** @return int|null null berarti semua cabang (tanpa filter) */
    public static function currentId(?User $user = null): ?int
    {
        $user ??= Auth::user();

        if (! $user) {
            return null;
        }

        if ($user->branch_id) {
            return $user->branch_id;
        }

        $selected = Session::get(self::SESSION_KEY);

        if ($selected === null || $selected === self::ALL) {
            return null;
        }

        return Branch::query()->whereKey($selected)->exists() ? (int) $selected : null;
    }

    public static function canSwitch(?User $user = null): bool
    {
        $user ??= Auth::user();

        return $user !== null && $user->branch_id === null;
    }

    public static function select(User $user, string|int $branch): void
    {
        abort_unless(self::canSwitch($user), 403);

        if ($branch !== self::ALL) {
            abort_unless(Branch::query()->whereKey($branch)->exists(), 404);
        }

        Session::put(self::SESSION_KEY, $branch === self::ALL ? self::ALL : (int) $branch);
    }

    /** Cabang untuk aksi yang menulis data; menolak bila sedang di mode Semua Cabang. */
    public static function requireId(?User $user = null): int
    {
        $id = self::currentId($user);

        if ($id === null) {
            throw new \App\Exceptions\BusinessRuleException('Pilih satu cabang terlebih dahulu. Aksi ini tidak dapat dijalankan pada mode Semua Cabang.');
        }

        return $id;
    }

    public static function current(?User $user = null): ?Branch
    {
        $id = self::currentId($user);

        return $id ? Branch::find($id) : null;
    }
}
