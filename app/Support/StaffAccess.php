<?php

namespace App\Support;

use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class StaffAccess
{
    public static function role(): ?string
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->role;
    }

    public static function staffRole(): ?StaffRole
    {
        $slug = self::role();
        if (! $slug) {
            return null;
        }

        if (! Schema::hasTable('staff_roles')) {
            return null;
        }

        return StaffRole::query()->where('slug', $slug)->first();
    }

    public static function allows(string $permission): bool
    {
        $role = self::staffRole();
        if ($role) {
            return $role->allows($permission);
        }

        // Fallback before migration / for legacy hardcoded roles.
        return match ($permission) {
            'catalog' => in_array(self::role(), ['super_admin', 'content_editor'], true),
            'orders' => in_array(self::role(), ['super_admin', 'order_manager'], true),
            'content' => in_array(self::role(), ['super_admin', 'content_editor'], true),
            'customers' => in_array(self::role(), ['super_admin', 'order_manager'], true),
            'system' => self::role() === 'super_admin',
            default => false,
        };
    }

    public static function canManageCatalog(): bool
    {
        return self::allows('catalog');
    }

    public static function canManageOrders(): bool
    {
        return self::allows('orders');
    }

    public static function canManageContent(): bool
    {
        return self::allows('content');
    }

    public static function canManageSystem(): bool
    {
        return self::allows('system');
    }

    public static function canManageCustomers(): bool
    {
        return self::allows('customers');
    }

    /**
     * Order managers need to see stock levels; only catalog staff can change them.
     */
    public static function canViewInventory(): bool
    {
        return self::canManageCatalog() || self::canManageOrders();
    }

    public static function canHandleInbox(): bool
    {
        return self::canManageCustomers() || self::canManageOrders();
    }

    public static function describeRole(?string $slug): string
    {
        if (blank($slug)) {
            return 'Pick a role to see what this person can open.';
        }

        $permissions = Schema::hasTable('staff_roles')
            ? (StaffRole::query()->where('slug', $slug)->value('permissions') ?? [])
            : [];

        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true) ?: [];
        }

        $parts = collect($permissions)
            ->map(fn (string $permission): ?string => StaffRole::PERMISSION_DESCRIPTIONS[$permission] ?? null)
            ->filter()
            ->values();

        return $parts->isEmpty()
            ? 'This role cannot open any admin section yet.'
            : 'Can open: '.$parts->implode('; ').'.';
    }
}
