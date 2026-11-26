<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * គ្រប់គ្រងគណនីអ្នកប្រើ
 * Super Admin: every account. School Admin: only teacher/viewer accounts of his own school.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $q = User::with('school')->orderBy('role')->orderBy('name');
        if (! $me->isSuperAdmin()) {
            $q->where('school_id', $me->school_id);
        } elseif ($request->filled('school')) {
            $q->where('school_id', $request->school);
        }
        if ($request->filled('role')) {
            $q->where('role', $request->role);
        }
        if ($request->filled('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$request->q}%")->orWhere('username', 'like', "%{$request->q}%"));
        }

        return view('users.index', ['users' => $q->paginate(30)->withQueryString(), 'schools' => School::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['status' => 'active', 'role' => 'teacher']), 'schools' => School::orderBy('name')->get(), 'roles' => $this->allowedRoles()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['password'] = $request->password;
        $user = User::create($data);
        ActivityLog::record('user.create', "បង្កើតគណនី {$user->username} ({$user->role})");

        return redirect()->route('users.index')->with('ok', 'បានបង្កើតគណនី');
    }

    public function edit(User $user)
    {
        $this->authorizeTarget($user);

        return view('users.form', ['user' => $user, 'schools' => School::orderBy('name')->get(), 'roles' => $this->allowedRoles()]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeTarget($user);
        $data = $this->validated($request, $user);
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }
        $user->update($data);
        ActivityLog::record('user.update', "កែប្រែគណនី {$user->username}");

        return redirect()->route('users.index')->with('ok', 'បានរក្សាទុក');
    }

    public function destroy(User $user)
    {
        $this->authorizeTarget($user);
        abort_if($user->id === auth()->id(), 422, 'មិនអាចលុបគណនីខ្លួនឯងបានទេ');
        $user->delete();
        ActivityLog::record('user.delete', "លុបគណនី {$user->username}");

        return back()->with('ok', 'បានលុបគណនី');
    }

    /** Activate / deactivate / suspend */
    public function status(Request $request, User $user)
    {
        $this->authorizeTarget($user);
        $request->validate(['status' => 'required|in:active,inactive,suspended']);
        abort_if($user->id === auth()->id(), 422);
        $user->update(['status' => $request->status]);
        ActivityLog::record('user.status', "ប្ដូរស្ថានភាព {$user->username} → {$request->status}");

        return back()->with('ok', 'បានប្ដូរស្ថានភាពគណនី');
    }

    /** Reset password to a random one and show it once */
    public function resetPassword(User $user)
    {
        $this->authorizeTarget($user);
        $plain = Str::password(10, symbols: false);
        $user->update(['password' => $plain]);
        ActivityLog::record('user.reset', "កំណត់ពាក្យសម្ងាត់ថ្មីឱ្យ {$user->username}");

        return back()->with('ok', "ពាក្យសម្ងាត់ថ្មីរបស់ {$user->username} គឺ៖ $plain (សូមកត់ទុក វានឹងមិនបង្ហាញម្ដងទៀតទេ)");
    }

    private function allowedRoles(): array
    {
        $roles = User::ROLES;
        if (! auth()->user()->isSuperAdmin()) {
            unset($roles['super_admin'], $roles['school_admin']);
        }

        return $roles;
    }

    private function authorizeTarget(User $user): void
    {
        $me = auth()->user();
        if ($me->isSuperAdmin()) {
            return;
        }
        abort_unless($user->school_id === $me->school_id && in_array($user->role, ['teacher', 'viewer'], true), 403);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $me = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($user?->id)],
            'email' => ['nullable', 'email', Rule::unique('users')->ignore($user?->id)],
            'phone' => 'nullable|string|max:50',
            'role' => ['required', Rule::in(array_keys($this->allowedRoles()))],
            'status' => 'required|in:active,inactive,suspended',
            'school_id' => 'nullable|exists:schools,id',
            'password' => [$user ? 'nullable' : 'required', 'min:8'],
        ]);
        unset($data['password']);
        if (! $me->isSuperAdmin()) {
            $data['school_id'] = $me->school_id;
        }
        if ($data['role'] === 'super_admin') {
            $data['school_id'] = null;
        } elseif (empty($data['school_id'])) {
            abort(422, 'សូមជ្រើសរើសសាលា');
        }

        return $data;
    }
}
