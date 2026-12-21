<?php

namespace App\Enums;

enum RawMaterialCategory: string
{
    case ActiveIngredient = 'active_ingredient';
    case Excipient = 'excipient';
    case PrimaryPackaging = 'packaging';
    case Solvent = 'solvent';
    case Flavoring = 'flavoring';

    public function label(?string $locale = null): string
    {
        return __('enums.raw_material_category.' . $this->value, [], $locale ?? app()->getLocale());
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ActiveIngredient => 'badge-primary',
            self::Excipient => 'badge-secondary',
            self::PrimaryPackaging => 'badge-info',
            self::Solvent => 'badge-accent',
            self::Flavoring => 'badge-warning',
        };
    }
}
