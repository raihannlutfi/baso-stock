<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/** Memaksa filter cabang pada setiap query model yang memakainya (DATABASE.md bagian 5). */
class BranchScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user) {
            return;
        }

        // Log aktivitas Owner mencakup kejadian tanpa cabang (mis. login gagal).
        if ($model instanceof ActivityLog && $user->isOwner()) {
            return;
        }

        $branchId = BranchContext::currentId($user);

        if ($branchId !== null) {
            $builder->where($model->qualifyColumn('branch_id'), $branchId);
        }
    }
}
