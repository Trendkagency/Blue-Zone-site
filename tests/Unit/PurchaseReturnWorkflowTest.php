<?php

namespace Tests\Unit;

use App\Enums\PurchaseReturnStatus;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\User;
use DomainException;
use PHPUnit\Framework\TestCase;

class PurchaseReturnWorkflowTest extends TestCase
{
    public function test_draft_cannot_bypass_approval_directly_to_approved(): void
    {
        $this->assertFalse(PurchaseReturnStatus::Draft->canTransitionTo(PurchaseReturnStatus::Approved));
        $this->assertTrue(PurchaseReturnStatus::Draft->canTransitionTo(PurchaseReturnStatus::PendingApproval));
        $this->assertTrue(PurchaseReturnStatus::Draft->canTransitionTo(PurchaseReturnStatus::Cancelled));

        $this->expectException(DomainException::class);
        PurchaseReturnStatus::Draft->validateTransitionTo(PurchaseReturnStatus::Approved);
    }

    public function test_pending_approval_and_rejected_transitions_follow_governance_rules(): void
    {
        $this->assertTrue(PurchaseReturnStatus::PendingApproval->canTransitionTo(PurchaseReturnStatus::Approved));
        $this->assertTrue(PurchaseReturnStatus::PendingApproval->canTransitionTo(PurchaseReturnStatus::Rejected));
        $this->assertTrue(PurchaseReturnStatus::PendingApproval->canTransitionTo(PurchaseReturnStatus::Cancelled));

        // Rejected returns can be edited (Draft) or resubmitted (PendingApproval)
        $this->assertTrue(PurchaseReturnStatus::Rejected->canTransitionTo(PurchaseReturnStatus::Draft));
        $this->assertTrue(PurchaseReturnStatus::Rejected->canTransitionTo(PurchaseReturnStatus::PendingApproval));
        $this->assertFalse(PurchaseReturnStatus::Rejected->canTransitionTo(PurchaseReturnStatus::Approved));

        // Approved and Cancelled are terminal states
        $this->assertFalse(PurchaseReturnStatus::Approved->canTransitionTo(PurchaseReturnStatus::Cancelled));
        $this->assertFalse(PurchaseReturnStatus::Approved->canTransitionTo(PurchaseReturnStatus::Rejected));
        $this->assertFalse(PurchaseReturnStatus::Cancelled->canTransitionTo(PurchaseReturnStatus::PendingApproval));
    }

    public function test_separation_of_duties_for_approval_authorization(): void
    {
        $return = new PurchaseReturn();
        $return->created_by = 10;

        // Creator with purchase_returns.approve (non-super-admin) cannot self-approve
        $creator = new class extends User {
            public function isSuperAdmin(): bool { return false; }
            public function hasPermission(string $permission): bool {
                return $permission === 'purchase_returns.approve';
            }
        };
        $creator->id = 10;
        $this->assertFalse($return->canBeApprovedBy($creator));

        // Different user with purchase_returns.approve CAN approve
        $approver = new class extends User {
            public function isSuperAdmin(): bool { return false; }
            public function hasPermission(string $permission): bool {
                return $permission === 'purchase_returns.approve';
            }
        };
        $approver->id = 20;
        $this->assertTrue($return->canBeApprovedBy($approver));

        // Different user with purchase_orders.approve fallback CAN approve
        $poApprover = new class extends User {
            public function isSuperAdmin(): bool { return false; }
            public function hasPermission(string $permission): bool {
                return $permission === 'purchase_orders.approve';
            }
        };
        $poApprover->id = 30;
        $this->assertTrue($return->canBeApprovedBy($poApprover));

        // Super Admin CAN always approve even if they created it
        $superAdmin = new class extends User {
            public function isSuperAdmin(): bool { return true; }
            public function hasPermission(string $permission): bool { return true; }
        };
        $superAdmin->id = 10;
        $this->assertTrue($return->canBeApprovedBy($superAdmin));

        // Regular viewer without approve permission CANNOT approve
        $viewer = new class extends User {
            public function isSuperAdmin(): bool { return false; }
            public function hasPermission(string $permission): bool {
                return $permission === 'purchase_returns.view';
            }
        };
        $viewer->id = 40;
        $this->assertFalse($return->canBeApprovedBy($viewer));
    }

    public function test_purchase_order_item_net_received_qty_accounts_for_returned_qty(): void
    {
        $item = new PurchaseOrderItem();
        $item->received_qty = 100.0;
        $item->returned_qty = 25.5;

        $this->assertSame(74.5, $item->net_received_qty);

        // Floor at zero even if data is anomalous
        $item->returned_qty = 150.0;
        $this->assertSame(0.0, $item->net_received_qty);
    }
}
