<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoicePaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => [
                'required',
                Rule::in(['cash', 'bank_transfer', 'other']),
            ],
            'notes' => ['nullable', 'string'],
        ]);

        $payment = DB::transaction(function () use (
            $invoice,
            $data,
            $request
        ) {
            $invoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->status !== 'completed') {
                throw ValidationException::withMessages([
                    'invoice' => ['Không thể thanh toán hóa đơn đã hủy.'],
                ]);
            }

            $remaining = round(
                (float) $invoice->total_amount -
                (float) $invoice->paid_amount,
                2
            );

            $amount = round((float) $data['amount'], 2);

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => [
                        'Số tiền không được vượt quá công nợ còn lại.',
                    ],
                ]);
            }

            $payment = $invoice->payments()->create([
                'created_by' => $request->user()->id,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'method' => $data['method'],
                'notes' => $data['notes'] ?? null,
            ]);

            $newPaidAmount = round(
                (float) $invoice->paid_amount + $amount,
                2
            );

            $paymentStatus = $newPaidAmount >=
                (float) $invoice->total_amount
                    ? 'paid'
                    : 'partial';

            $invoice->update([
                'paid_amount' => $newPaidAmount,
                'payment_status' => $paymentStatus,
            ]);

            return $payment;
        }, 3);

        return response()->json([
            'message' => 'Ghi nhận thanh toán thành công.',
            'data' => $payment->load('creator:id,name'),
            'invoice' => $invoice->fresh(),
        ], 201);
    }
}
