<?php

declare(strict_types=1);

namespace Cms\Core\Policies;

use App\Models\User;

/**
 * Lista stron i konfiguracja klientów dostępna WYŁĄCZNIE dla SuperAdmina (agencji).
 */
class SitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
