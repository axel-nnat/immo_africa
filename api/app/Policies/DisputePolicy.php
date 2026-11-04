<?php

namespace App\Policies;

use App\Models\Dispute;
use App\Models\User;

class DisputePolicy
{
    public function view(User $user, Dispute $dispute): bool
    {
        return $user->role === 'admin'
            || $user->role === 'mediator'
            || $dispute->involves($user);
    }

    public function transition(User $user, Dispute $dispute): bool
    {
        return $user->role === 'admin' || $user->role === 'mediator';
    }
}
