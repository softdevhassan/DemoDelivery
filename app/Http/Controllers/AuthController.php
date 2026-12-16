<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Handle incoming authentication request via username (primary) or phone (optional).
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'login' => ['nullable', 'string'],
            'email' => ['nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim((string) (
            $request->input('username')
            ?? $request->input('login')
            ?? $request->input('phone')
            ?? $request->input('email', '')
        ));

        if ($login === '') {
            return back()
                ->withInput($request->only('username', 'login', 'phone', 'remember'))
                ->with('error', 'Please enter your username or phone number.');
        }

        $throttleKey = Str::transliterate(Str::lower($login) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('error', "Too many login attempts. Please try again in {$seconds} seconds.");
        }

        $password = (string) $request->input('password');
        $remember = $request->boolean('remember');

        // Clean phone digits in case user enters phone with dashes/spaces
        $cleanPhone = preg_replace('/[^0-9]/', '', $login);

        // Primary lookup by username (case-insensitive), optional lookup by phone
        $user = User::where(function ($query) use ($login, $cleanPhone): void {
            $query->where('username', $login)
                ->orWhereRaw('LOWER(username) = ?', [strtolower($login)])
                ->orWhere('phone', $login);

            if (!empty($cleanPhone) && strlen($cleanPhone) >= 7) {
                $query->orWhereRaw("REPLACE(REPLACE(phone, '-', ''), ' ', '') LIKE ?", ['%' . substr($cleanPhone, -10)]);
            }

            // Quiet fallback for email
            $query->orWhere('email', $login)
                ->orWhereRaw('LOWER(email) = ?', [strtolower($login)]);
        })->first();

        $authenticated = false;
        if ($user && Hash::check($password, $user->password)) {
            $authenticated = true;
            Auth::login($user, $remember);
        } elseif (! $user) {
            $authenticated = Auth::attempt(['username' => $login, 'password' => $password], $remember);
            if (! $authenticated) {
                $authenticated = Auth::attempt(['phone' => $login, 'password' => $password], $remember);
            }
            if (! $authenticated) {
                $authenticated = Auth::attempt(['email' => $login, 'password' => $password], $remember);
            }
        }

        if ($authenticated) {
            /** @var User $user */
            $user = Auth::user();

            if (strtolower((string) $user->status) === 'inactive') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only('username', 'login', 'phone', 'remember'))
                    ->with('error', 'Your account is deactivated. Please contact an administrator.');
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Welcome back.');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput($request->only('username', 'login', 'phone', 'remember'))
            ->with('error', 'The username (or phone number) or password you entered is incorrect.');
    }

    /**
     * Destroy authenticated session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'You have been signed out.');
    }
}
