<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * @property int $id
 * @property string $group
 * @property string $key
 * @property mixed $value
 */
class Setting extends Model
{
    use LogsActivity;

    public const ENCRYPTED_PREFIX = 'encrypted:';

    protected $fillable = ['group', 'key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function getValue(string $group, string $key, mixed $default = null): mixed
    {
        $all = static::group($group);

        return $all[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function group(string $group): array
    {
        return Cache::remember("settings.{$group}", 60, function () use ($group): array {
            $result = [];

            foreach (static::query()->where('group', $group)->cursor() as $row) {
                if (! $row instanceof self) {
                    continue;
                }

                $result[$row->key] = $row->value;
            }

            return $result;
        });
    }

    public static function setValue(string $group, string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value]
        );

        Cache::forget("settings.{$group}");
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function setMany(string $group, array $values): void
    {
        foreach ($values as $key => $value) {
            static::setValue($group, $key, $value);
        }
    }

    /**
     * Where staff alerts (low stock, new inbox messages) are emailed.
     */
    public static function staffAlertEmail(): ?string
    {
        $email = static::getValue('mail', 'staff_alert_email') ?: static::getValue('general', 'email');

        return filled($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? (string) $email : null;
    }

    public static function getSecret(string $group, string $key): ?string
    {
        $value = static::getValue($group, $key);

        if (! is_string($value) || $value === '') {
            return null;
        }

        if (! str_starts_with($value, self::ENCRYPTED_PREFIX)) {
            return $value;
        }

        try {
            return Crypt::decryptString(substr($value, strlen(self::ENCRYPTED_PREFIX)));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Blank input keeps the stored secret, so forms can show the field empty.
     */
    public static function setSecret(string $group, string $key, ?string $plain): void
    {
        if ($plain === null || $plain === '') {
            return;
        }

        static::setValue($group, $key, self::ENCRYPTED_PREFIX.Crypt::encryptString($plain));
    }

    public static function hasSecret(string $group, string $key): bool
    {
        return filled(static::getValue($group, $key));
    }

    public function activityModule(): string
    {
        return match ($this->group) {
            'courier_gateways', 'delivery' => 'delivery',
            'activity' => 'activity',
            default => 'settings',
        };
    }

    public function activityLabel(): string
    {
        return $this->group.'.'.$this->key;
    }

    public function alwaysLoggedAttributes(): array
    {
        return $this->group === 'activity' ? ['value'] : [];
    }

    protected function prepareActivityValues(array $values): array
    {
        if (array_key_exists('value', $values) && is_string($values['value'])) {
            $values['value'] = json_decode($values['value'], true) ?? $values['value'];
        }

        return $values;
    }

    protected function maskAllActivityValues(): bool
    {
        return (bool) preg_match('/password|secret|token|api_key/i', (string) $this->key);
    }
}
