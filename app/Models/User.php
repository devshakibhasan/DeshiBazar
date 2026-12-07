<?php

namespace App\Models;

use App\Support\StaffPermissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Application user (customer, super admin, or RBAC staff member) with module permissions and Bangladesh address fields.
 */
#[Fillable([
    'name',
    'email',
    'phone',
    'role',
    'permissions',
    'is_active',
    'division',
    'district',
    'area',
    'address',
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'two_factor_confirmed_at',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isAdmin(): bool
    {
        return ($this->is_active ?? true) && StaffPermissions::isStaffRole($this->role);
    }

    public function isSuperAdmin(): bool
    {
        return ($this->is_active ?? true) && $this->role === 'admin';
    }

    public function hasPermission(string $module): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        if ($this->role === 'admin') {
            return true;
        }

        return in_array($module, $this->effectivePermissions(), true);
    }

    /**
     * Resolve effective module permission keys for this staff member.
     *
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        if ($this->role === 'admin') {
            return array_keys(StaffPermissions::MODULES);
        }

        if (is_array($this->permissions)) {
            return array_values(array_intersect(array_keys(StaffPermissions::MODULES), $this->permissions));
        }

        return StaffPermissions::defaultsForRole((string) $this->role);
    }

    public function roleLabel(): string
    {
        return StaffPermissions::roleLabel($this->role);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }
}
