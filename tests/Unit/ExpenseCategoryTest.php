<?php

namespace Tests\Unit;

use App\Models\ExpenseCategory;
use App\Services\Finance\FinanceExcelExportService;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExpenseCategoryTest extends TestCase
{
    public function test_default_catalog_has_valid_unique_categories(): void
    {
        $catalog = ExpenseCategory::defaultCatalog();

        $this->assertCount(8, $catalog);

        $codes = array_column($catalog, 'code');
        $this->assertSame($codes, array_values(array_unique($codes)));

        foreach ($catalog as $entry) {
            $this->assertNotEmpty($entry['code']);
            $this->assertNotEmpty($entry['name_en']);
            $this->assertNotEmpty($entry['name_ar']);
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $entry['color']);
            $this->assertTrue($entry['is_active']);
        }
    }

    public function test_generate_unique_code_formats_clean_uppercase_prefix(): void
    {
        $this->assertSame('EXP-OFFICERENT', ExpenseCategory::generateUniqueCode('Office Rent', null, false));
        $this->assertMatchesRegularExpression('/^EXP-[A-Z0-9]{1,12}$/', ExpenseCategory::generateUniqueCode('إيجار المكتب', null, false));
        $this->assertSame('EXP-CAT', ExpenseCategory::generateUniqueCode('', null, false));
    }

    public function test_localized_name_respects_locale_with_fallback(): void
    {
        $category = new ExpenseCategory([
            'name_en' => 'Office Rent',
            'name_ar' => 'إيجار المكتب',
        ]);

        app()->setLocale('en');
        $this->assertSame('Office Rent', $category->localized_name);

        app()->setLocale('ar');
        $this->assertSame('إيجار المكتب', $category->localized_name);

        $onlyEn = new ExpenseCategory(['name_en' => 'Cloud Hosting', 'name_ar' => '']);
        app()->setLocale('ar');
        $this->assertSame('Cloud Hosting', $onlyEn->localized_name);
    }

    public function test_excel_export_streams_valid_expense_categories_workbook(): void
    {
        $catA = new ExpenseCategory([
            'code' => 'EXP-FACILITY',
            'name_en' => 'Rent & Utilities',
            'name_ar' => 'الإيجارات والمرافق',
            'color' => '#EF4444',
            'is_active' => true,
        ]);
        $catA->setAttribute('expenses_count', 3);
        $catA->setAttribute('total_spent', 15000.00);

        $catB = new ExpenseCategory([
            'code' => 'EXP-MARKETING',
            'name_en' => 'Marketing',
            'name_ar' => 'التسويق',
            'color' => '#67B34A',
            'is_active' => false,
        ]);
        $catB->setAttribute('expenses_count', 1);
        $catB->setAttribute('total_spent', 5000.00);

        $response = FinanceExcelExportService::getInstance()->exportExpenseCategories(
            new Collection([$catA, $catB]),
            ['status' => 'all'],
            false
        );

        ob_start();
        $response->sendContent();
        $binary = ob_get_clean();

        $this->assertNotEmpty($binary);

        $tmpFile = tempnam(sys_get_temp_dir(), 'exp_cat_').'.xlsx';
        file_put_contents($tmpFile, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('Expense Categories', $sheet->getTitle());
            $this->assertStringContainsString('EXP-FACILITY', (string) $sheet->getCell('A8')->getValue());
            $this->assertSame(3, (int) $sheet->getCell('F8')->getValue());
            $this->assertSame(15000.0, (float) $sheet->getCell('G8')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }
}
