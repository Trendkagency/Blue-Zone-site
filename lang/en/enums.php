<?php

/*
|--------------------------------------------------------------------------
| Enum labels (English)
|--------------------------------------------------------------------------
| Referenced by app/Enums/*.php, app/Models/Order.php and app/Models/Employee.php
| as __('enums.<group>.<value>'), and directly by the sales order filters and
| the expense payment-method select. Keys are the lower-case database values.
*/

return [

    'order_status' => [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ],

    'payment_status' => [
        'paid' => 'Paid',
        'pending' => 'Pending',
        'partially_paid' => 'Partially Paid',
        'refunded' => 'Refunded',
        'failed' => 'Failed',
    ],

    'payment_method' => [
        'bank_transfer' => 'Bank Transfer',
        'cash' => 'Cash',
        'cheque' => 'Cheque',
        'mada' => 'Mada',
        'corporate_card' => 'Corporate Card',
        'petty_cash' => 'Petty Cash',
        'online_gateway' => 'Online Gateway',
    ],

    'qc_verdict' => [
        'pending' => 'Pending',
        'passed' => 'Passed',
        'failed' => 'Failed',
        'conditional_pass' => 'Conditional Pass',
    ],

    'storage_condition' => [
        'ambient_15_25c' => 'Ambient (15-25°C)',
        'cold_2_8c' => 'Cold / Refrigerated (2-8°C)',
        'frozen_minus_20c' => 'Frozen (-20°C)',
        'controlled_humidity' => 'Controlled Humidity',
    ],

    'supplier_type' => [
        'ingredient_supplier' => 'Ingredient Supplier',
        'packaging_vendor' => 'Packaging Vendor',
        'lab_service' => 'Lab Service',
        'logistics' => 'Logistics Partner',
    ],

    'goods_receipt_status' => [
        'draft' => 'Draft',
        'received' => 'Received',
        'cancelled' => 'Cancelled',
    ],

    'raw_material_category' => [
        'active_ingredient' => 'Active Ingredient',
        'excipient' => 'Excipient',
        'packaging' => 'Primary Packaging',
        'solvent' => 'Solvent',
        'flavoring' => 'Flavoring',
    ],

    'unit_of_measure' => [
        'kg' => 'kg',
        'g' => 'g',
        'mg' => 'mg',
        'l' => 'L',
        'ml' => 'ml',
        'pcs' => 'pcs',
    ],

    'purchase_return_status' => [
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ],

    'raw_material_movement_type' => [
        'receipt' => 'Receipt',
        'qc_sampling' => 'QC Sampling',
        'production_dispense' => 'Production Dispense',
        'transfer' => 'Transfer',
        'adjustment' => 'Adjustment',
        'scrap' => 'Scrap',
        'return_to_vendor' => 'Return to Vendor',
    ],

    'purchase_order_status' => [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'confirmed' => 'Confirmed',
        'partially_received' => 'Partially Received',
        'received' => 'Received',
        'cancelled' => 'Cancelled',
    ],

    'raw_material_batch_status' => [
        'quarantine' => 'Quarantine',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'retest_required' => 'Retest Required',
        'expired' => 'Expired',
        'exhausted' => 'Exhausted',
    ],

    'work_order_status' => [
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'dispensing' => 'Dispensing',
        'in_production' => 'In Production',
        'qc_review' => 'QC Review',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'employment_type' => [
        'full_time' => 'Full Time',
        'part_time' => 'Part Time',
        'contract' => 'Contract',
        'freelancer' => 'Freelancer',
        'intern' => 'Intern',
        'temporary' => 'Temporary',
    ],

    'employment_status' => [
        'active' => 'Active',
        'probation' => 'Probation',
        'on_leave' => 'On Leave',
        'suspended' => 'Suspended',
        'resigned' => 'Resigned',
        'terminated' => 'Terminated',
        'retired' => 'Retired',
    ],

];
