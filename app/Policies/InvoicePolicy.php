<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() || $invoice->created_by === $user->id;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $invoice->status === 'draft'
            && ($user->isAdmin() || $invoice->created_by === $user->id);
    }

    public function issue(User $user, Invoice $invoice): bool
    {
        return $this->update($user, $invoice);
    }

    public function requestChange(User $user, Invoice $invoice): bool
    {
        return $invoice->status === 'issued'
            && ($user->isAdmin() || $invoice->created_by === $user->id)
            && ! $invoice->changeRequests()->where('status', 'pending')->exists();
    }
}
