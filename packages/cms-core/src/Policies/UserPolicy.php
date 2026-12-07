<?php

declare(strict_types=1);

namespace Cms\Core\Policies;

use App\Models\User;
use Cms\Core\Enums\RoleName;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::ClientAdmin->value]);
    }

    public function view(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isClientAdmin()
            && ! $target->isSuperAdmin()
            && $user->site_id !== null
            && (int) $target->site_id === (int) $user->site_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::ClientAdmin->value]);
    }

    public function update(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isClientAdmin()
            && ! $target->isSuperAdmin()
            && $user->site_id !== null
            && (int) $target->site_id === (int) $user->site_id;
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isClientAdmin()
            && ! $target->isSuperAdmin()
            && ! $target->isClientAdmin()
            && $user->site_id !== null
            && (int) $target->site_id === (int) $user->site_id;
    }
}
