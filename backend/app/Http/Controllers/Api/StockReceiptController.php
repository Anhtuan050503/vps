<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchStock;
use App\Models\StockBatch;
use App\Models\StockReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StockReceiptController extends Controller
{
    public function index(Request $request)
    {
        return StockReceipt::query()
            ->with(['branch:id,code,name', 'creator:id,name'])
            ->withCount('items')
            ->when(
                $request->filled('branch_id'),
                fn ($query) => $query->where(
                    'branch_id',
                    $request->branch_id
                )
            )
            ->latest('receipt_date')
            ->paginate(10);
    }

    public function show(StockReceipt $stockReceipt)
    {
        return response()->json([
            'data' => $stockReceipt->load([
                'branch:id,code,name',
                'creator:id,name',
                'items.product:id,sku,name,unit',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')->whereNull('deleted_at'),
            ],
            'receipt_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $receipt = DB::transaction(function () use ($data, $request) {
            $receipt = StockReceipt::create([
                'code' => 'PN-'.now()->format('YmdHis')
                    .'-'.Str::upper(Str::random(4)),
                'branch_id' => $data['branch_id'],
                'created_by' => $request->user()->id,
                'receipt_date' => $data['receipt_date'],
                'total_amount' => 0,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ]);

            $total = 0;

            foreach ($data['items'] as $row) {
                $subtotal = round(
                    $row['quantity'] * $row['unit_cost'],
                    2
                );

                $item = $receipt->items()->create([
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                    'subtotal' => $subtotal,
                ]);

                StockBatch::create([
                    'stock_receipt_item_id' => $item->id,
                    'branch_id' => $data['branch_id'],
                    'product_id' => $row['product_id'],
                    'initial_quantity' => $row['quantity'],
                    'remaining_quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                    'received_at' => $data['receipt_date'],
                ]);

                $stock = BranchStock::firstOrCreate(
                    [
                        'branch_id' => $data['branch_id'],
                        'product_id' => $row['product_id'],
                    ],
                    ['quantity' => 0]
                );

                $stock->increment('quantity', $row['quantity']);
                $total += $subtotal;
            }

            $receipt->update(['total_amount' => $total]);

            return $receipt;
        }, 3);

        return response()->json([
            'message' => 'Nhập kho thành công.',
            'data' => $receipt->load('items.product'),
        ], 201);
    }
}
