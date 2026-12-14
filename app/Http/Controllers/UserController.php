<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $actor = $request->user();
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', 'in:admin,pic'],
            'status' => ['nullable', 'in:active,inactive,locked'],
        ]);

        $users = User::query()->with('branch')
            ->where('role', '<>', User::ROLE_OWNER)
            ->when(! $actor->isOwner(), fn ($q) => $q->where('role', User::ROLE_PIC)
                ->when($actor->branch_id, fn ($q, $id) => $q->where('branch_id', $id)))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%{$t}%")->orWhere('username', 'like', "%{$t}%")))
            ->when($f['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when($f['status'] ?? null, fn ($q, $s) => match ($s) {
                'active' => $q->where('is_active', true),
                'inactive' => $q->where('is_active', false),
                'locked' => $q->where('locked_until', '>', now()),
            })
            ->orderBy('role')->orderBy('name')
            ->paginate(config('stock.per_page'))->withQueryString();

        return view('users.index', ['users' => $users, 'filters' => $f]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('manage-users');

        return view('users.form', ['target' => new User(['role' => User::ROLE_PIC]), ...$this->options($request->user())]);
    }

    public function store(UserRequest $request, AccountService $accounts): RedirectResponse
    {
        [$user, $password] = $accounts->create($request->user(), $request->validated());

        return redirect()->route('users.edit', $user)
            ->with('success', 'Akun dibuat.')
            ->with('temp_password', $password);
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('manage', $user);

        return view('users.form', ['target' => $user, ...$this->options($request->user())]);
    }

    public function update(UserRequest $request, User $user, AccountService $accounts): RedirectResponse
    {
        $accounts->update($request->user(), $user, $request->validated());

        return redirect()->route('users.index')->with('success', 'Akun diperbarui.');
    }

    private function options(User $actor): array
    {
        return [
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'canCreateAdmin' => $actor->isOwner(),
            'permissionLabels' => User::PERMISSIONS,
            'fixedBranch' => $actor->isAdmin() ? $actor->branch_id : null,
        ];
    }
}
