<?php

namespace App\Policies;

use App\Models\LibraryMembership;
use App\Models\User;

class LibraryMembershipPolicy
{
    public function view(User $user, LibraryMembership $membership): bool
    {
        return $membership->user_id === $user->id
            || $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($membership->library_id));
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, LibraryMembership $membership): bool
    {
        return $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($membership->library_id));
    }

    public function delete(User $user, LibraryMembership $membership): bool
    {
        return $membership->user_id === $user->id
            || $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($membership->library_id));
    }
}
