<?php

namespace App\Policies;

use App\Models\Faculty;
use App\Models\User;

class FacultyPolicy
{
    public function create(User $user): bool
    {
        return $user->canManagePublications();
    }

    public function update(User $user, Faculty $faculty): bool
    {
        return $user->canManagePublications();
    }

    public function delete(User $user, Faculty $faculty): bool
    {
        return $user->isAdmin();
    }

    public function manageLogin(User $user, Faculty $faculty): bool
    {
        return $user->isAdmin();
    }
}
