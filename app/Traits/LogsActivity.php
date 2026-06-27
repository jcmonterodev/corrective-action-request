<?php

namespace App\Traits;

use App\Helpers\ActivityLogger;
use App\Helpers\ControllerHelper;

trait LogsActivity
{
    public static function bootLogsActivity()
    {
        static::created(function ($model) {
            ActivityLogger::log(
                'created',
                $model->getActivityPage(),
                $model->getActivityDescription('created'),
                null,
                $model->getAttributes()
            );
        });

        static::updating(function ($model) {
            $ignored = ['updated_at', 'created_at'];
            $old = collect($model->getOriginal())->except($ignored)->toArray();
            $new = collect($model->getDirty())->except($ignored)->toArray();

            if (!empty($new)) {
                // Normalize date fields using the model's casts
                $casts = $model->getCasts();
                foreach ($new as $key => $value) {
                    if (!isset($casts[$key])) continue;

                    $castType = $casts[$key];

                    // Handle date:Y-m-d or date casts
                    if ($value && (str_starts_with($castType, 'date') || $castType === 'datetime')) {
                        $format = str_contains($castType, ':')
                            ? explode(':', $castType)[1]
                            : 'Y-m-d';
                        $new[$key] = \Carbon\Carbon::parse($value)->format($format);
                        $old[$key] = isset($old[$key])
                            ? \Carbon\Carbon::parse($old[$key])->format($format)
                            : null;
                    }
                }

                ActivityLogger::log(
                    'updated',
                    $model->getActivityPage(),
                    $model->getActivityDescription('updated'),
                    $old,
                    array_merge($old, $new)
                );
            }
        });

        static::deleted(function ($model) {
            ActivityLogger::log(
                'deleted',
                $model->getActivityPage(),
                $model->getActivityDescription('deleted'),
                $model->getAttributes(),
                null
            );
        });
    }

    // Default fallback — existing models keep working as before
    public function getActivityPage(): string
    {
        return ControllerHelper::currentController();
    }

    public function getActivityDescription(string $action): string
    {
        return ucfirst($action) . ' ' . class_basename($this);
    }
}
