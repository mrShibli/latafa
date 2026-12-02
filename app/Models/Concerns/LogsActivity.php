<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Records create, update and delete for the model with old and new values.
 *
 * Models can override activityModule(), activityIgnoredAttributes(), shouldLogActivity()
 * and activityContext() to tune what is stored.
 */
trait LogsActivity
{
    /**
     * Attributes that never produce a log entry on their own.
     *
     * @var list<string>
     */
    protected static array $alwaysIgnoredActivityAttributes = ['created_at', 'updated_at', 'remember_token'];

    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => $model->logActivityEvent('created'));
        static::updated(fn (Model $model) => $model->logActivityEvent('updated'));
        static::deleted(fn (Model $model) => $model->logActivityEvent('deleted'));
    }

    public function activityModule(): string
    {
        return Str::snake(Str::pluralStudly(class_basename($this)));
    }

    /**
     * @return list<string>
     */
    public function activityIgnoredAttributes(): array
    {
        return [];
    }

    public function shouldLogActivity(): bool
    {
        return true;
    }

    /**
     * Extra keys stored with every entry, e.g. the parent order of an order line.
     *
     * @return array<string, mixed>
     */
    public function activityContext(): array
    {
        return [];
    }

    /**
     * Attribute changes that must be logged even when logging is switched off.
     *
     * @return list<string>
     */
    public function alwaysLoggedAttributes(): array
    {
        return [];
    }

    protected function maskAllActivityValues(): bool
    {
        return false;
    }

    /**
     * Turns raw stored values into readable ones before they are logged.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function prepareActivityValues(array $values): array
    {
        return $values;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function activityValues(array $values): array
    {
        return ActivityLog::mask($this->prepareActivityValues($values), $this->maskAllActivityValues());
    }

    protected function logActivityEvent(string $event): void
    {
        // Seeders and console commands run without a signed-in user; their writes are not staff activity.
        if (app()->runningInConsole() && ! Auth::check()) {
            return;
        }

        if (! $this->shouldLogActivity()) {
            return;
        }

        $ignored = array_merge(static::$alwaysIgnoredActivityAttributes, $this->activityIgnoredAttributes());
        $properties = $this->activityContext();
        $force = false;

        if ($event === 'updated') {
            $changes = Arr::except($this->getChanges(), $ignored);
            if ($changes === []) {
                return;
            }

            $old = [];
            foreach (array_keys($changes) as $attribute) {
                $old[$attribute] = $this->getRawOriginal($attribute);
            }

            $properties['old'] = $this->activityValues($old);
            $properties['new'] = $this->activityValues($changes);
            $force = array_intersect(array_keys($changes), $this->alwaysLoggedAttributes()) !== [];
        } elseif ($event === 'created') {
            $properties['new'] = $this->activityValues(Arr::except($this->getAttributes(), $ignored));
            $force = array_intersect(array_keys($properties['new']), $this->alwaysLoggedAttributes()) !== [];
        } else {
            $properties['old'] = $this->activityValues(Arr::except($this->getAttributes(), $ignored));
        }

        $name = Str::snake(class_basename($this));
        $label = ActivityLog::labelFor($this);
        $changedList = $event === 'updated' ? ' ('.implode(', ', array_keys($properties['new'])).')' : '';

        ActivityLog::record(
            "{$this->activityModule()}.{$name}_{$event}",
            $this,
            $properties,
            Str::headline($name).' '.$event.' · '.$label.$changedList,
            $force,
        );
    }
}
