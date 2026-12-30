<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Services\Finance\FinanceExcelExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseCategoryController extends Controller
{
    /**
     * Display the expense categories management module with KPIs & filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $query = ExpenseCategory::query()
            ->withCount('expenses')
            ->withSum('expenses as total_spent', 'total_amount')
            ->ordered();

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%");
            });
        }

        $categories = $query->paginate(20)->withQueryString();

        $allSummary = ExpenseCategory::query()
            ->withCount('expenses')
            ->withSum('expenses as total_spent', 'total_amount')
            ->get();

        $totalCategories = $allSummary->count();
        $activeCategories = $allSummary->where('is_active', true)->count();
        $totalCategorizedSpend = (float) $allSummary->sum(fn ($c) => (float) ($c->total_spent ?? 0));
        $topCategory = $allSummary
            ->filter(fn ($c) => (float) ($c->total_spent ?? 0) > 0)
            ->sortByDesc(fn ($c) => (float) ($c->total_spent ?? 0))
            ->first();

        return view('admin.finance.expense-categories.index', [
            'categories' => $categories,
            'search' => $search,
            'status' => $status,
            'totalCategories' => $totalCategories,
            'activeCategories' => $activeCategories,
            'totalCategorizedSpend' => $totalCategorizedSpend,
            'topCategory' => $topCategory,
        ]);
    }

    /**
     * Store a new expense category (supports both standard form submit & AJAX Quick-Add).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name_en' => ['required_without:name_ar', 'nullable', 'string', 'max:150'],
            'name_ar' => ['required_without:name_en', 'nullable', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('expense_categories', 'code')],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        if ($nameEn === '') {
            $nameEn = $nameAr;
        }
        if ($nameAr === '') {
            $nameAr = $nameEn;
        }

        $rawCode = strtoupper(trim((string) ($validated['code'] ?? '')));
        $code = $rawCode !== ''
            ? $rawCode
            : ExpenseCategory::generateUniqueCode($nameEn);

        $category = ExpenseCategory::create([
            'code' => $code,
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'color' => $validated['color'] ?? '#0A4F78',
            'is_active' => $request->has('is_active') ? (bool) $request->boolean('is_active') : true,
        ]);

        $message = __('finance.expense_category_created');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'category' => [
                    'id' => $category->id,
                    'code' => $category->code,
                    'name_en' => $category->name_en,
                    'name_ar' => $category->name_ar,
                    'localized_name' => $category->localized_name,
                    'color' => $category->color,
                    'is_active' => (bool) $category->is_active,
                ],
                'active_count' => ExpenseCategory::where('is_active', true)->count(),
            ], 201);
        }

        return redirect()->back()->with('status', $message);
    }

    /**
     * Update an existing expense category.
     */
    public function update(Request $request, ExpenseCategory $expenseCategory): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name_en' => ['required_without:name_ar', 'nullable', 'string', 'max:150'],
            'name_ar' => ['required_without:name_en', 'nullable', 'string', 'max:150'],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('expense_categories', 'code')->ignore($expenseCategory->id),
            ],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $nameEn = trim((string) ($validated['name_en'] ?? ''));
        $nameAr = trim((string) ($validated['name_ar'] ?? ''));
        if ($nameEn === '') {
            $nameEn = $nameAr;
        }
        if ($nameAr === '') {
            $nameAr = $nameEn;
        }

        $rawCode = strtoupper(trim((string) ($validated['code'] ?? '')));
        $code = $rawCode !== ''
            ? $rawCode
            : ($expenseCategory->code ?: ExpenseCategory::generateUniqueCode($nameEn, $expenseCategory->id));

        $expenseCategory->update([
            'code' => $code,
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'color' => $validated['color'] ?? $expenseCategory->color ?? '#0A4F78',
            'is_active' => $request->has('is_active') ? (bool) $request->boolean('is_active') : $expenseCategory->is_active,
        ]);

        $message = __('finance.expense_category_updated');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'category' => [
                    'id' => $expenseCategory->id,
                    'code' => $expenseCategory->code,
                    'name_en' => $expenseCategory->name_en,
                    'name_ar' => $expenseCategory->name_ar,
                    'localized_name' => $expenseCategory->localized_name,
                    'color' => $expenseCategory->color,
                    'is_active' => (bool) $expenseCategory->is_active,
                ],
                'active_count' => ExpenseCategory::where('is_active', true)->count(),
            ]);
        }

        return redirect()->back()->with('status', $message);
    }

    /**
     * Toggle active/inactive status of an expense category.
     */
    public function toggleStatus(Request $request, ExpenseCategory $expenseCategory): RedirectResponse|JsonResponse
    {
        $expenseCategory->update([
            'is_active' => ! $expenseCategory->is_active,
        ]);

        $message = $expenseCategory->is_active
            ? __('finance.expense_category_activated')
            : __('finance.expense_category_deactivated');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'is_active' => (bool) $expenseCategory->is_active,
                'active_count' => ExpenseCategory::where('is_active', true)->count(),
            ]);
        }

        return redirect()->back()->with('status', $message);
    }

    /**
     * Delete an expense category only when it has no linked expenses.
     */
    public function destroy(Request $request, ExpenseCategory $expenseCategory): RedirectResponse|JsonResponse
    {
        if ($expenseCategory->expenses()->exists()) {
            $errorMsg = __('finance.expense_category_delete_blocked');

            if ($request->expectsJson()) {
                return response()->json(['message' => $errorMsg], 422);
            }

            return redirect()->back()->with('error', $errorMsg);
        }

        $expenseCategory->delete();

        $message = __('finance.expense_category_deleted');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'active_count' => ExpenseCategory::where('is_active', true)->count(),
            ]);
        }

        return redirect()->back()->with('status', $message);
    }

    /**
     * Idempotently load standard default operating expense categories.
     */
    public function seedDefaults(): RedirectResponse
    {
        $created = 0;

        foreach (ExpenseCategory::defaultCatalog() as $item) {
            $model = ExpenseCategory::firstOrCreate(
                ['code' => $item['code']],
                $item
            );
            if ($model->wasRecentlyCreated) {
                $created++;
            }
        }

        $message = $created > 0
            ? __('finance.expense_categories_seeded', ['count' => $created])
            : __('finance.expense_categories_already_seeded');

        return redirect()->back()->with('status', $message);
    }

    /**
     * Export filtered expense categories summary as formatted Excel (.xlsx).
     */
    public function export(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $query = ExpenseCategory::query()
            ->withCount('expenses')
            ->withSum('expenses as total_spent', 'total_amount')
            ->ordered();

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%");
            });
        }

        return FinanceExcelExportService::getInstance()->exportExpenseCategories(
            $query->get(),
            ['status' => $status, 'search' => $search],
            app()->getLocale() === 'ar'
        );
    }
}
