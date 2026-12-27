<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchStock;
use App\Models\StockBatch;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        return StockTransfer::query()
            ->with([
                'sourceBranch:id,code,name',
                'destinationBranch:id,code,name',
                'creator:id,name',
            ])
            ->withCount('items')
            ->when(
                $request->filled('branch_id'),
                function ($query) use ($request) {
                    $query->where(function ($subQuery) use ($request) {
                        $subQuery
                            ->where(
                                'source_branch_id',
                                $request->branch_id
                            )
                            ->orWhere(
                                'destination_branch_id',
                                $request->branch_id
                            );
                    });
                }
            )
            ->latest('transfer_date')
            ->paginate(
                min(
                    max((int) $request->input('per_page', 10), 1),
                    100
                )
            );
    }

    public function show(StockTransfer $stockTransfer)
    {
        return response()->json([
            'data' => $stockTransfer->load([
                'sourceBranch:id,code,name',
                'destinationBranch:id,code,name',
                'creator:id,name',
                'items.product:id,sku,name,unit',
                'items.allocations.sourceBatch:id,unit_cost,received_at',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'source_branch_id' => [
                'required',
                Rule::exists('branches', 'id')
                    ->whereNull('deleted_at'),
            ],
            'destination_branch_id' => [
                'required',
                'different:source_branch_id',
                Rule::exists('branches', 'id')
                    ->whereNull('deleted_at'),
            ],
            'transfer_date' => [
                'required',
                'date',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')
                    ->whereNull('deleted_at'),
            ],
            'items.*.stock_batch_id' => [
                'required',
                'integer',
                'distinct',
                'exists:stock_batches,id',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],
        ]);

        $transfer = DB::transaction(function () use (
            $data,
            $request
        ) {
            $transfer = StockTransfer::create([
                'code' => 'CK-'.now()->format('YmdHis').'-'
                    .Str::upper(Str::random(4)),
                'source_branch_id' =>
                    $data['source_branch_id'],
                'destination_branch_id' =>
                    $data['destination_branch_id'],
                'created_by' => $request->user()->id,
                'transfer_date' => $data['transfer_date'],
                'status' => 'completed',
                'total_cost' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $transferTotal = 0;
            foreach ($data['items'] as $row) {
                $requested = (float) $row['quantity'];

                $sourceStock = BranchStock::query()
                    ->where(
                        'branch_id',
                        $data['source_branch_id']
                    )
                    ->where(
                        'product_id',
                        $row['product_id']
                    )
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $sourceStock ||
                    (float) $sourceStock->quantity < $requested
                ) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Sản phẩm không đủ tổng số lượng tồn kho để chuyển.',
                        ],
                    ]);
                }

                $sourceBatch = StockBatch::query()
                    ->whereKey($row['stock_batch_id'])
                    ->where(
                        'branch_id',
                        $data['source_branch_id']
                    )
                    ->where(
                        'product_id',
                        $row['product_id']
                    )
                    ->lockForUpdate()
                    ->first();

                if (! $sourceBatch) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Lô hàng không thuộc sản phẩm hoặc cơ sở xuất.',
                        ],
                    ]);
                }

                if (
                    (float) $sourceBatch->remaining_quantity <
                    $requested
                ) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Số lượng chuyển vượt quá tồn của lô được chọn.',
                        ],
                    ]);
                }

                $itemCost = round(
                    $requested *
                    (float) $sourceBatch->unit_cost,
                    2
                );

                $item = $transfer->items()->create([
                    'product_id' => $row['product_id'],
                    'quantity' => $requested,
                    'total_cost' => $itemCost,
                ]);

                $item->allocations()->create([
                    'source_stock_batch_id' =>
                        $sourceBatch->id,
                    'quantity' => $requested,
                    'unit_cost' => $sourceBatch->unit_cost,
                    'subtotal' => $itemCost,
                ]);

                $sourceBatch->decrement(
                    'remaining_quantity',
                    $requested
                );

                $sourceStock->decrement(
                    'quantity',
                    $requested
                );

                $destinationStock = BranchStock::query()
                    ->where(
                        'branch_id',
                        $data['destination_branch_id']
                    )
                    ->where(
                        'product_id',
                        $row['product_id']
                    )
                    ->lockForUpdate()
                    ->first();

                if (! $destinationStock) {
                    $destinationStock = BranchStock::create([
                        'branch_id' =>
                            $data['destination_branch_id'],
                        'product_id' => $row['product_id'],
                        'quantity' => 0,
                    ]);
                }

                $destinationStock->increment(
                    'quantity',
                    $requested
                );

                StockBatch::create([
                    'stock_receipt_item_id' => null,
                    'stock_transfer_item_id' => $item->id,
                    'branch_id' =>
                        $data['destination_branch_id'],
                    'product_id' => $row['product_id'],
                    'initial_quantity' => $requested,
                    'remaining_quantity' => $requested,
                    'unit_cost' => $sourceBatch->unit_cost,
                    'received_at' => $data['transfer_date'],
                ]);

                $transferTotal += $itemCost;
            }

            $transfer->update([
                'total_cost' => $transferTotal,
            ]);

            return $transfer;
        }, 3);

        return response()->json([
            'message' => 'Chuyển kho thành công.',
            'data' => $transfer->load([
                'sourceBranch:id,code,name',
                'destinationBranch:id,code,name',
                'creator:id,name',
                'items.product:id,sku,name,unit',
                'items.allocations.sourceBatch:id,unit_cost,received_at',
            ]),
        ], 201);
    }
}
