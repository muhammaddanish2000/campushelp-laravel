<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],
            'password' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        $credentials['email'] = Str::lower(
            trim($credentials['email'])
        );

        $key = 'login:'.hash(
            'sha256',
            $credentials['email'].'|'.$request->ip()
        );

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors([
                    'email' => "Too many attempts. Try again in {$seconds} seconds.",
                ])
                ->onlyInput('email');
        }

        $credentials['is_active'] = true;

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors([
                    'email' => 'Unable to sign in with these credentials.',
                ])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => ActivityLog::USER_LOGIN,
            'created_at' => now(),
        ]);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        ActivityLog::create([
            'user_id' => $userId,
            'action' => ActivityLog::USER_LOGOUT,
            'created_at' => now(),
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'You have successfully signed out.');
    }
}
