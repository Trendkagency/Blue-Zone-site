<?php

namespace App\Enums;

enum QcVerdict: string
{
    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';
    case ConditionalPass = 'conditional_pass';

    public function label(?string $locale = null): string
    {
        return __('enums.qc_verdict.' . $this->value, [], $locale ?? app()->getLocale());
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-warning',
            self::Passed => 'badge-success',
            self::Failed => 'badge-danger',
            self::ConditionalPass => 'badge-info',
        };
    }
}
