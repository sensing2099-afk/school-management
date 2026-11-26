<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Usage in routes: ->middleware('role:super_admin,school_admin') */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'អ្នកមិនមានសិទ្ធិចូលប្រើមុខងារនេះទេ');
        }

        return $next($request);
    }
}
