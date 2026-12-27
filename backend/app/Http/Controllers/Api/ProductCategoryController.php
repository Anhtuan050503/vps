<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = ProductCategory::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->has('is_active'),
                fn ($query) => $query->where(
                    'is_active',
                    $request->boolean('is_active')
                )
            )
            ->orderBy('name')
            ->paginate(10);

        return response()->json($categories);
    }
    public function trash()
{
    return response()->json(
        ProductCategory::onlyTrashed()
            ->latest('deleted_at')
            ->paginate(10)
    );
}

public function restore(int $id)
{
    $category = ProductCategory::onlyTrashed()->findOrFail($id);
    $category->restore();

    return response()->json([
        'message' => 'Khôi phục danh mục thành công.',
        'data' => $category,
    ]);
}

public function forceDelete(int $id)
{
    $category = ProductCategory::onlyTrashed()->findOrFail($id);

    $hasProducts = DB::table('products')
        ->where('product_category_id', $category->id)
        ->exists();

    if ($hasProducts) {
        throw ValidationException::withMessages([
            'category' => [
                'Không thể xóa danh mục đang được sản phẩm sử dụng.',
            ],
        ]);
    }

    $category->forceDelete();

    return response()->json([
        'message' => 'Đã xóa vĩnh viễn danh mục.',
    ]);
}


    public function store(Request $request)
    {
        $category = ProductCategory::create(
            $this->validateData($request)
        );

        return response()->json([
            'message' => 'Thêm danh mục thành công.',
            'data' => $category,
        ], 201);
    }

    public function show(ProductCategory $productCategory)
    {
        return response()->json([
            'data' => $productCategory,
        ]);
    }
    
    public function update(
        Request $request,
        ProductCategory $productCategory
    ) {
        $productCategory->update(
            $this->validateData($request, $productCategory)
        );

        return response()->json([
            'message' => 'Cập nhật danh mục thành công.',
            'data' => $productCategory->fresh(),
        ]);
    }

    public function destroy(ProductCategory $productCategory)
    {
        $productCategory->delete();

        return response()->json([
            'message' => 'Đã xóa danh mục sản phẩm.',
        ]);
    }

    private function validateData(
        Request $request,
        ?ProductCategory $category = null
    ): array {
        return $request->validate([
           
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
