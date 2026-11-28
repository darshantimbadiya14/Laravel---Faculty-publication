<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    /** Set to true (e.g. in seeders) to stop logging. */
    public static bool $muted = false;

    protected $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id', 'subject_label',
        'old_values', 'new_values', 'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, Model $model, ?array $old = null, ?array $new = null): void
    {
        if (static::$muted) {
            return;
        }

        static::create([
            'user_id'       => Auth::id(),
            'action'        => $action,
            'subject_type'  => class_basename($model),
            'subject_id'    => $model->getKey(),
            'subject_label' => method_exists($model, 'activityLabel') ? $model->activityLabel() : (string) $model->getKey(),
            'old_values'    => $old,
            'new_values'    => $new,
            'ip_address'    => request()->ip(),
        ]);
    }
}
