<?php

namespace App\Policies;

use App\Models\Borrowing;
use App\Models\Library;
use App\Models\User;

class BorrowingPolicy
{
    public function view(User $user, Borrowing $borrowing): bool
    {
        return $borrowing->user_id === $user->id
            || $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($borrowing->library_id));
    }

    public function create(User $user, Library $library): bool
    {
        return true;
    }

    public function update(User $user, Borrowing $borrowing): bool
    {
        return $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($borrowing->library_id));
    }

    public function delete(User $user, Borrowing $borrowing): bool
    {
        return $user->isAdmin();
    }

    public function returnBook(User $user, Borrowing $borrowing): bool
    {
        return $borrowing->user_id === $user->id
            || $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($borrowing->library_id));
    }

    public function markLost(User $user, Borrowing $borrowing): bool
    {
        return $user->isAdmin()
            || ($user->isLibrarian() && $user->managesLibrary($borrowing->library_id));
    }
}
