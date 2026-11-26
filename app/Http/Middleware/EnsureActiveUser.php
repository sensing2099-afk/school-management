<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Logs out users whose account was deactivated or suspended while logged in. */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ($user->status !== 'active' || ($user->school && $user->school->status !== 'active' && ! $user->isSuperAdmin()))) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['username' => 'គណនីរបស់អ្នកត្រូវបានផ្អាក ឬបិទ។ សូមទាក់ទងអ្នកគ្រប់គ្រង។']);
        }

        return $next($request);
    }
}
