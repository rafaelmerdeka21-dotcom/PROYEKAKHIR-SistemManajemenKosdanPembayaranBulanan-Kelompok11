<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->canAccessProperty($invoice->tenancy->room->property);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->isOwner()
            && $user->canAccessProperty($invoice->tenancy->room->property);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->isOwner()
            && $user->canAccessProperty($invoice->tenancy->room->property);
    }
}
