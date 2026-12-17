<?php

namespace App\Enums;

use DomainException;

enum PurchaseReturnStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Draft => $locale === 'ar' ? 'مسودة' : 'Draft',
            self::PendingApproval => $locale === 'ar' ? 'بانتظار الموافقة' : 'Pending Approval',
            self::Approved => $locale === 'ar' ? 'معتمد ومنفّذ' : 'Approved & Executed',
            self::Rejected => $locale === 'ar' ? 'مرفوض (يحتاج مراجعة)' : 'Rejected',
            self::Cancelled => $locale === 'ar' ? 'ملغي' : 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'badge-neutral',
            self::PendingApproval => 'badge-warning',
            self::Approved => 'badge-success',
            self::Rejected => 'badge-danger',
            self::Cancelled => 'badge-neutral',
        };
    }

    /**
     * Allowed state machine transitions.
     * Note: Draft -> Approved is intentionally forbidden to guarantee approval governance.
     */
    public function canTransitionTo(self $target): bool
    {
        $allowed = match ($this) {
            self::Draft => [self::PendingApproval, self::Cancelled],
            self::PendingApproval => [self::Approved, self::Rejected, self::Draft, self::Cancelled],
            self::Rejected => [self::Draft, self::PendingApproval, self::Cancelled],
            self::Approved => [],
            self::Cancelled => [],
        };

        return in_array($target, $allowed, true);
    }

    public function validateTransitionTo(self $target): void
    {
        if (! $this->canTransitionTo($target)) {
            throw new DomainException("Illegal Purchase Return transition from [{$this->value}] to [{$target->value}].");
        }
    }
}
