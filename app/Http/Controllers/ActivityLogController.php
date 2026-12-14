<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /** Admin hanya melihat log akun/login (PRD 6.4); Owner melihat semuanya. */
    private const ADMIN_ACTION_PREFIXES = ['login', 'logout', 'account.', 'user.', 'password.'];

    public function index(Request $request): View
    {
        $actor = $request->user();
        $f = $request->validate([
            'action' => ['nullable', 'string', 'max:50'], 'user_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $logs = ActivityLog::query()->with('user')
            ->when(! $actor->isOwner(), function ($q) {
                $q->where(function ($q) {
                    foreach (self::ADMIN_ACTION_PREFIXES as $prefix) {
                        $q->orWhere('action', 'like', $prefix.'%');
                    }
                })->whereHas('user', fn ($q) => $q->where('role', 'pic'));
            })
            ->when($f['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', $a.'%'))
            ->when($f['user_id'] ?? null, fn ($q, $u) => $q->where('user_id', $u))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->latest('id')->paginate(config('stock.per_page'))->withQueryString();

        return view('logs.index', ['logs' => $logs, 'filters' => $f]);
    }
}
