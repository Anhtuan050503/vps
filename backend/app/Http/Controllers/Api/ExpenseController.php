<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        return Expense::query()
            ->with([
                'branch:id,code,name',
                'creator:id,name',
            ])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->filled('branch_id'),
                fn ($query) => $query->where(
                    'branch_id',
                    $request->branch_id
                )
            )
            ->when(
                $request->filled('category'),
                fn ($query) => $query->where(
                    'category',
                    $request->category
                )
            )
            ->when(
                $request->filled('date_from'),
                fn ($query) => $query->whereDate(
                    'expense_date',
                    '>=',
                    $request->date_from
                )
            )
            ->when(
                $request->filled('date_to'),
                fn ($query) => $query->whereDate(
                    'expense_date',
                    '<=',
                    $request->date_to
                )
            )
            ->latest('expense_date')
            ->paginate(15);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['created_by'] = $request->user()->id;

        $expense = Expense::create($data);

        return response()->json([
            'message' => 'Thêm khoản chi thành công.',
            'data' => $expense->load('branch'),
        ], 201);
    }

    public function show(Expense $expense)
    {
        return response()->json([
            'data' => $expense->load(['branch', 'creator']),
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validateData($request));

        return response()->json([
            'message' => 'Cập nhật khoản chi thành công.',
            'data' => $expense->fresh()->load('branch'),
        ]);
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return response()->json([
            'message' => 'Đã chuyển khoản chi vào thùng rác.',
        ]);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')
                    ->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
