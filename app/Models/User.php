<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $role
 */
class User extends Authenticatable implements FilamentUser, HasEmailAuthentication
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithEmailAuthentication, LogsActivity, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'activity_log_enabled',
        'is_active',
        'google_id',
        'facebook_id',
        'admin_notes',
        'cod_blocked',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'cod_blocked' => 'boolean',
            'activity_log_enabled' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'login_count' => 'integer',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! filled($this->role) || $this->is_active === false) {
            return false;
        }

        if (Schema::hasTable('staff_roles')) {
            return StaffRole::query()->where('slug', $this->role)->exists();
        }

        return in_array($this->role, ['super_admin', 'order_manager', 'content_editor'], true);
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        if (! Schema::hasTable('staff_roles') || ! filled($this->role)) {
            return false;
        }

        $role = $this->staffRole;

        return $role?->allows('system') ?? false;
    }

    /**
     * Super admins that can still sign in; the last one cannot be deleted, demoted or deactivated.
     */
    public static function activeSuperAdminCount(): int
    {
        return static::query()->where('role', 'super_admin')->where('is_active', true)->count();
    }

    public function isLastSuperAdmin(): bool
    {
        return $this->role === 'super_admin' && $this->is_active !== false && static::activeSuperAdminCount() <= 1;
    }

    public function recordLogin(): void
    {
        $this->forceFill([
            'last_login_at' => now(),
            'login_count' => (int) $this->login_count + 1,
        ])->saveQuietly();
    }

    public function staffRole(): BelongsTo
    {
        return $this->belongsTo(StaffRole::class, 'role', 'slug');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->latest();
    }

    public function measurement(): HasOne
    {
        return $this->hasOne(Measurement::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function activityModule(): string
    {
        return 'staff';
    }

    /**
     * Customer account changes are not staff activity.
     */
    public function shouldLogActivity(): bool
    {
        return filled($this->role) || filled($this->getRawOriginal('role'));
    }

    public function activityIgnoredAttributes(): array
    {
        return ['last_login_at', 'login_count', 'email_verified_at'];
    }

    public function alwaysLoggedAttributes(): array
    {
        return ['activity_log_enabled', 'role', 'is_active'];
    }
}
