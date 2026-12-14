<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Tindakan atas akun: setiap aksi diperiksa terhadap UserPolicy sebelum dijalankan. */
class UserActionController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function toggle(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage', $user);

        $this->accounts->setActive($request->user(), $user, ! $user->is_active);

        return back()->with('success', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage', $user);

        $password = $this->accounts->resetPassword($request->user(), $user);

        return back()->with('success', 'Password direset. Pengguna wajib menggantinya saat masuk.')->with('temp_password', $password);
    }

    public function unlock(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage', $user);

        $this->accounts->unlock($request->user(), $user);

        return back()->with('success', 'Kunci akun dibuka.');
    }

    public function forceLogout(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage', $user);

        $this->accounts->forceLogout($request->user(), $user);

        return back()->with('success', 'Semua sesi pengguna diakhiri.');
    }

    public function permissions(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('setPermissions', $user);

        $validated = $request->validate(['permissions' => ['nullable', 'array'], 'permissions.*' => ['string']]);
        $this->accounts->setPermissions($request->user(), $user, $validated['permissions'] ?? []);

        return back()->with('success', 'Izin Admin disimpan.');
    }
}
