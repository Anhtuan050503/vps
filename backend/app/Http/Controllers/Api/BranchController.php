<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class BranchController extends Controller
{
    public function index(Request $request)
    {
        $branches = Branch::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->has('is_active'),
                fn ($query) => $query->where(
                    'is_active',
                    $request->boolean('is_active')
                )
            )
            
            ->latest()
            ->paginate(
    min(max((int) $request->input('per_page', 10), 1), 100)
);

        return response()->json($branches);
    }
    public function trash()
{
    return response()->json(
        Branch::onlyTrashed()
            ->latest('deleted_at')
            ->paginate(10)
    );
}

public function restore(int $id)
{
    $branch = Branch::onlyTrashed()->findOrFail($id);
    $branch->restore();

    return response()->json([
        'message' => 'Khôi phục chi nhánh thành công.',
        'data' => $branch,
    ]);
}

public function forceDelete(int $id)
{
    $branch = Branch::onlyTrashed()->findOrFail($id);

    $hasTransactions =
        DB::table('branch_stocks')
            ->where('branch_id', $id)->exists()
        || DB::table('stock_receipts')
            ->where('branch_id', $id)->exists()
        || DB::table('stock_issues')
            ->where('branch_id', $id)->exists()
        || DB::table('stock_transfers')
            ->where('source_branch_id', $id)
            ->orWhere('destination_branch_id', $id)
            ->exists()
        || DB::table('invoices')
            ->where('branch_id', $id)->exists()
        || DB::table('expenses')
            ->where('branch_id', $id)->exists();

    if ($hasTransactions) {
        throw ValidationException::withMessages([
            'branch' => [
                'Không thể xóa vĩnh viễn cơ sở đã phát sinh dữ liệu.',
            ],
        ]);
    }

    $branch->forceDelete();

    return response()->json([
        'message' => 'Đã xóa vĩnh viễn cơ sở.',
    ]);
}


    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $branch = Branch::create($data);

        return response()->json([
            'message' => 'Thêm chi nhánh thành công.',
            'data' => $branch,
        ], 201);
    }

    public function show(Branch $branch)
    {
        return response()->json(['data' => $branch]);
    }

    public function update(Request $request, Branch $branch)
    {
        $data = $this->validateData($request, $branch);
        $branch->update($data);

        return response()->json([
            'message' => 'Cập nhật chi nhánh thành công.',
            'data' => $branch->fresh(),
        ]);
    }

    public function destroy(Branch $branch)
    {
        $branch->delete();

        return response()->json([
            'message' => 'Đã xóa chi nhánh.',
        ]);
    }

    private function validateData(Request $request, ?Branch $branch = null): array
    {
        return $request->validate([
            
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
