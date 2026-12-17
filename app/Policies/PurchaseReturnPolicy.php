<?php

namespace App\Policies;

use App\Enums\PurchaseReturnStatus;
use App\Models\PurchaseReturn;
use App\Models\User;

class PurchaseReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('purchase_returns.view')
            || $user->hasPermission('purchase_orders.view')
            || $user->hasPermission('*');
    }

    public function view(User $user, PurchaseReturn $return): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('purchase_returns.create')
            || $user->hasPermission('purchase_orders.create')
            || $user->hasPermission('purchase_orders.edit')
            || $user->hasPermission('*');
    }

    public function update(User $user, PurchaseReturn $return): bool
    {
        if (! $return->isEditable()) {
            return false;
        }

        return $user->hasPermission('purchase_returns.edit')
            || $user->hasPermission('purchase_orders.edit')
            || $user->hasPermission('*');
    }

    public function delete(User $user, PurchaseReturn $return): bool
    {
        if ($return->status !== PurchaseReturnStatus::Draft) {
            return false;
        }

        return $user->hasPermission('purchase_returns.delete')
            || $user->hasPermission('purchase_orders.delete')
            || $user->hasPermission('*');
    }

    public function approve(User $user, PurchaseReturn $return): bool
    {
        return $return->canBeApprovedBy($user);
    }
}
