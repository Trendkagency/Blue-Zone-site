<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Services\Finance\FinanceExcelExportService;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialAccountController extends Controller
{
    public function __construct(protected FinanceService $financeService)
    {
    }

    /**
     * List all corporate cash and bank accounts.
     */
    public function index(): View
    {
        $accounts = FinancialAccount::withCount('transactions')->latest('id')->get();
        $totalLiquidity = (float) $accounts->where('is_active', true)->sum('current_balance');

        return view('admin.finance.accounts.index', [
            'accounts' => $accounts,
            'totalLiquidity' => $totalLiquidity,
        ]);
    }

    /**
     * Store new account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:financial_accounts,code',
            'name_en' => 'required|string|max:150',
            'name_ar' => 'required|string|max:150',
            'type' => 'required|in:bank,cash,gateway',
            'bank_name' => 'nullable|string|max:150',
            'account_number' => 'nullable|string|max:100',
            'iban' => 'nullable|string|max:50',
            'currency' => 'required|string|max:10',
            'initial_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $validated['current_balance'] = $validated['initial_balance'];
        $validated['is_active'] = true;

        FinancialAccount::create($validated);

        return redirect()->back()->with('status', __('finance.success_created'));
    }

    /**
     * Show account statement ledger with optional date & direction filtering.
     */
    public function show(Request $request, int $financialAccount): View
    {
        $account = FinancialAccount::findOrFail($financialAccount);

        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $direction = $request->query('direction', 'all');

        $baseQuery = FinancialTransaction::with(['customer', 'supplier', 'order', 'purchaseInvoice', 'expense', 'destinationAccount'])
            ->where('financial_account_id', $account->id);

        if ($dateFrom) {
            $baseQuery->whereDate('transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $baseQuery->whereDate('transaction_date', '<=', $dateTo);
        }
        if (in_array($direction, ['credit', 'debit'], true)) {
            $baseQuery->where('direction', $direction);
        }

        $totalCredits = (float) (clone $baseQuery)->where('direction', 'credit')->sum('amount');
        $totalDebits = (float) (clone $baseQuery)->where('direction', 'debit')->sum('amount');

        $transactions = (clone $baseQuery)
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $otherAccounts = FinancialAccount::where('id', '!=', $account->id)->where('is_active', true)->get();

        return view('admin.finance.accounts.show', [
            'account' => $account,
            'transactions' => $transactions,
            'otherAccounts' => $otherAccounts,
            'totalCredits' => $totalCredits,
            'totalDebits' => $totalDebits,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'selectedDirection' => $direction,
        ]);
    }

    /**
     * Export a single Cash/Bank account statement ledger as formatted Excel (.xlsx).
     */
    public function export(Request $request, int $financialAccount): StreamedResponse
    {
        $account = FinancialAccount::findOrFail($financialAccount);
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $direction = $request->query('direction', 'all');

        $openingBalance = (float) $account->initial_balance;
        if ($dateFrom) {
            $priorCredits = (float) FinancialTransaction::where('financial_account_id', $account->id)
                ->whereDate('transaction_date', '<', $dateFrom)
                ->where('direction', 'credit')
                ->sum('amount');
            $priorDebits = (float) FinancialTransaction::where('financial_account_id', $account->id)
                ->whereDate('transaction_date', '<', $dateFrom)
                ->where('direction', 'debit')
                ->sum('amount');
            $openingBalance = round($openingBalance + $priorCredits - $priorDebits, 2);
        }

        $query = FinancialTransaction::with(['customer', 'supplier', 'order', 'purchaseInvoice', 'expense', 'destinationAccount'])
            ->where('financial_account_id', $account->id)
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc');

        if ($dateFrom) {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }
        if (in_array($direction, ['credit', 'debit'], true)) {
            $query->where('direction', $direction);
        }

        return FinanceExcelExportService::getInstance()->exportAccountStatement(
            $account,
            $query->get(),
            $openingBalance,
            ['date_from' => $dateFrom, 'date_to' => $dateTo, 'direction' => $direction],
            app()->getLocale() === 'ar'
        );
    }

    /**
     * Export consolidated multi-sheet Corporate Treasury workbook (Summary + 1 sheet per account).
     */
    public function exportAll(Request $request): StreamedResponse
    {
        $accounts = FinancialAccount::withCount('transactions')->latest('id')->get();
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $accountLedgers = [];
        foreach ($accounts as $acc) {
            $opening = (float) $acc->initial_balance;
            if ($dateFrom) {
                $priorCredits = (float) FinancialTransaction::where('financial_account_id', $acc->id)
                    ->whereDate('transaction_date', '<', $dateFrom)
                    ->where('direction', 'credit')
                    ->sum('amount');
                $priorDebits = (float) FinancialTransaction::where('financial_account_id', $acc->id)
                    ->whereDate('transaction_date', '<', $dateFrom)
                    ->where('direction', 'debit')
                    ->sum('amount');
                $opening = round($opening + $priorCredits - $priorDebits, 2);
            }

            $txQuery = FinancialTransaction::with(['customer', 'supplier', 'order', 'purchaseInvoice', 'expense', 'destinationAccount'])
                ->where('financial_account_id', $acc->id)
                ->orderBy('transaction_date', 'asc')
                ->orderBy('id', 'asc');

            if ($dateFrom) {
                $txQuery->whereDate('transaction_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $txQuery->whereDate('transaction_date', '<=', $dateTo);
            }

            $txs = $txQuery->get();
            $accountLedgers[$acc->id] = [
                'transactions' => $txs,
                'opening_balance' => $opening,
                'total_credits' => (float) $txs->where('direction', 'credit')->sum('amount'),
                'total_debits' => (float) $txs->where('direction', 'debit')->sum('amount'),
            ];
        }

        return FinanceExcelExportService::getInstance()->exportAllAccountsWorkbook(
            $accounts,
            $accountLedgers,
            ['date_from' => $dateFrom, 'date_to' => $dateTo],
            app()->getLocale() === 'ar'
        );
    }

    /**
     * Transfer funds between two accounts.
     */
    public function transfer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_account_id' => 'required|exists:financial_accounts,id',
            'to_account_id' => 'required|exists:financial_accounts,id|different:from_account_id',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $from = FinancialAccount::findOrFail($validated['from_account_id']);
        $to = FinancialAccount::findOrFail($validated['to_account_id']);

        if ((float) $from->current_balance < (float) $validated['amount']) {
            return redirect()->back()->withErrors(['amount' => 'Insufficient funds in the source account.']);
        }

        try {
            $this->financeService->transferFunds($from, $to, (float) $validated['amount'], $validated);
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('status', __('finance.success_transfer'));
    }
}
