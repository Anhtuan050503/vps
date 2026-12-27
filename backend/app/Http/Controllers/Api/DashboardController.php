<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\StockIssue;
use Illuminate\Http\Request;
use App\Models\InvoicePayment;
use Carbon\Carbon;
use App\Models\BranchStock;
use App\Models\InvoiceItem;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            
        ]);

       $dateFrom = isset($data['date_from'])
    ? Carbon::parse($data['date_from'])->startOfDay()
    : now()->startOfMonth();
$dateTo = isset($data['date_to'])
    ? Carbon::parse($data['date_to'])->endOfDay()
    : now()->endOfDay();
        $branchId = $data['branch_id'] ?? null;

        $invoices = Invoice::query()
            ->where('status', 'completed')
            ->whereBetween('invoice_date', [$dateFrom, $dateTo])
            ->when(
                $branchId,
                fn ($query) => $query->where('branch_id', $branchId)
            );

        $expenses = Expense::query()
            ->whereBetween('expense_date', [$dateFrom, $dateTo])
            ->when(
                $branchId,
                fn ($query) => $query->where('branch_id', $branchId)
            );

        $internalIssues = StockIssue::query()
            ->where('status', 'completed')
            ->where('type', 'internal')
            ->whereBetween('issue_date', [$dateFrom, $dateTo])
            ->when(
                $branchId,
                fn ($query) => $query->where('branch_id', $branchId)
            );

        $revenue = (float) (clone $invoices)->sum('total_amount');
       $costOfGoods = (float) InvoiceItem::query()
    ->where('item_type', 'product')
    ->whereHas('invoice', function ($query) use (
        $dateFrom,
        $dateTo,
        $branchId
    ) {
        $query
            ->where('status', 'completed')
            ->whereBetween('invoice_date', [
                $dateFrom,
                $dateTo,
            ])
            ->when(
                $branchId,
                fn ($query) =>
                    $query->where('branch_id', $branchId)
            );
    })
    ->sum('total_cost');

        $collected = (float) InvoicePayment::query()
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->whereHas('invoice', function ($query) use ($branchId) {
        $query->where('status', 'completed')
            ->when(
                $branchId,
                fn ($q) => $q->where('branch_id', $branchId)
            );
    })
            ->sum('amount');
                $receivable = (float) Invoice::query()
            ->where('status', 'completed')
            ->when(
        $branchId,
        fn ($query) => $query->where('branch_id', $branchId)
    )
            ->selectRaw('SUM(total_amount - paid_amount) AS debt')
            ->value('debt');

        $expenseTotal = (float) $expenses->sum('amount');
        $internalCost = (float) $internalIssues->sum('total_cost');
        $otherCosts = $expenseTotal + $internalCost;
        $grossProfit = $revenue - $costOfGoods;
        $profit = $revenue - $costOfGoods - $otherCosts;
        $profitMargin = $revenue > 0
            ? round(($profit / $revenue) * 100, 2)
            : 0;
        $unpaidInvoices = Invoice::query()
            ->with([
                'customer:id,name,phone',
                'vehicle:id,license_plate',
            ])
            ->where('status', 'completed')
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->when(
        $branchId,
        fn ($query) => $query->where('branch_id', $branchId)
            )
            ->latest('invoice_date')
            ->limit(5)
            ->get([
                'id',
                'code',
                'customer_id',
                'vehicle_id',
                'invoice_date',
                'total_amount',
                'paid_amount',
                'payment_status',
            ]);

        $lowStocks = BranchStock::query()
            ->with('product:id,sku,name,unit,minimum_stock')
            ->whereHas('product', function ($query) {
                $query->whereColumn(
                    'branch_stocks.quantity',
                    '<=',
                    'products.minimum_stock'
                );
            })
    ->when(
        $branchId,
        fn ($query) => $query->where('branch_id', $branchId)
    )
    ->orderBy('quantity')
    ->limit(5)
    ->get();
    
    
        return response()->json([
            'data' => [
                'revenue' => $revenue,
                'collected_amount' => $collected,
                'cost_of_goods' => $costOfGoods,
                'expense_total' => $expenseTotal,
                'internal_usage_cost' => $internalCost,
                'other_costs' => $otherCosts,
                'profit' => $profit,
                'invoice_count' => (clone $invoices)->count(),
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'receivable' => $receivable,
                'profit_margin' => $profitMargin,
                'gross_profit' => $grossProfit,
                'unpaid_invoice_count' => Invoice::query()
    ->where('status', 'completed')
    ->whereColumn('paid_amount', '<', 'total_amount')
    ->when(
        $branchId,
        fn ($query) => $query->where('branch_id', $branchId)
    )
    ->count(),
'low_stock_count' => BranchStock::query()
    ->whereHas('product', function ($query) {
        $query->whereColumn(
            'branch_stocks.quantity',
            '<=',
            'products.minimum_stock'
        );
    })
    ->when(
        $branchId,
        fn ($query) => $query->where('branch_id', $branchId)
    )
    ->count(),
'unpaid_invoices' => $unpaidInvoices,
'low_stocks' => $lowStocks,

            ],
        ]);
    }
}
