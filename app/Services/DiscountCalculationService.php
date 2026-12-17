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

    /**
     * Calculate quotation totals with optional VAT switch and configurable VAT mode:
     * - after_discount (default/best-practice): VAT on (subtotal - lineDiscount - extraDiscount)
     * - before_discount: VAT on original gross subtotal, then discounts subtracted
     * - on_total: VAT on net items total (after Disc. 1 & Disc. 2), then Quotation Discount deducted from post-VAT total
     *
     * @return array{
     *   subtotal: float,
     *   line_discount: float,
     *   net_after_lines: float,
     *   extra_discount_type: string,
     *   extra_discount_value: float,
     *   extra_discount_amount: float,
     *   total_discount: float,
     *   vat_enabled: bool,
     *   vat_mode: string,
     *   vat_rate: float,
     *   taxable_base: float,
     *   tax: float,
     *   total: float
     * }
     */
    public function calculateQuotationTotals(
        float $grossSubtotal,
        float $lineDiscountTotal,
        string $extraDiscountType = 'fixed',
        float $extraDiscountValue = 0.0,
        bool $vatEnabled = true,
        string $vatMode = 'after_discount',
        float $vatRate = 0.0
    ): array {
        $grossSubtotal = round(max(0.0, $grossSubtotal), 2);
        $lineDiscountTotal = round(min($grossSubtotal, max(0.0, $lineDiscountTotal)), 2);
        $netAfterLines = round(max(0.0, $grossSubtotal - $lineDiscountTotal), 2);

        $extraDiscountType = $extraDiscountType === 'percentage' ? 'percentage' : 'fixed';
        $extraDiscountValue = max(0.0, $extraDiscountValue);
        if ($extraDiscountType === 'percentage') {
            $extraDiscountValue = min(100.0, $extraDiscountValue);
        }

        $allowedModes = ['after_discount', 'before_discount', 'on_total'];
        $vatMode = in_array($vatMode, $allowedModes, true) ? $vatMode : 'after_discount';
        $effectiveVatRate = $vatEnabled ? round(min(100.0, max(0.0, $vatRate)), 2) : 0.0;

        if (!$vatEnabled || $effectiveVatRate <= 0.0) {
            $extraDiscountAmount = $extraDiscountType === 'percentage'
                ? round($netAfterLines * ($extraDiscountValue / 100), 2)
                : round(min($extraDiscountValue, $netAfterLines), 2);

            $totalDiscount = round($lineDiscountTotal + $extraDiscountAmount, 2);
            $grandTotal = round(max(0.0, $netAfterLines - $extraDiscountAmount), 2);

            return [
                'subtotal' => $grossSubtotal,
                'line_discount' => $lineDiscountTotal,
                'net_after_lines' => $netAfterLines,
                'extra_discount_type' => $extraDiscountType,
                'extra_discount_value' => round($extraDiscountValue, 2),
                'extra_discount_amount' => $extraDiscountAmount,
                'total_discount' => $totalDiscount,
                'vat_enabled' => $vatEnabled,
                'vat_mode' => $vatMode,
                'vat_rate' => $effectiveVatRate,
                'taxable_base' => 0.0,
                'tax' => 0.0,
                'total' => $grandTotal,
            ];
        }

        if ($vatMode === 'on_total') {
            $taxableBase = $netAfterLines;
            $tax = round($taxableBase * ($effectiveVatRate / 100), 2);
            $totalWithVat = round($netAfterLines + $tax, 2);

            $extraDiscountAmount = $extraDiscountType === 'percentage'
                ? round($totalWithVat * ($extraDiscountValue / 100), 2)
                : round(min($extraDiscountValue, $totalWithVat), 2);

            $totalDiscount = round($lineDiscountTotal + $extraDiscountAmount, 2);
            $grandTotal = round(max(0.0, $totalWithVat - $extraDiscountAmount), 2);
        } elseif ($vatMode === 'before_discount') {
            $extraDiscountAmount = $extraDiscountType === 'percentage'
                ? round($netAfterLines * ($extraDiscountValue / 100), 2)
                : round(min($extraDiscountValue, $netAfterLines), 2);

            $totalDiscount = round($lineDiscountTotal + $extraDiscountAmount, 2);
            $taxableBase = $grossSubtotal;
            $tax = round($taxableBase * ($effectiveVatRate / 100), 2);
            $grandTotal = round(max(0.0, $grossSubtotal - $totalDiscount) + $tax, 2);
        } else {
            // Default & Best Practice: after_discount
            $extraDiscountAmount = $extraDiscountType === 'percentage'
                ? round($netAfterLines * ($extraDiscountValue / 100), 2)
                : round(min($extraDiscountValue, $netAfterLines), 2);

            $totalDiscount = round($lineDiscountTotal + $extraDiscountAmount, 2);
            $taxableBase = round(max(0.0, $grossSubtotal - $totalDiscount), 2);
            $tax = round($taxableBase * ($effectiveVatRate / 100), 2);
            $grandTotal = round($taxableBase + $tax, 2);
        }

        return [
            'subtotal' => $grossSubtotal,
            'line_discount' => $lineDiscountTotal,
            'net_after_lines' => $netAfterLines,
            'extra_discount_type' => $extraDiscountType,
            'extra_discount_value' => round($extraDiscountValue, 2),
            'extra_discount_amount' => $extraDiscountAmount,
            'total_discount' => $totalDiscount,
            'vat_enabled' => true,
            'vat_mode' => $vatMode,
            'vat_rate' => $effectiveVatRate,
            'taxable_base' => $taxableBase,
            'tax' => $tax,
            'total' => $grandTotal,
        ];
    }
}
