<?php

namespace App\Enums;

enum UnitOfMeasure: string
{
    case Kilogram = 'kg';
    case Gram = 'g';
    case Milligram = 'mg';
    case Liter = 'l';
    case Milliliter = 'ml';
    case Pieces = 'pcs';

    public function label(?string $locale = null): string
    {
        return __('enums.unit_of_measure.' . $this->value, [], $locale ?? app()->getLocale());
    }
}
