<?php

namespace App\Http\Controllers;

use App\Models\LoginActivity;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect(Auth::user()->homeRoute());
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            LoginActivity::create([
                'email' => $credentials['email'],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'status' => 'failed',
                'failure_reason' => 'Invalid credentials',
                'logged_in_at' => now(),
            ]);
            return back()->withErrors(['email' => 'Invalid email address or password.'])->onlyInput('email');
        }

        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            LoginActivity::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'status' => 'blocked',
                'failure_reason' => 'Account deactivated',
                'logged_in_at' => now(),
            ]);
            return back()->withErrors(['email' => 'Your account has been deactivated. Contact an administrator.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        session(['active_branch_id' => $user->default_branch_id ?? $user->accessibleBranchIds()[0] ?? null]);

        $user->update(['last_login_at' => now(), 'last_login_ip' => $request->ip()]);

        LoginActivity::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'status' => 'success',
            'logged_in_at' => now(),
        ]);

        AuditLogService::log('login', 'auth', "User {$user->email} signed in.");

        return redirect()->intended($user->homeRoute());
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            LoginActivity::where('user_id', $user->id)->where('status', 'success')->latest('id')->limit(1)->update(['logged_out_at' => now()]);
            AuditLogService::log('logout', 'auth', "User {$user->email} signed out.");
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'You have been signed out.');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $status = Password::sendResetLink($request->only('email'));
        return back()->with('success', 'If that email exists in our system, a password reset link has been logged (local mail driver).');
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
            $user->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password reset successfully. Please sign in.')
            : back()->withErrors(['email' => __($status)]);
    }

    public function editProfile(Request $request)
    {
        $user = $request->user();
        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();
        $activities = LoginActivity::where('user_id', $user->id)->latest('id')->limit(15)->get();

        return view('profile.edit', compact('user', 'sessions', 'activities'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);
        $user->update($data);
        AuditLogService::log('updated', 'profile', 'Updated own profile details', $user);
        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);
        $request->user()->update(['password' => Hash::make($data['password'])]);
        AuditLogService::log('password_changed', 'profile', 'Changed account password', $request->user());
        return back()->with('success', 'Password updated successfully.');
    }

    public function revokeOtherSessions(Request $request)
    {
        $currentId = $request->session()->getId();
        DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $currentId)
            ->delete();
        return back()->with('success', 'All other active sessions have been terminated.');
    }
}
