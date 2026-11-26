<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = ['school_id', 'user_id', 'teacher_code', 'full_name', 'gender', 'date_of_birth', 'phone', 'address', 'qualification', 'position', 'employment_type', 'employment_status'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function homeroomClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    /** Classrooms where this teacher is homeroom teacher OR teaches a subject. */
    public function classroomIds(): array
    {
        $own = $this->homeroomClassrooms()->pluck('id')->all();
        $subj = \DB::table('classroom_subject_teacher')->where('teacher_id', $this->id)->pluck('classroom_id')->all();

        return array_values(array_unique(array_map('intval', array_merge($own, $subj))));
    }
}
