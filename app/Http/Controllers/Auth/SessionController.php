<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Services\AccountService;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->login($request, $request->validated('username'), $request->validated('password'));

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, AuthService $auth): RedirectResponse
    {
        $auth->logout($request);

        return redirect()->route('login');
    }

    public function editPassword(Request $request): View
    {
        return view('auth.password', ['forced' => $request->user()->must_change_password]);
    }

    public function updatePassword(ChangePasswordRequest $request, AccountService $accounts): RedirectResponse
    {
        $accounts->changeOwnPassword($request->user(), $request->validated('password'));

        return redirect()->route('dashboard')->with('success', 'Password berhasil diganti.');
    }
}
