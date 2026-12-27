<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        return Product::query()
            ->with(['category:id,name'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->filled('product_category_id'),
                fn ($query) => $query->where(
                    'product_category_id',
                    $request->product_category_id
                )
            )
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

    }

    public function store(Request $request)
    {
        $product = Product::create($this->validateData($request));

        return response()->json([
            'message' => 'Thêm sản phẩm thành công.',
            'data' => $product->load(['category']),
        ], 201);
    }

    public function show(Product $product)
    {
        return response()->json([
            'data' => $product->load(['category']),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validateData($request, $product));

        return response()->json([
            'message' => 'Cập nhật sản phẩm thành công.',
            'data' => $product->fresh()->load(['category', ]),
        ]);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'message' => 'Đã chuyển sản phẩm vào thùng rác.',
        ]);
    }

    public function trash()
    {
        return Product::onlyTrashed()
            ->with(['category:id,name'])
            ->latest('deleted_at')
            ->paginate(10);
    }

    public function restore(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return response()->json([
            'message' => 'Khôi phục sản phẩm thành công.',
        ]);
    }

  public function forceDelete(int $id)
{
    $product = Product::onlyTrashed()->findOrFail($id);

    $tables = [
        'branch_stocks',
        'stock_receipt_items',
        'stock_issue_items',
        'stock_transfer_items',
        'invoice_items',
    ];

    foreach ($tables as $table) {
        if (
            DB::table($table)
                ->where('product_id', $product->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'product' => [
                    'Không thể xóa vĩnh viễn sản phẩm đã phát sinh giao dịch.',
                ],
            ]);
        }
    }

    $product->forceDelete();

    return response()->json([
        'message' => 'Đã xóa vĩnh viễn sản phẩm.',
    ]);
}


    private function validateData(
        Request $request,
        ?Product $product = null
    ): array {
        return $request->validate([
            
            'name' => ['required', 'string', 'max:255'],
            'product_category_id' => [
                'nullable',
                Rule::exists('product_categories', 'id')
                    ->whereNull('deleted_at'),
            ],
            
            'unit' => ['required', 'string', 'max:50'],
            'image' => ['nullable', 'string', 'max:255'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'list_price' => ['required', 'numeric', 'min:0'],
            'minimum_stock' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
