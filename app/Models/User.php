<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Class User
 *
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property string $role
 * @property string $status
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Payment> $receivedPayments
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'username',
        'email',
        'role',
        'status',
        'permissions',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
        ];
    }

    public const PERMISSION_MODULES = [
        'challans' => 'Vouchers',
        'bilties' => 'Bilties',
        'vendors' => 'Vendors',
        'parties' => 'Parties',
        'delivery_staff' => 'Delivery Boys',
        'accounts' => 'Accounts',
        'expenses' => 'Expenses',
        'salaries' => 'Salaries',
        'transfers' => 'Transfers',
        'financial_reports' => 'Reports',
        'settings_backups' => 'Settings',
        'payments' => 'Payments',
    ];

    /**
     * Check if user has permission to access a module/feature.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $perms = (array) ($this->permissions ?? []);

        if (isset($perms[$permission]) && $perms[$permission]) {
            return true;
        }

        if (in_array($permission, $perms, true)) {
            return true;
        }

        if (($permission === 'challans' || $permission === 'vouchers')
            && (! empty($perms['challans']) || ! empty($perms['vouchers']) || in_array('challans', $perms, true) || in_array('vouchers', $perms, true))) {
            return true;
        }

        if (($permission === 'settings' || $permission === 'settings_backups')
            && (! empty($perms['settings']) || ! empty($perms['settings_backups']) || in_array('settings', $perms, true) || in_array('settings_backups', $perms, true))) {
            return true;
        }

        return false;
    }

    /**
     * Check if user has any of the specified permissions.
     *
     * @param  array<string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Payments received by this user/cashier.
     *
     * @return HasMany<Payment, $this>
     */
    public function receivedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by_user_id');
    }

    /**
     * Check if user has administrator privileges.
     */
    public function isAdmin(): bool
    {
        return strtolower((string) $this->role) === 'admin' || $this->id === 1 || ($this->username ?? '') === 'admin';
    }

    /**
     * Check if user account is active.
     */
    public function isActive(): bool
    {
        return strtolower((string) $this->status) === 'active';
    }

    /**
     * Prevent system admin from being deleted.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            if ($user->email === 'admin@demodelivery.test'
                || $user->email === 'demo.manager@demodelivery.test'
                || $user->username === 'admin'
                || $user->id === 1
                || strtolower((string) $user->name) === 'system admin') {
                abort(403, 'Deleting system administrator is strictly forbidden.');
            }
        });
    }
}
