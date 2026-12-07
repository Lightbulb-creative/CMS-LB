<?php

declare(strict_types=1);

namespace Cms\Core\Policies;

use App\Models\User;
use Cms\Core\Enums\RoleName;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::ClientAdmin->value]);
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Audit Log jest niemodyfikowalny z poziomu UI. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user): bool
    {
        return false;
    }

    public function delete(User $user): bool
    {
        return false;
    }
}
