<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Borrowing;
use App\Models\Library;
use App\Models\User;

class BorrowingPolicy
{
    public function view(User $user, Borrowing $borrowing): bool
    {
        return $borrowing->user_id === $user->id
            || $user->managesLibrary($borrowing->library_id);
    }

    public function create(User $user, Library $library): bool
    {
        return true;
    }

    public function update(User $user, Borrowing $borrowing): bool
    {
        return $user->managesLibrary($borrowing->library_id);
    }

    public function delete(User $user, Borrowing $borrowing): bool
    {
        return $user->hasRoleInLibrary($borrowing->library_id, UserRole::Admin);
    }

    public function returnBook(User $user, Borrowing $borrowing): bool
    {
        return $borrowing->user_id === $user->id
            || $user->managesLibrary($borrowing->library_id);
    }

    public function markLost(User $user, Borrowing $borrowing): bool
    {
        return $user->managesLibrary($borrowing->library_id);
    }
}
