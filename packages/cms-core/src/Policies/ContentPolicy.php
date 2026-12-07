<?php

declare(strict_types=1);

namespace Cms\Core\Policies;

use App\Models\User;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Enums\RoleName;
use Illuminate\Database\Eloquent\Model;

/**
 * Bazowa polityka RBAC dla treści (Strony, Aktualności, Wydarzenia, Galerie).
 * - SuperAdmin / ClientAdmin / Editor: pełne zarządzanie i publikacja.
 * - Author: tworzenie i edycja WYŁĄCZNIE własnych szkiców (draft / in_review), bez publikacji i usuwania opublikowanych.
 */
class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::ClientAdmin->value,
            RoleName::Editor->value,
            RoleName::Author->value,
        ]);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $record): bool
    {
        if (! $this->belongsToUserSite($user, $record)) {
            return false;
        }

        if ($user->canPublishContent()) {
            return true;
        }

        if ($user->hasRole(RoleName::Author->value)) {
            $isOwner = (int) $record->getAttribute('author_id') === (int) $user->id;
            $status = $record->getAttribute('status');
            $isEditableStatus = in_array($status, [ContentStatus::Draft, ContentStatus::InReview, 'draft', 'in_review'], true);

            return $isOwner && $isEditableStatus;
        }

        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        if (! $this->belongsToUserSite($user, $record)) {
            return false;
        }

        if ($user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::ClientAdmin->value, RoleName::Editor->value])) {
            return true;
        }

        if ($user->hasRole(RoleName::Author->value)) {
            $isOwner = (int) $record->getAttribute('author_id') === (int) $user->id;
            $status = $record->getAttribute('status');

            return $isOwner && in_array($status, [ContentStatus::Draft, 'draft'], true);
        }

        return false;
    }

    private function belongsToUserSite(User $user, Model $record): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $recordSiteId = $record->getAttribute('site_id');
        if ($recordSiteId === null || $user->site_id === null) {
            return true;
        }

        return (int) $recordSiteId === (int) $user->site_id;
    }

    public function publish(User $user): bool
    {
        return $user->canPublishContent();
    }

    public function restore(User $user, Model $record): bool
    {
        return $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::ClientAdmin->value]);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $user->isSuperAdmin();
    }
}
