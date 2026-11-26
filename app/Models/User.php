<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = [
        'super_admin' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ (Super Admin)',
        'school_admin' => 'នាយកសាលា / អ្នកគ្រប់គ្រងសាលា',
        'teacher' => 'គ្រូបង្រៀន',
        'viewer' => 'អ្នកមើល / មាតាបិតា',
    ];

    public const STATUSES = ['active' => 'សកម្ម', 'inactive' => 'អសកម្ម', 'suspended' => 'ផ្អាក'];

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'status', 'school_id', 'phone', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'last_login_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isSchoolAdmin(): bool
    {
        return $this->role === 'school_admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Can this user see / edit this classroom? */
    public function canAccessClassroom(Classroom $classroom): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($this->school_id !== $classroom->school_id) {
            return false;
        }
        if ($this->hasRole('school_admin', 'viewer')) {
            return true;
        }

        return $this->teacher && in_array($classroom->id, $this->teacher->classroomIds(), true);
    }
}
