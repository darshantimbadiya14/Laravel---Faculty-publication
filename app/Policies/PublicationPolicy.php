<?php

namespace App\Policies;

use App\Models\Publication;
use App\Models\User;

class PublicationPolicy
{
    public function view(User $user, Publication $publication): bool
    {
        return $publication->isApproved() || $this->update($user, $publication);
    }

    public function create(User $user): bool
    {
        return $user->canManagePublications() || $user->faculty_id !== null;
    }

    public function update(User $user, Publication $publication): bool
    {
        return $user->canManagePublications()
            || ($user->faculty_id !== null && $user->faculty_id === $publication->faculty_id);
    }

    public function delete(User $user, Publication $publication): bool
    {
        return $this->update($user, $publication);
    }

    /** Approve / reject, import and the recycle bin. */
    public function manage(User $user): bool
    {
        return $user->canManagePublications();
    }

    public function forceDelete(User $user, Publication $publication): bool
    {
        return $user->isAdmin();
    }
}
