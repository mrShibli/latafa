<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property array<int, string>|null $permissions
 * @property bool $is_system
 */
class StaffRole extends Model
{
    use LogsActivity;

    public const PERMISSIONS = [
        'catalog' => 'Manage catalog',
        'orders' => 'Manage orders',
        'content' => 'Manage content',
        'customers' => 'Manage customers',
        'system' => 'Manage system',
    ];

    /**
     * Plain-language summary of what each permission opens in the admin.
     */
    public const PERMISSION_DESCRIPTIONS = [
        'catalog' => 'products, categories and stock changes',
        'orders' => 'orders, delivery, COD and stock (view only)',
        'content' => 'pages, sections, menus, SEO and media',
        'customers' => 'customers, inbox and stock alerts',
        'system' => 'staff, settings, storage and the activity log',
    ];

    protected $fillable = [
        'name',
        'slug',
        'permissions',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (StaffRole $role): void {
            if (blank($role->slug) && filled($role->name)) {
                $role->slug = Str::slug($role->name, '_');
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public function allows(string $permission): bool
    {
        $permissions = $this->permissions ?? [];

        return in_array($permission, $permissions, true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return static::query()
            ->orderBy('name')
            ->pluck('name', 'slug')
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function staffSlugs(): array
    {
        return static::query()->pluck('slug')->all();
    }

    public function activityModule(): string
    {
        return 'staff';
    }

    public function alwaysLoggedAttributes(): array
    {
        return ['permissions'];
    }
}
