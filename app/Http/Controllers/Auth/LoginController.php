<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CaptchaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request, CaptchaService $captcha): RedirectResponse
    {
        $key = 'login:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors([
                'email' => 'Too many login attempts. Try again in ' . ceil($seconds / 60) . ' minute(s).',
            ])->onlyInput('email');
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'captcha_token' => ['required', 'string', 'size:32'],
            'captcha_answer' => ['required', 'string'],
        ]);

        if (!$captcha->validate($validated['captcha_token'], $validated['captcha_answer'])) {
            return back()->withErrors(['captcha' => 'Captcha answer is incorrect or expired.'])->onlyInput('email');
        }

        if (!auth()->attempt(['email' => $validated['email'], 'password' => $validated['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'Invalid credentials'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
