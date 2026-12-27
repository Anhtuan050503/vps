<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        return Customer::query()
            ->withCount('vehicles')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhereHas('vehicles', function ($vehicleQuery) use ($search) {
                            $vehicleQuery->where(
                                'license_plate',
                                'like',
                                "%{$search}%"
                            );
                        });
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
            ->paginate(min((int) $request->input('per_page', 10), 100));
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validateData($request));

        return response()->json([
            'message' => 'Thêm khách hàng thành công.',
            'data' => $customer,
        ], 201);
    }

    public function show(Customer $customer)
    {
        return response()->json([
            'data' => $customer->load('vehicles'),
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validateData($request));

        return response()->json([
            'message' => 'Cập nhật khách hàng thành công.',
            'data' => $customer->fresh()->load('vehicles'),
        ]);
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return response()->json([
            'message' => 'Đã chuyển khách hàng vào thùng rác.',
        ]);
    }

    public function trash()
    {
        return Customer::onlyTrashed()
            ->latest('deleted_at')
            ->paginate(10);
    }

    public function restore(int $id)
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $customer->restore();

        return response()->json([
            'message' => 'Khôi phục khách hàng thành công.',
        ]);
    }

    private function validateData(Request $request): array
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
