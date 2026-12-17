<?php

namespace Tests\Unit;

use App\Services\DiscountCalculationService;
use PHPUnit\Framework\TestCase;

class QuotationPricingAndVatCalculationTest extends TestCase
{
    public function test_vat_disabled_produces_zero_tax_and_net_grand_total(): void
    {
        $calc = DiscountCalculationService::getInstance();

        $res = $calc->calculateQuotationTotals(
            grossSubtotal: 1000.00,
            lineDiscountTotal: 100.00,
            extraDiscountType: 'fixed',
            extraDiscountValue: 50.00,
            vatEnabled: false,
            vatMode: 'after_discount',
            vatRate: 15.0
        );

        $this->assertFalse($res['vat_enabled']);
        $this->assertSame(0.0, $res['vat_rate']);
        $this->assertSame(0.0, $res['taxable_base']);
        $this->assertSame(0.0, $res['tax']);
        $this->assertSame(150.0, $res['total_discount']);
        $this->assertSame(850.0, $res['total']);
    }

    public function test_vat_after_discount_matches_cascading_disc1_disc2_and_extra_discount(): void
    {
        $calc = DiscountCalculationService::getInstance();

        // 2 * 450 = 900 -> 10% = 810 -> 5% = 769.50 (line discount = 130.50)
        $line = $calc->calculateLine(2, 450.00, 10.0, 5.0, 0.0);
        $this->assertSame(900.0, $line['gross']);
        $this->assertSame(130.5, $line['discount']);
        $this->assertSame(769.5, $line['net']);

        $res = $calc->calculateQuotationTotals(
            grossSubtotal: $line['gross'],
            lineDiscountTotal: $line['discount'],
            extraDiscountType: 'fixed',
            extraDiscountValue: 10.00,
            vatEnabled: true,
            vatMode: 'after_discount',
            vatRate: 15.0
        );

        // Taxable = 900 - 140.50 = 759.50 -> 15% VAT = 113.93 -> Total = 873.43
        $this->assertTrue($res['vat_enabled']);
        $this->assertSame('after_discount', $res['vat_mode']);
        $this->assertSame(759.5, $res['taxable_base']);
        $this->assertSame(113.93, $res['tax']);
        $this->assertSame(873.43, $res['total']);
    }

    public function test_vat_before_discount_calculates_vat_on_gross_subtotal(): void
    {
        $calc = DiscountCalculationService::getInstance();

        $res = $calc->calculateQuotationTotals(
            grossSubtotal: 1000.00,
            lineDiscountTotal: 100.00,
            extraDiscountType: 'fixed',
            extraDiscountValue: 50.00,
            vatEnabled: true,
            vatMode: 'before_discount',
            vatRate: 15.0
        );

        // VAT on 1000 = 150; Net after all discounts = 850; Grand Total = 850 + 150 = 1000
        $this->assertSame('before_discount', $res['vat_mode']);
        $this->assertSame(1000.0, $res['taxable_base']);
        $this->assertSame(150.0, $res['tax']);
        $this->assertSame(150.0, $res['total_discount']);
        $this->assertSame(1000.0, $res['total']);
    }

    public function test_vat_on_total_applies_vat_on_net_items_then_deducts_quotation_discount(): void
    {
        $calc = DiscountCalculationService::getInstance();

        // Fixed extra discount: Net items = 900 -> 15% VAT = 135 -> Post-VAT = 1035 -> -50 = 985
        $fixedRes = $calc->calculateQuotationTotals(
            grossSubtotal: 1000.00,
            lineDiscountTotal: 100.00,
            extraDiscountType: 'fixed',
            extraDiscountValue: 50.00,
            vatEnabled: true,
            vatMode: 'on_total',
            vatRate: 15.0
        );

        $this->assertSame('on_total', $fixedRes['vat_mode']);
        $this->assertSame(900.0, $fixedRes['taxable_base']);
        $this->assertSame(135.0, $fixedRes['tax']);
        $this->assertSame(50.0, $fixedRes['extra_discount_amount']);
        $this->assertSame(150.0, $fixedRes['total_discount']);
        $this->assertSame(985.0, $fixedRes['total']);

        // Percentage extra discount: Post-VAT = 1035 -> 10% = 103.50 -> Total = 931.50
        $pctRes = $calc->calculateQuotationTotals(
            grossSubtotal: 1000.00,
            lineDiscountTotal: 100.00,
            extraDiscountType: 'percentage',
            extraDiscountValue: 10.0,
            vatEnabled: true,
            vatMode: 'on_total',
            vatRate: 15.0
        );

        $this->assertSame(135.0, $pctRes['tax']);
        $this->assertSame(103.5, $pctRes['extra_discount_amount']);
        $this->assertSame(203.5, $pctRes['total_discount']);
        $this->assertSame(931.5, $pctRes['total']);
    }

    public function test_boundary_conditions_zero_vat_full_discount_and_invalid_inputs_are_clamped(): void
    {
        $calc = DiscountCalculationService::getInstance();

        $zeroVat = $calc->calculateQuotationTotals(
            grossSubtotal: 500.00,
            lineDiscountTotal: 50.00,
            extraDiscountType: 'percentage',
            extraDiscountValue: 150.0, // clamped to 100%
            vatEnabled: true,
            vatMode: 'invalid_mode',
            vatRate: 0.0
        );

        $this->assertSame('after_discount', $zeroVat['vat_mode']);
        $this->assertSame(100.0, $zeroVat['extra_discount_value']);
        $this->assertSame(450.0, $zeroVat['extra_discount_amount']);
        $this->assertSame(0.0, $zeroVat['tax']);
        $this->assertSame(0.0, $zeroVat['total']);

        $negativeInputs = $calc->calculateQuotationTotals(
            grossSubtotal: -100.0,
            lineDiscountTotal: -10.0,
            extraDiscountType: 'fixed',
            extraDiscountValue: -20.0,
            vatEnabled: true,
            vatMode: 'before_discount',
            vatRate: -5.0
        );

        $this->assertSame(0.0, $negativeInputs['subtotal']);
        $this->assertSame(0.0, $negativeInputs['tax']);
        $this->assertSame(0.0, $negativeInputs['total']);
    }
}
