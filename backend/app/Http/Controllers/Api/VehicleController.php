<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        return Vehicle::query()
            ->with('customer:id,code,name,phone')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('license_plate', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('vin', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search) {
                            $customerQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $request->filled('customer_id'),
                fn ($query) => $query->where(
                    'customer_id',
                    $request->customer_id
                )
            )
            ->latest()
            ->paginate(
                min(max((int) $request->input('per_page', 10), 1), 100)
            );
    }

    public function store(Request $request)
    {
        $vehicle = Vehicle::create($this->validateData($request));

        return response()->json([
            'message' => 'Thêm xe thành công.',
            'data' => $vehicle->load('customer'),
        ], 201);
    }

    public function show(Vehicle $vehicle)
    {
        return response()->json([
            'data' => $vehicle->load('customer'),
        ]);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $vehicle->update($this->validateData($request, $vehicle));

        return response()->json([
            'message' => 'Cập nhật xe thành công.',
            'data' => $vehicle->fresh()->load('customer'),
        ]);
    }

    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();

        return response()->json([
            'message' => 'Đã chuyển xe vào thùng rác.',
        ]);
    }

    public function trash()
    {
        return Vehicle::onlyTrashed()
            ->with('customer:id,code,name')
            ->latest('deleted_at')
            ->paginate(10);
    }

    public function restore(int $id)
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        $vehicle->restore();

        return response()->json([
            'message' => 'Khôi phục xe thành công.',
        ]);
    }

    private function validateData(
        Request $request,
        ?Vehicle $vehicle = null
    ): array {
        return $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->whereNull('deleted_at'),
            ],
            'license_plate' => [
                'required',
                'string',
                'max:30',
                Rule::unique('vehicles', 'license_plate')->ignore($vehicle),
            ],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacture_year' => ['nullable', 'integer', 'min:1886'],
            'color' => ['nullable', 'string', 'max:50'],
            'vin' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('vehicles', 'vin')->ignore($vehicle),
            ],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
