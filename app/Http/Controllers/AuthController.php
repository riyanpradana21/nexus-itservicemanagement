<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect(Auth::user()->defaultDashboardRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request, AuditService $auditService)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ])->onlyInput('email');
        }

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.']);
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        $auditService->log('USER_LOGIN', $user, null, ['email' => $user->email], $user);

        return redirect()->intended($user->defaultDashboardRoute());
    }

    public function logout(Request $request, AuditService $auditService)
    {
        if (Auth::check()) {
            $auditService->log('USER_LOGOUT', Auth::user(), null, null, Auth::user());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
