<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class RecordAuthActivity
{
    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User || ! filled($event->user->role)) {
            return;
        }

        $event->user->recordLogin();
        ActivityLog::record('auth.login', $event->user, [], 'Signed in · '.$event->user->name, userId: $event->user->getKey());
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user instanceof User || ! filled($event->user->role)) {
            return;
        }

        ActivityLog::record('auth.logout', $event->user, [], 'Signed out · '.$event->user->name, userId: $event->user->getKey());
    }

    /**
     * Failed attempts are recorded for staff accounts and for anything typed on the admin login.
     */
    public function handleFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');
        $isStaff = $event->user instanceof User && filled($event->user->role);
        $isAdminLogin = ! app()->runningInConsole() && request()->is('admin*', 'livewire*');

        if (! $isStaff && ! $isAdminLogin) {
            return;
        }

        ActivityLog::record('auth.login_failed', $isStaff ? $event->user : null, ['email' => $email], 'Failed sign-in · '.$email);
    }
}
