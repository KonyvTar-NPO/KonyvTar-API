<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Library;
use App\Models\User;

class LibraryPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Library $library): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Library $library): bool
    {
        return $user->managesLibrary($library->id);
    }

    public function delete(User $user, Library $library): bool
    {
        return $user->hasRoleInLibrary($library->id, UserRole::Admin);
    }
}
