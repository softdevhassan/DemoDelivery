<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the specific user.
     */
    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create users.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the specific user.
     */
    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the specific user.
     */
    public function delete(User $user, ?User $model = null): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        // Prevent deleting system administrator
        if ($model && $this->isSystemAdmin($model)) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can toggle user status.
     */
    public function toggleStatus(User $user, User $model): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        // Prevent toggling system administrator status
        if ($this->isSystemAdmin($model)) {
            return false;
        }

        return true;
    }

    /**
     * Check if a given user is the system administrator.
     */
    public function isSystemAdmin(User $user): bool
    {
        if ($user->id === 1) {
            return true;
        }

        if (in_array(strtolower((string) $user->email), ['admin@demodelivery.test', 'demo.manager@demodelivery.test'], true)) {
            return true;
        }

        if (strtolower((string) $user->name) === 'system admin') {
            return true;
        }

        if (isset($user->username) && strtolower((string) $user->username) === 'admin') {
            return true;
        }

        return false;
    }
}
