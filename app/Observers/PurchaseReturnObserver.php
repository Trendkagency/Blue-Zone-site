<?php

namespace App\Observers;

use App\Enums\PurchaseReturnStatus;
use App\Models\PurchaseReturn;
use App\Models\User;
use App\Notifications\AdminNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PurchaseReturnObserver
{
    public function creating(PurchaseReturn $return): void
    {
        if (empty($return->return_number)) {
            $return->return_number = PurchaseReturn::generateReturnNumber();
        }
    }

    public function saved(PurchaseReturn $return): void
    {
        Cache::forget('bz_report_po_aging');
        Cache::forget('bz_report_vendor_scorecard');
        Cache::forget('bz_report_valuation_expiry');

        $statusChanged = $return->wasRecentlyCreated || $return->wasChanged('status');
        if (! $statusChanged) {
            return;
        }

        try {
            $actionUrl = route('admin.purchase-returns.show', $return->id, false);
            $poNumber = $return->purchaseOrder?->po_number ?? ('#' . $return->purchase_order_id);

            if ($return->status === PurchaseReturnStatus::PendingApproval) {
                $approvers = User::where('status', 'active')
                    ->get()
                    ->filter(function (User $user) use ($return) {
                        if ($return->created_by && (int) $user->id === (int) $return->created_by) {
                            return false;
                        }

                        return $return->canBeApprovedBy($user);
                    });

                foreach ($approvers as $approver) {
                    $approver->notify(new AdminNotification(
                        title: "PO Return Pending Approval: {$return->return_number}",
                        message: "Return {$return->return_number} for PO {$poNumber} (" . number_format((float) $return->total_amount, 2) . " {$return->currency}) requires your approval.",
                        type: 'stock',
                        actionUrl: $actionUrl,
                        icon: 'fa-solid fa-rotate-left text-amber-500'
                    ));
                }
            } elseif ($return->status === PurchaseReturnStatus::Approved && $return->creator) {
                $return->creator->notify(new AdminNotification(
                    title: "PO Return Approved: {$return->return_number}",
                    message: "Approved with Debit Note {$return->debit_note_number} for PO {$poNumber}. Stock & PO return quantities updated.",
                    type: 'invoice',
                    actionUrl: $actionUrl,
                    icon: 'fa-solid fa-circle-check text-emerald-500'
                ));
            } elseif ($return->status === PurchaseReturnStatus::Rejected && $return->creator) {
                $return->creator->notify(new AdminNotification(
                    title: "PO Return Rejected: {$return->return_number}",
                    message: "Return {$return->return_number} for PO {$poNumber} was rejected. Reason: " . ($return->rejection_reason ?? 'Review required.'),
                    type: 'stock',
                    actionUrl: $actionUrl,
                    icon: 'fa-solid fa-circle-xmark text-rose-500'
                ));
            }
        } catch (\Throwable $e) {
            Log::warning("PurchaseReturnObserver notification skipped for [{$return->return_number}]: " . $e->getMessage());
        }
    }
}
