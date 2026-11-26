<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'school_id', 'action', 'description', 'ip'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, string $description): void
    {
        $u = auth()->user();
        static::create(['user_id' => $u?->id, 'school_id' => $u?->school_id ?? session('school_id'), 'action' => $action, 'description' => mb_substr($description, 0, 250), 'ip' => request()->ip()]);
    }
}
