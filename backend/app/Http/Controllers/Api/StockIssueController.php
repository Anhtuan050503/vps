<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchStock;
use App\Models\StockBatch;
use App\Models\StockIssue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockIssueController extends Controller
{
    public function index(Request $request)
    {
        return StockIssue::query()
            ->with([
                'branch:id,code,name',
                'creator:id,name',
            ])
            ->withCount('items')
            ->when(
                $request->filled('branch_id'),
                fn ($query) => $query->where(
                    'branch_id',
                    $request->branch_id
                )
            )
            ->latest('issue_date')
            ->paginate(
                min(
                    max((int) $request->input('per_page', 10), 1),
                    100
                )
            );
    }

    public function show(StockIssue $stockIssue)
    {
        return response()->json([
            'data' => $stockIssue->load([
                'branch:id,code,name',
                'creator:id,name',
                'items.product:id,sku,name,unit',
                'items.allocations.batch:id,unit_cost,received_at',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')
                    ->whereNull('deleted_at'),
            ],
            'issue_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],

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

        $issue = DB::transaction(function () use ($data, $request) {
            $issue = StockIssue::create([
                'code' => 'PX-'.now()->format('YmdHis').'-'
                    .Str::upper(Str::random(4)),
                'branch_id' => $data['branch_id'],
                'created_by' => $request->user()->id,
                'issue_date' => $data['issue_date'],
                'type' => 'internal',
                'status' => 'completed',
                'total_cost' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $issueTotal = 0;

            foreach ($data['items'] as $row) {
                $requested = (float) $row['quantity'];

                $stock = BranchStock::query()
                    ->where('branch_id', $data['branch_id'])
                    ->where('product_id', $row['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $stock ||
                    (float) $stock->quantity < $requested
                ) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Sản phẩm không đủ tổng số lượng tồn kho.',
                        ],
                    ]);
                }

                $batch = StockBatch::query()
                    ->whereKey($row['stock_batch_id'])
                    ->where('branch_id', $data['branch_id'])
                    ->where('product_id', $row['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $batch) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Lô hàng không thuộc sản phẩm hoặc cơ sở này.',
                        ],
                    ]);
                }
                if (
                    (float) $batch->remaining_quantity <
                    $requested
                ) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Số lượng xuất vượt quá tồn của lô được chọn.',
                        ],
                    ]);
                }

                $itemCost = round(
                    $requested * (float) $batch->unit_cost,
                    2
                );

                $item = $issue->items()->create([
                    'product_id' => $row['product_id'],
                    'quantity' => $requested,
                    'total_cost' => $itemCost,
                ]);

                $item->allocations()->create([
                    'stock_batch_id' => $batch->id,
                    'quantity' => $requested,
                    'unit_cost' => $batch->unit_cost,
                    'subtotal' => $itemCost,
                ]);

                $batch->decrement(
                    'remaining_quantity',
                    $requested
                );

                $stock->decrement(
                    'quantity',
                    $requested
                );

                $issueTotal += $itemCost;
            }

            $issue->update([
                'total_cost' => $issueTotal,
            ]);

            return $issue;
        }, 3);

        return response()->json([
            'message' => 'Xuất kho thành công.',
            'data' => $issue->load([
                'branch:id,code,name',
                'creator:id,name',
                'items.product:id,sku,name,unit',
                'items.allocations.batch:id,unit_cost,received_at',
            ]),
        ], 201);
    }
}
