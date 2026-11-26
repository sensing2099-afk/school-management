<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    protected $fillable = ['name', 'code', 'department_name', 'office_name', 'province', 'district', 'commune', 'village', 'address', 'phone', 'principal_name', 'principal_title', 'logo', 'status'];

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class)->orderByDesc('start_date');
    }

    public function currentYear(): ?AcademicYear
    {
        return $this->academicYears()->where('is_current', true)->first() ?? $this->academicYears()->first();
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class)->orderBy('sort_order');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
