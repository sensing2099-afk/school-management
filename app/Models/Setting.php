<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ការកំណត់ (key/value JSON) — per school, or global when school_id is null.
 */
class Setting extends Model
{
    protected $fillable = ['school_id', 'key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function get(?int $schoolId, string $key, $default = null)
    {
        $row = static::where('school_id', $schoolId)->where('key', $key)->first()
            ?? ($schoolId ? static::whereNull('school_id')->where('key', $key)->first() : null);

        return $row ? $row->value : $default;
    }

    public static function put(?int $schoolId, string $key, $value): void
    {
        static::updateOrCreate(['school_id' => $schoolId, 'key' => $key], ['value' => $value]);
    }
}
