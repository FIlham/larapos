<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Transaction $transaction): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isCashier() || $user->isUser()) {
            return $transaction->user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return true;
    }
}
