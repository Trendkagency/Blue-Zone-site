<?php

namespace App\Services;

/**
 * Singleton Service for cascading line-item trade discounts (Disc. 1, Disc. 2),
 * flat item discounts, invoice-level additional discounts, and VAT summaries.
 */
class DiscountCalculationService
{
    private static ?self $instance = null;

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Calculate line-item gross, cascading discount percentages, discount amount, and net total.
     *
     * @return array{gross: float, disc_1: float, disc_2: float, discount: float, net: float}
     */
    public function calculateLine(
        float $qty,
        float $unitPrice,
        float $disc1 = 0.0,
        float $disc2 = 0.0,
        float $flatDiscount = 0.0
    ): array {
        $qty = max(0.0, $qty);
        $unitPrice = max(0.0, $unitPrice);
        $disc1 = min(100.0, max(0.0, $disc1));
        $disc2 = min(100.0, max(0.0, $disc2));
        $flatDiscount = max(0.0, $flatDiscount);

        $rawGross = $qty * $unitPrice;
        $gross = round($rawGross, 2);

        if ($rawGross <= 0) {
            return [
                'gross' => 0.0,
                'disc_1' => round($disc1, 2),
                'disc_2' => round($disc2, 2),
                'discount' => 0.0,
                'net' => 0.0,
            ];
        }

        if ($disc1 > 0 || $disc2 > 0) {
            $afterDisc1 = $rawGross * (1 - ($disc1 / 100));
            $rawNet = $afterDisc1 * (1 - ($disc2 / 100));
            $calculatedDiscount = round(max(0.0, $rawGross - $rawNet), 2);

            // Preserve exact flat discount when disc_1 was derived from a flat amount (avoids 1-cent rounding drift)
            if ($flatDiscount > 0 && $disc2 == 0.0) {
                $expectedPct = round((min($rawGross, $flatDiscount) / $rawGross) * 100, 2);
                if (abs($disc1 - $expectedPct) <= 0.01) {
                    $calculatedDiscount = round(min($rawGross, $flatDiscount), 2);
                }
            }

            $net = round(max(0.0, $gross - $calculatedDiscount), 2);

            return [
                'gross' => $gross,
                'disc_1' => round($disc1, 2),
                'disc_2' => round($disc2, 2),
                'discount' => $calculatedDiscount,
                'net' => $net,
            ];
        }

        if ($flatDiscount > 0) {
            $discountAmount = round(min($rawGross, $flatDiscount), 2);
            $effectiveDisc1 = round(($discountAmount / $rawGross) * 100, 2);
            $net = round(max(0.0, $gross - $discountAmount), 2);

            return [
                'gross' => $gross,
                'disc_1' => $effectiveDisc1,
                'disc_2' => 0.0,
                'discount' => $discountAmount,
                'net' => $net,
            ];
        }

        return [
            'gross' => $gross,
            'disc_1' => 0.0,
            'disc_2' => 0.0,
            'discount' => 0.0,
            'net' => $gross,
        ];
    }

    /**
     * Calculate invoice/quotation summary totals after item discounts and additional header discount.
     *
     * @return array{subtotal: float, extra_discount: float, extra_discount_pct: float, net_before_vat: float, tax_rate: float, tax: float, shipping: float, total: float}
     */
    public function calculateSummary(
        float $itemsNetSubtotal,
        float $extraDiscount = 0.0,
        ?float $taxRate = null,
        float $shipping = 0.0
    ): array {
        $itemsNetSubtotal = round(max(0.0, $itemsNetSubtotal), 2);
        $extraDiscount = round(min($itemsNetSubtotal, max(0.0, $extraDiscount)), 2);
        $shipping = round(max(0.0, $shipping), 2);
        $effectiveRate = $taxRate !== null ? max(0.0, $taxRate) : TaxService::getTaxRate();

        $netBeforeVat = round(max(0.0, $itemsNetSubtotal - $extraDiscount), 2);
        $tax = round($netBeforeVat * ($effectiveRate / 100), 2);
        $total = round($netBeforeVat + $tax + $shipping, 2);
        $extraDiscPct = ($itemsNetSubtotal > 0 && $extraDiscount > 0)
            ? round(($extraDiscount / $itemsNetSubtotal) * 100, 1)
            : 0.0;

        return [
            'subtotal' => $itemsNetSubtotal,
            'extra_discount' => $extraDiscount,
            'extra_discount_pct' => $extraDiscPct,
            'net_before_vat' => $netBeforeVat,
            'tax_rate' => $effectiveRate,
            'tax' => $tax,
            'shipping' => $shipping,
            'total' => $total,
        ];
    }
}
