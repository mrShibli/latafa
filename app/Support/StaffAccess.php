<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class StaffAccess
{
    public static function role(): ?string
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->role;
    }

    public static function canManageCatalog(): bool
    {
        return in_array(self::role(), ['super_admin', 'content_editor'], true);
    }

    public static function canManageOrders(): bool
    {
        return in_array(self::role(), ['super_admin', 'order_manager'], true);
    }

    public static function canManageContent(): bool
    {
        return in_array(self::role(), ['super_admin', 'content_editor'], true);
    }

    public static function canManageSystem(): bool
    {
        return self::role() === 'super_admin';
    }

    public static function canManageCustomers(): bool
    {
        return in_array(self::role(), ['super_admin', 'order_manager'], true);
    }
}
