<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    use MassPrunable;

    public const DEFAULT_RETENTION_DAYS = 180;

    public const MASK = '••••••';

    public const MODULE_LABELS = [
        'orders' => 'Orders',
        'stock' => 'Stock',
        'products' => 'Products',
        'catalog' => 'Catalog',
        'coupons' => 'Coupons',
        'content' => 'Content',
        'settings' => 'Settings',
        'delivery' => 'Delivery',
        'staff' => 'Staff',
        'seo' => 'SEO & redirects',
        'auth' => 'Login',
        'inbox' => 'Inbox',
        'stock_alerts' => 'Stock alerts',
        'activity' => 'Activity log',
    ];

    /**
     * Older hand-written action prefixes mapped onto the module names above.
     */
    protected const MODULE_ALIASES = [
        'order' => 'orders',
        'product' => 'products',
        'inventory' => 'stock',
    ];

    protected const SECRET_ATTRIBUTE_PATTERN = '/password|secret|token|api_key|remember/i';

    protected $fillable = [
        'user_id',
        'action',
        'module',
        'event',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function isEnabled(): bool
    {
        return (bool) Setting::getValue('activity', 'enabled', true);
    }

    public static function retentionDays(): int
    {
        return max(7, (int) Setting::getValue('activity', 'retention_days', self::DEFAULT_RETENTION_DAYS));
    }

    public static function shouldRecordFor(?User $user): bool
    {
        if (! self::isEnabled()) {
            return false;
        }

        return $user === null || $user->activity_log_enabled !== false;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  bool  $force  record even when logging is switched off (used for the switches themselves)
     */
    public static function record(string $action, ?Model $subject = null, array $properties = [], ?string $description = null, bool $force = false, ?int $userId = null): void
    {
        $user = $userId ? User::query()->find($userId) : Auth::user();
        if (! $force && ! self::shouldRecordFor($user instanceof User ? $user : null)) {
            return;
        }

        [$module, $event] = self::splitAction($action);
        $request = app()->runningInConsole() ? null : request();

        static::query()->create([
            'user_id' => $user?->getKey(),
            'action' => $action,
            'module' => $module,
            'event' => $event,
            'description' => Str::limit($description ?? self::describe($event, $subject), 250),
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function splitAction(string $action): array
    {
        [$prefix, $event] = array_pad(explode('.', $action, 2), 2, null);
        $module = self::MODULE_ALIASES[$prefix] ?? $prefix;

        return [$module, $event ?? $prefix];
    }

    public static function labelFor(?Model $subject): ?string
    {
        if (! $subject) {
            return null;
        }

        if (method_exists($subject, 'activityLabel')) {
            return $subject->activityLabel();
        }

        foreach (['number', 'name', 'title', 'sku', 'code', 'email'] as $attribute) {
            if (filled($subject->getAttribute($attribute))) {
                return (string) $subject->getAttribute($attribute);
            }
        }

        return '#'.$subject->getKey();
    }

    /**
     * Hides passwords, tokens and encrypted setting values before they reach the log.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function mask(array $values, bool $maskEverything = false): array
    {
        foreach ($values as $attribute => $value) {
            $isSecret = $maskEverything
                || preg_match(self::SECRET_ATTRIBUTE_PATTERN, (string) $attribute)
                || (is_string($value) && str_contains($value, Setting::ENCRYPTED_PREFIX));

            $values[$attribute] = match (true) {
                $isSecret && filled($value) => self::MASK,
                is_string($value) => Str::limit($value, 500),
                default => $value,
            };
        }

        return $values;
    }

    public function moduleLabel(): string
    {
        return self::MODULE_LABELS[$this->module] ?? Str::headline((string) $this->module);
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::retentionDays()));
    }

    protected static function describe(string $event, ?Model $subject): string
    {
        $text = Str::ucfirst(str_replace('_', ' ', $event));
        $label = self::labelFor($subject);

        return $label ? "{$text} · {$label}" : $text;
    }
}
