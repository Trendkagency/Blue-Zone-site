<?php

namespace App\Enums;

enum RawMaterialMovementType: string
{
    case Receipt = 'receipt';
    case QcSampling = 'qc_sampling';
    case ProductionDispense = 'production_dispense';
    case Transfer = 'transfer';
    case Adjustment = 'adjustment';
    case Scrap = 'scrap';
    case ReturnToVendor = 'return_to_vendor';

    public function label(?string $locale = null): string
    {
        return __('enums.raw_material_movement_type.' . $this->value, [], $locale ?? app()->getLocale());
    }
}
