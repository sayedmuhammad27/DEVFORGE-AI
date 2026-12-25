<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (User::query()->count() === 0) {
            return redirect()->route('setup');
        }

        return view('auth.login');
    }

    public function login(Request $request, AuditService $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            $audit->recordUserAction(null, 'auth.login_failed', 'user', null, 'warning', ['email' => $credentials['email']], null, $request);

            throw ValidationException::withMessages([
                'email' => 'The supplied credentials do not match an active account.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->recordUserAction($user, 'auth.login', 'user', $user->id, 'info', [], null, $request);

        return redirect()->intended(route('office.index'));
    }

    public function showSetup(): View|RedirectResponse
    {
        if (User::query()->count() > 0) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function setup(Request $request, AuditService $audit): RedirectResponse
    {
        if (User::query()->count() > 0) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'role' => 'human_director',
            'title' => 'Human Director & Owner',
            'is_active' => true,
            'email_verified_at' => now(),
            'last_login_at' => now(),
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $audit->recordUserAction($user, 'director.initial_setup', 'user', $user->id, 'high', ['email' => $user->email], null, $request);

        return redirect()->route('office.index');
    }

    public function logout(Request $request, AuditService $audit): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user) {
            $audit->recordUserAction($user, 'auth.logout', 'user', $user->id, 'info', [], null, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
