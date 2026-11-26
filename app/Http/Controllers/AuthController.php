<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => 'required|string', 'password' => 'required|string']);
        $key = 'login:'.mb_strtolower($data['username']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['username' => 'ព្យាយាមច្រើនដងពេក។ សូមរង់ចាំ '.RateLimiter::availableIn($key).' វិនាទី']);
        }

        $field = filter_var($data['username'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if (! Auth::attempt([$field => $data['username'], 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->withInput($request->only('username'))->withErrors(['username' => 'ឈ្មោះអ្នកប្រើ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ']);
        }
        RateLimiter::clear($key);

        $user = Auth::user();
        if ($user->status !== 'active') {
            Auth::logout();

            return back()->withErrors(['username' => 'គណនីនេះមិនទាន់សកម្ម ឬត្រូវបានផ្អាក']);
        }
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('login', 'ចូលប្រព័ន្ធ');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', 'ចាកចេញពីប្រព័ន្ធ');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Super admin: switch school. Everyone: switch academic year. */
    public function switchContext(Request $request)
    {
        if ($request->filled('school_id') && $request->user()->isSuperAdmin()) {
            session(['school_id' => (int) $request->school_id, 'year_id' => null]);
        }
        if ($request->filled('year_id')) {
            session(['year_id' => (int) $request->year_id]);
        }

        return back();
    }

    public function profile()
    {
        return view('auth.profile', ['user' => auth()->user()]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password', 'password' => 'required|min:8|confirmed']);
        $request->user()->update(['password' => $request->password]);
        ActivityLog::record('password', 'ប្ដូរពាក្យសម្ងាត់ខ្លួនឯង');

        return back()->with('ok', 'បានប្ដូរពាក្យសម្ងាត់រួចរាល់');
    }
}
