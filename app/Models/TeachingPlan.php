<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeachingPlan extends Model
{
    public const TYPES = ['one_year' => 'ផែនការ១ឆ្នាំ', 'three_year' => 'ផែនការ៣ឆ្នាំ', 'quarterly' => 'ផែនការប្រចាំត្រីមាស', 'monthly' => 'ផែនការប្រចាំខែ', 'student_plan' => 'ផែនការសិក្សាសិស្សម្នាក់ៗ'];

    public const STATUSES = ['draft' => 'សេចក្តីព្រាង', 'submitted' => 'បានដាក់ជូន', 'approved' => 'បានអនុម័ត'];

    protected $fillable = ['school_id', 'academic_year_id', 'classroom_id', 'user_id', 'plan_type', 'title', 'period_label', 'content', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }
}
