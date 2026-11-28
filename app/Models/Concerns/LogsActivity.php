<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Support\Arr;

/**
 * Activity log + audit trail: records who created / updated / deleted / restored
 * a record, together with the old and new values.
 */
trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            ActivityLog::record('created', $model, null, $model->loggableAttributes($model->getAttributes()));
        });

        static::updated(function ($model) {
            $changes = Arr::except($model->getChanges(), ['created_at', 'updated_at', 'deleted_at']);

            if (empty($changes)) {
                return; // e.g. only deleted_at changed (restore) - logged by the "restored" event
            }

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getRawOriginal($key);
            }

            ActivityLog::record('updated', $model, $old, $changes);
        });

        static::deleted(function ($model) {
            $force = method_exists($model, 'isForceDeleting') && $model->isForceDeleting();

            ActivityLog::record(
                $force ? 'force_deleted' : 'deleted',
                $model,
                $model->loggableAttributes($model->getAttributes()),
                null
            );
        });

        // "restored" exists only on models that use SoftDeletes
        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                ActivityLog::record('restored', $model);
            });
        }
    }

    public function loggableAttributes(array $attributes): array
    {
        return Arr::except($attributes, ['created_at', 'updated_at', 'deleted_at']);
    }
}
