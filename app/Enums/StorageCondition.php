<?php

namespace App\Enums;

enum StorageCondition: string
{
    case Ambient = 'ambient_15_25c';
    case ColdRefrigerated = 'cold_2_8c';
    case Frozen = 'frozen_minus_20c';
    case ControlledHumidity = 'controlled_humidity';

    public function label(?string $locale = null): string
    {
        return __('enums.storage_condition.' . $this->value, [], $locale ?? app()->getLocale());
    }

    public function icon(): string
    {
        return match ($this) {
            self::Ambient => 'fa-temperature-half',
            self::ColdRefrigerated => 'fa-snowflake',
            self::Frozen => 'fa-icicles',
            self::ControlledHumidity => 'fa-droplet-slash',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Ambient => 'badge-neutral',
            self::ColdRefrigerated => 'badge-info',
            self::Frozen => 'badge-primary',
            self::ControlledHumidity => 'badge-warning',
        };
    }
}
