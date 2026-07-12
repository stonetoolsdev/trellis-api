<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Note;
use App\Models\User;

class NotePolicy
{
    public function delete(User $user, Note $note): bool
    {
        return $user->hasAnyRole([Role::Admin, Role::Owner]);
    }
}
