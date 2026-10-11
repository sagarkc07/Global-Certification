<?php

namespace App\Policies;

use App\Models\User;

/**
 * Website form submissions (quotation requests, orders, enquiries, messages).
 * They only ever come from the public forms, so nobody can create them in the admin panel.
 */
class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
