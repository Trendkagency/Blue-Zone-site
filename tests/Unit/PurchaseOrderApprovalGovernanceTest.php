<?php

namespace Tests\Unit;

use App\Models\PurchaseOrder;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class PurchaseOrderApprovalGovernanceTest extends TestCase
{
    private function makeUser(int $id, bool $superAdmin, array $permissions): User
    {
        $user = new class extends User {
            public bool $flagSuperAdmin = false;
            public array $perms = [];

            public function isSuperAdmin(): bool
            {
                return $this->flagSuperAdmin;
            }

            public function hasPermission(string $permission): bool
            {
                return in_array('*', $this->perms, true) || in_array($permission, $this->perms, true);
            }
        };
        $user->id = $id;
        $user->flagSuperAdmin = $superAdmin;
        $user->perms = $permissions;

        return $user;
    }

    public function test_super_admin_creator_can_approve_high_value_purchase_order(): void
    {
        $po = new PurchaseOrder();
        $po->created_by = 2;
        $po->grand_total = 35000.00;

        $superAdmin = $this->makeUser(2, true, ['*']);

        $this->assertTrue($po->canBeApprovedBy($superAdmin));
    }

    public function test_non_super_admin_creator_cannot_self_approve_at_or_above_threshold(): void
    {
        $po = new PurchaseOrder();
        $po->created_by = 10;
        $po->grand_total = 25000.00;

        // Even with wildcard permission (as in SupplyChainCycleTest), non-Super-Admin creator is blocked
        $wildcardCreator = $this->makeUser(10, false, ['*']);
        $this->assertFalse($po->canBeApprovedBy($wildcardCreator));

        $procurementCreator = $this->makeUser(10, false, ['purchase_orders.approve']);
        $this->assertFalse($po->canBeApprovedBy($procurementCreator));
    }

    public function test_non_super_admin_creator_can_approve_below_threshold(): void
    {
        $po = new PurchaseOrder();
        $po->created_by = 10;
        $po->grand_total = 24999.99;

        $procurementCreator = $this->makeUser(10, false, ['purchase_orders.approve']);
        $this->assertTrue($po->canBeApprovedBy($procurementCreator));
    }

    public function test_distinct_authorized_approver_can_approve_high_value_po_and_viewer_cannot(): void
    {
        $po = new PurchaseOrder();
        $po->created_by = 10;
        $po->grand_total = 50000.00;

        $manager = $this->makeUser(20, false, ['purchase_orders.approve']);
        $viewer = $this->makeUser(30, false, ['purchase_orders.view']);

        $this->assertTrue($po->canBeApprovedBy($manager));
        $this->assertFalse($po->canBeApprovedBy($viewer));
    }
}
