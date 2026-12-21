<?php

namespace App\Enums;

enum SupplierType: string
{
    case IngredientSupplier = 'ingredient_supplier';
    case PackagingVendor = 'packaging_vendor';
    case LabService = 'lab_service';
    case LogisticsPartner = 'logistics';

    public function label(?string $locale = null): string
    {
        return __('enums.supplier_type.' . $this->value, [], $locale ?? app()->getLocale());
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::IngredientSupplier => 'badge-primary',
            self::PackagingVendor => 'badge-info',
            self::LabService => 'badge-warning',
            self::LogisticsPartner => 'badge-secondary',
        };
    }
}
