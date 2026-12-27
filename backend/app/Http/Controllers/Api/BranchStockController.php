<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchStock;
use Illuminate\Http\Request;

class BranchStockController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $branchId = $data['branch_id'] ?? null;

        $stocks = BranchStock::query()
            ->with([
                'branch:id,code,name',

                'product' => function ($query) use ($branchId) {
                    $query
                        ->select([
                            'id',
                            'sku',
                            'name',
                            'unit',
                            'minimum_stock',
                            'list_price',
                            'is_active',
                        ])
                        ->with([
                            'stockBatches' => function (
                                $batchQuery
                            ) use ($branchId) {
                                $batchQuery
                                    ->select([
                                        'id',
                                        'branch_id',
                                        'product_id',
                                        'remaining_quantity',
                                        'unit_cost',
                                        'received_at',
                                    ])
                                    ->where(
                                        'remaining_quantity',
                                        '>',
                                        0
                                    )
                                    ->when(
                                        $branchId,
                                        fn ($query) =>
                                            $query->where(
                                                'branch_id',
                                                $branchId
                                            )
                                    )
                                    ->orderBy('received_at')
                                    ->orderBy('id');
                            },
                        ]);
                },
            ])
            ->when(
                $branchId,
                fn ($query) =>
                    $query->where('branch_id', $branchId)
            )
            ->when(
                $data['search'] ?? null,
                function ($query, $search) {
                    $query->whereHas(
                        'product',
                        function ($productQuery) use ($search) {
                            $productQuery
                                ->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'sku',
                                    'like',
                                    "%{$search}%"
                                );
                        }
                    );
                }
            )
            ->where('quantity', '>', 0)
            ->orderBy('product_id')
            ->paginate($data['per_page'] ?? 20);

        return response()->json($stocks);
    }
}
