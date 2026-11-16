<?php

namespace App\Policies;

use App\Models\BookCopy;
use App\Models\Library;
use App\Models\User;

class BookCopyPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, BookCopy $copy): bool
    {
        return true;
    }

    public function create(User $user, Library $library): bool
    {
        return $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($library->id));
    }

    public function update(User $user, BookCopy $copy): bool
    {
        return $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($copy->library_id));
    }

    public function delete(User $user, BookCopy $copy): bool
    {
        return $this->update($user, $copy);
    }
}
