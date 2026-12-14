<?php

namespace App\Policies;

use App\Models\User;
use App\Support\BranchContext;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isOwner() || $actor->isAdmin();
    }

    /** Owner mengelola Admin dan PIC; Admin hanya PIC dalam cakupan cabangnya. */
    public function manage(User $actor, User $target): bool
    {
        if ($actor->is($target) || $target->isOwner()) {
            return false;
        }

        if ($actor->isOwner()) {
            return true;
        }

        return $actor->isAdmin()
            && $target->isPic()
            && ($actor->branch_id === null || $actor->branch_id === $target->branch_id);
    }

    public function create(User $actor, string $role): bool
    {
        return match ($role) {
            User::ROLE_ADMIN => $actor->isOwner(),
            User::ROLE_PIC => $actor->isOwner() || $actor->isAdmin(),
            default => false,
        };
    }

    public function setPermissions(User $actor, User $target): bool
    {
        return $actor->isOwner() && $target->isAdmin();
    }
}
