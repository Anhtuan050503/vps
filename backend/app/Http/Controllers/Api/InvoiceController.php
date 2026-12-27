<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchStock;
use App\Models\Invoice;
use App\Models\StockBatch;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        return Invoice::query()
            ->with([
                'branch:id,code,name',
                'customer:id,code,name,phone',
                'vehicle:id,license_plate',
            ])
            ->withCount('items')
            ->when(
                $request->filled('branch_id'),
                fn ($query) => $query->where(
                    'branch_id',
                    $request->branch_id
                )
            )
            ->when(
                $request->filled('date_from'),
                fn ($query) => $query->whereDate(
                    'invoice_date',
                    '>=',
                    $request->date_from
                )
            )
            ->when(
                $request->filled('date_to'),
                fn ($query) => $query->whereDate(
                    'invoice_date',
                    '<=',
                    $request->date_to
                )
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where(
                    'status',
                    $request->status
                )
            )
            ->when(
                $request->filled('payment_status'),
                function ($query) use ($request) {
                    if ($request->payment_status === 'debt') {
                        $query
                            ->where('status', 'completed')
                            ->whereColumn(
                                'paid_amount',
                                '<',
                                'total_amount'
                            );

                        return;
                    }

                    $query->where(
                        'payment_status',
                        $request->payment_status
                    );
                }
            )
            ->when($request->search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhereHas(
                            'customer',
                            function ($customer) use ($search) {
                                $customer
                                    ->where(
                                        'name',
                                        'like',
                                        "%{$search}%"
                                    )
                                    ->orWhere(
                                        'phone',
                                        'like',
                                        "%{$search}%"
                                    );
                            }
                        )
                        ->orWhereHas(
                            'vehicle',
                            fn ($vehicle) => $vehicle->where(
                                'license_plate',
                                'like',
                                "%{$search}%"
                            )
                        );
                });
            })
            ->latest('invoice_date')
            ->paginate(
                min(
                    max((int) $request->input('per_page', 10), 1),
                    100
                )
            );
    }

    public function show(Invoice $invoice)
    {
        return response()->json([
            'data' => $invoice->load([
                'branch:id,code,name,address,phone',
                'customer:id,code,name,phone,address',
                'vehicle:id,customer_id,license_plate,brand,model',
                'creator:id,name',
                'items.product:id,sku,name,unit',
                'items.stockBatch:id,unit_cost,remaining_quantity',
                'items.allocations',
                'payments.creator:id,name',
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
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')
                    ->whereNull('deleted_at'),
            ],
            'vehicle_id' => [
                'nullable',
                Rule::exists('vehicles', 'id')
                    ->whereNull('deleted_at'),
            ],
            'invoice_date' => ['required', 'date'],
            'status' => [
                'required',
                Rule::in(['draft', 'completed']),
            ],
            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'paid_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'notes' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],

            'items.*.item_type' => [
                'required',
                Rule::in(['product', 'service']),
            ],
            'items.*.product_id' => [
                'nullable',
                Rule::exists('products', 'id')
                    ->whereNull('deleted_at'),
            ],
            'items.*.stock_batch_id' => [
                'nullable',
                'integer',
                'exists:stock_batches,id',
            ],
            'items.*.description' => [
                'required',
                'string',
                'max:255',
            ],
            'items.*.warranty_months' => [
                'nullable',
                'integer',
                'min:0',
                'max:1200',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'items.*.unit_price' => [
                'required',
                'numeric',
                'min:0',
            ],
            'items.*.notes' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $this->validateVehicleCustomer($data);
        $this->validateProductRows($data['items']);

        if ($data['status'] === 'draft') {
            return $this->storeDraft($data, $request);
        }

        return $this->storeCompleted($data, $request);
    }

    private function validateVehicleCustomer(array $data): void
    {
        if (empty($data['vehicle_id'])) {
            return;
        }

        if (empty($data['customer_id'])) {
            throw ValidationException::withMessages([
                'vehicle_id' => [
                    'Phải chọn khách hàng trước khi chọn xe.',
                ],
            ]);
        }

        $vehicleBelongsToCustomer = Vehicle::query()
            ->whereKey($data['vehicle_id'])
            ->where('customer_id', $data['customer_id'])
            ->whereNull('deleted_at')
            ->exists();

        if (! $vehicleBelongsToCustomer) {
            throw ValidationException::withMessages([
                'vehicle_id' => [
                    'Xe được chọn không thuộc khách hàng này.',
                ],
            ]);
        }
    }

    private function validateProductRows(array $items): void
    {
        $batchIds = [];

        foreach ($items as $row) {
            if ($row['item_type'] !== 'product') {
                continue;
            }

            if (
                empty($row['product_id']) ||
                empty($row['stock_batch_id'])
            ) {
                throw ValidationException::withMessages([
                    'items' => [
                        'Mỗi dòng sản phẩm phải chọn đúng lô hàng.',
                    ],
                ]);
            }

            if (in_array($row['stock_batch_id'], $batchIds)) {
                throw ValidationException::withMessages([
                    'items' => [
                        'Một lô hàng chỉ được chọn một lần trong hóa đơn.',
                    ],
                ]);
            }

            $batchIds[] = $row['stock_batch_id'];
        }
    }
    private function storeDraft(
        array $data,
        Request $request
    ) {
        $invoice = DB::transaction(function () use ($data, $request) {
            $subtotal = 0;

            foreach ($data['items'] as $row) {
                $subtotal += round(
                    (float) $row['quantity'] *
                    (float) $row['unit_price'],
                    2
                );

                if ($row['item_type'] === 'product') {
                    $this->validateSelectedBatch(
                        $row,
                        (int) $data['branch_id']
                    );
                }
            }

            $discount = round(
                (float) ($data['discount_amount'] ?? 0),
                2
            );

            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => [
                        'Giảm giá không được vượt quá tạm tính.',
                    ],
                ]);
            }

            $invoice = Invoice::create([
                'code' => 'BN-'.now()->format('YmdHis').'-'
                    .Str::upper(Str::random(4)),
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'created_by' => $request->user()->id,
                'invoice_date' => $data['invoice_date'],
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $subtotal - $discount,
                'paid_amount' => 0,
                'total_cost' => 0,
                'payment_status' => 'unpaid',
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $row) {
                $lineTotal = round(
                    (float) $row['quantity'] *
                    (float) $row['unit_price'],
                    2
                );

                $invoice->items()->create([
                    'item_type' => $row['item_type'],
                    'product_id' =>
                        $row['item_type'] === 'product'
                            ? $row['product_id']
                            : null,
                    'stock_batch_id' =>
                        $row['item_type'] === 'product'
                            ? $row['stock_batch_id']
                            : null,
                    'description' => $row['description'],
                    'warranty_months' =>
                        $row['warranty_months'] ?? null,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'subtotal' => $lineTotal,
                    'total_cost' => 0,
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            return $invoice;
        }, 3);

        return response()->json([
            'message' => 'Lưu bản nháp thành công.',
            'data' => $invoice->load([
                'items.product',
                'items.stockBatch',
            ]),
        ], 201);
    }

    private function validateSelectedBatch(
        array $row,
        int $branchId
    ): StockBatch {
        $batch = StockBatch::query()
            ->whereKey($row['stock_batch_id'])
            ->where('branch_id', $branchId)
            ->where('product_id', $row['product_id'])
            ->first();

        if (! $batch) {
            throw ValidationException::withMessages([
                'items' => [
                    "Lô hàng của {$row['description']} không hợp lệ.",
                ],
            ]);
        }

        return $batch;
    }
    private function storeCompleted(
        array $data,
        Request $request
    ) {
        $invoice = DB::transaction(function () use ($data, $request) {
            $subtotal = 0;
            $totalCost = 0;

            foreach ($data['items'] as $row) {
                $subtotal += round(
                    (float) $row['quantity'] *
                    (float) $row['unit_price'],
                    2
                );
            }

            $discount = round(
                (float) ($data['discount_amount'] ?? 0),
                2
            );

            $paid = round(
                (float) ($data['paid_amount'] ?? 0),
                2
            );

            $total = round($subtotal - $discount, 2);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => [
                        'Giảm giá không được vượt quá tạm tính.',
                    ],
                ]);
            }

            if ($paid > $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => [
                        'Tiền thanh toán không được vượt quá tổng hóa đơn.',
                    ],
                ]);
            }

            $invoice = Invoice::create([
                'code' => 'HD-'.now()->format('YmdHis').'-'
                    .Str::upper(Str::random(4)),
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'created_by' => $request->user()->id,
                'invoice_date' => $data['invoice_date'],
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'total_cost' => 0,
                'payment_status' => 'unpaid',
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $row) {
                $lineTotal = round(
                    (float) $row['quantity'] *
                    (float) $row['unit_price'],
                    2
                );

                $itemCost = 0;

                $item = $invoice->items()->create([
                    'item_type' => $row['item_type'],
                    'product_id' =>
                        $row['item_type'] === 'product'
                            ? $row['product_id']
                            : null,
                    'stock_batch_id' =>
                        $row['item_type'] === 'product'
                            ? $row['stock_batch_id']
                            : null,
                    'description' => $row['description'],
                    'warranty_months' =>
                        $row['warranty_months'] ?? null,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'subtotal' => $lineTotal,
                    'total_cost' => 0,
                    'notes' => $row['notes'] ?? null,
                ]);

                if ($row['item_type'] !== 'product') {
                    continue;
                }

                $requested = (float) $row['quantity'];

                $stock = BranchStock::query()
                    ->where('branch_id', $data['branch_id'])
                    ->where('product_id', $row['product_id'])
                    ->lockForUpdate()
                    ->first();

                $batch = StockBatch::query()
                    ->whereKey($row['stock_batch_id'])
                    ->where('branch_id', $data['branch_id'])
                    ->where('product_id', $row['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $stock || ! $batch) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Sản phẩm hoặc lô {$row['description']} không hợp lệ.",
                        ],
                    ]);
                }

                if (
                    (float) $stock->quantity < $requested ||
                    (float) $batch->remaining_quantity < $requested
                ) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Lô hàng {$row['description']} không đủ số lượng.",
                        ],
                    ]);
                }

                $itemCost = round(
                    $requested * (float) $batch->unit_cost,
                    2
                );

                $item->allocations()->create([
                    'stock_batch_id' => $batch->id,
                    'quantity' => $requested,
                    'unit_cost' => $batch->unit_cost,
                    'subtotal' => $itemCost,
                ]);

                $batch->decrement('remaining_quantity', $requested);
                $stock->decrement('quantity', $requested);

                $item->update(['total_cost' => $itemCost]);
                $totalCost += $itemCost;
            }

            $paymentStatus = $paid <= 0
                ? 'unpaid'
                : ($paid < $total ? 'partial' : 'paid');

            $invoice->update([
                'total_cost' => $totalCost,
                'payment_status' => $paymentStatus,
            ]);

            if ($paid > 0) {
                $invoice->payments()->create([
                    'created_by' => $request->user()->id,
                    'payment_date' => $data['invoice_date'],
                    'amount' => $paid,
                    'method' => 'cash',
                    'notes' => 'Thanh toán khi lập hóa đơn.',
                ]);
            }

            return $invoice;
        }, 3);

        return response()->json([
            'message' => 'Tạo hóa đơn thành công.',
            'data' => $invoice->load([
                'items.product',
                'items.stockBatch',
                'payments.creator:id,name',
            ]),
        ], 201);
    }
    public function confirm(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => [
                'nullable',
                Rule::in(['cash', 'bank_transfer', 'other']),
            ],
        ]);

        $invoice = DB::transaction(function () use (
            $invoice,
            $data,
            $request
        ) {
            $invoice = Invoice::query()
                ->with('items')
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages([
                    'invoice' => [
                        'Chỉ bản nháp mới có thể được xác nhận.',
                    ],
                ]);
            }

            $totalCost = 0;

            foreach ($invoice->items as $item) {
                if ($item->item_type !== 'product') {
                    continue;
                }

                if (! $item->product_id || ! $item->stock_batch_id) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Dòng {$item->description} chưa chọn lô hàng.",
                        ],
                    ]);
                }

                $requested = (float) $item->quantity;

                $stock = BranchStock::query()
                    ->where('branch_id', $invoice->branch_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                $batch = StockBatch::query()
                    ->whereKey($item->stock_batch_id)
                    ->where('branch_id', $invoice->branch_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $stock || ! $batch) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Sản phẩm hoặc lô {$item->description} không hợp lệ.",
                        ],
                    ]);
                }

                if (
                    (float) $stock->quantity < $requested ||
                    (float) $batch->remaining_quantity < $requested
                ) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Lô hàng {$item->description} không đủ số lượng.",
                        ],
                    ]);
                }

                $itemCost = round(
                    $requested * (float) $batch->unit_cost,
                    2
                );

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

                $stock->decrement('quantity', $requested);

                $item->update([
                    'total_cost' => $itemCost,
                ]);

                $totalCost += $itemCost;
            }

            $paidAmount = round(
                (float) ($data['paid_amount'] ?? 0),
                2
            );

            if ($paidAmount > (float) $invoice->total_amount) {
                throw ValidationException::withMessages([
                    'paid_amount' => [
                        'Tiền thanh toán không được vượt quá tổng hóa đơn.',
                    ],
                ]);
            }
            $paymentStatus = $paidAmount <= 0
                ? 'unpaid'
                : (
                    $paidAmount < (float) $invoice->total_amount
                        ? 'partial'
                        : 'paid'
                );

            $invoice->update([
                'code' => 'HD-'.now()->format('YmdHis').'-'
                    .Str::upper(Str::random(4)),
                'status' => 'completed',
                'total_cost' => $totalCost,
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
            ]);

            if ($paidAmount > 0) {
                $invoice->payments()->create([
                    'created_by' => $request->user()->id,
                    'payment_date' => now(),
                    'amount' => $paidAmount,
                    'method' => $data['payment_method'] ?? 'cash',
                    'notes' => 'Thanh toán khi xác nhận bản nháp.',
                ]);
            }

            return $invoice;
        }, 3);

        return response()->json([
            'message' => 'Xác nhận hóa đơn thành công.',
            'data' => $invoice->load([
                'branch:id,code,name,address,phone',
                'customer:id,code,name,phone,address',
                'vehicle:id,customer_id,license_plate,brand,model',
                'creator:id,name',
                'items.product:id,sku,name,unit',
                'items.stockBatch:id,unit_cost,remaining_quantity',
                'items.allocations',
                'payments.creator:id,name',
            ]),
        ]);
    }
    public function updateDraft(Request $request, Invoice $invoice)
{
    $data = $request->validate([
        'customer_id' => [
            'nullable',
            Rule::exists('customers', 'id')->whereNull('deleted_at'),
        ],
        'vehicle_id' => [
            'nullable',
            Rule::exists('vehicles', 'id')->whereNull('deleted_at'),
        ],
        'invoice_date' => ['required', 'date'],
        'discount_amount' => ['nullable', 'numeric', 'min:0'],
        'notes' => ['nullable', 'string'],
        'items' => ['required', 'array', 'min:1'],
        'items.*.item_type' => [
            'required',
            Rule::in(['product', 'service']),
        ],
        'items.*.product_id' => ['nullable', 'integer'],
        'items.*.stock_batch_id' => ['nullable', 'integer'],
        'items.*.description' => ['required', 'string', 'max:255'],
        'items.*.warranty_months' => [
            'nullable', 'integer', 'min:0', 'max:1200',
        ],
        'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        'items.*.notes' => ['nullable', 'string', 'max:255'],
    ]);

    $data['branch_id'] = $invoice->branch_id;

    $this->validateVehicleCustomer($data);
    $this->validateProductRows($data['items']);

    $invoice = DB::transaction(function () use ($invoice, $data) {
        $invoice = Invoice::query()
            ->whereKey($invoice->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($invoice->status !== 'draft') {
            throw ValidationException::withMessages([
                'invoice' => ['Chỉ bản nháp mới được chỉnh sửa.'],
            ]);
        }

        $subtotal = 0;

        foreach ($data['items'] as $row) {
            if ($row['item_type'] === 'product') {
                $this->validateSelectedBatch(
                    $row,
                    (int) $invoice->branch_id
                );
            }

            $subtotal += round(
                (float) $row['quantity'] *
                (float) $row['unit_price'],
                2
            );
        }

        $discount = round(
            (float) ($data['discount_amount'] ?? 0),
            2
        );

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount_amount' => [
                    'Giảm giá không được vượt quá tạm tính.',
                ],
            ]);
        }

        $invoice->items()->delete();

        $invoice->update([
            'customer_id' => $data['customer_id'] ?? null,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'invoice_date' => $data['invoice_date'],
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'total_amount' => $subtotal - $discount,
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($data['items'] as $row) {
            $invoice->items()->create([
                'item_type' => $row['item_type'],
                'product_id' => $row['product_id'] ?? null,
                'stock_batch_id' => $row['stock_batch_id'] ?? null,
                'description' => $row['description'],
                'warranty_months' =>
                    $row['warranty_months'] ?? null,
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
                'subtotal' => round(
                    $row['quantity'] * $row['unit_price'],
                    2
                ),
                'total_cost' => 0,
                'notes' => $row['notes'] ?? null,
            ]);
        }

        return $invoice;
    }, 3);

    return response()->json([
        'message' => 'Cập nhật bản nháp thành công.',
        'data' => $invoice->load([
            'items.product',
            'items.stockBatch',
        ]),
    ]);
}


    public function destroyDraft(Invoice $invoice)
    {
        DB::transaction(function () use ($invoice) {
            $invoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages([
                    'invoice' => [
                        'Chỉ bản nháp mới được phép xóa.',
                    ],
                ]);
            }

            if ($invoice->payments()->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => [
                        'Không thể xóa bản nháp đã có thanh toán.',
                    ],
                ]);
            }

            $invoice->items()->delete();
            $invoice->delete();
        }, 3);

        return response()->json([
            'message' => 'Đã xóa bản nháp thành công.',
        ]);
    }
}
