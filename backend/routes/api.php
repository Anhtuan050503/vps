<?php

use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\BranchStockController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StockIssueController;
use App\Http\Controllers\Api\StockReceiptController;
use App\Http\Controllers\Api\StockTransferController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoicePaymentController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post(
    'invoices/{invoice}/payments',
    [InvoicePaymentController::class, 'store']
);

    // Chi nhánh
    Route::get('branches-trash', [
        BranchController::class,
        'trash',
    ]);
    Route::get('dashboard', [
    DashboardController::class,
    'index',
]);

    Route::patch('branches/{id}/restore', [
        BranchController::class,
        'restore',
    ]);
    Route::delete('branches/{id}/force', [
        BranchController::class,
        'forceDelete',
    ]);
    
    Route::apiResource('branches', BranchController::class);

    // Danh mục sản phẩm
    Route::get('product-categories-trash', [
        ProductCategoryController::class,
        'trash',
    ]);
    Route::patch('product-categories/{id}/restore', [
        ProductCategoryController::class,
        'restore',
    ]);
    Route::delete('product-categories/{id}/force', [
        ProductCategoryController::class,
        'forceDelete',
    ]);
    Route::apiResource(
        'product-categories',
        ProductCategoryController::class
    );

    // Sản phẩm
    Route::get('products-trash', [
        ProductController::class,
        'trash',
    ]);
    Route::patch('products/{id}/restore', [
        ProductController::class,
        'restore',
    ]);
    Route::delete('products/{id}/force', [
        ProductController::class,
        'forceDelete',
    ]);
    Route::apiResource('products', ProductController::class);

    // Khách hàng
    Route::get('customers-trash', [
        CustomerController::class,
        'trash',
    ]);
    Route::patch('customers/{id}/restore', [
        CustomerController::class,
        'restore',
    ]);
    Route::apiResource('customers', CustomerController::class);

    // Xe ô tô
    Route::get('vehicles-trash', [
        VehicleController::class,
        'trash',
    ]);
    Route::patch('vehicles/{id}/restore', [
        VehicleController::class,
        'restore',
    ]);
    Route::apiResource('vehicles', VehicleController::class);

    // Kho hàng
    Route::get('branch-stocks', [
        BranchStockController::class,
        'index',
    ]);

    Route::apiResource(
        'stock-receipts',
        StockReceiptController::class
    )->only(['index', 'store', 'show']);

    Route::apiResource(
        'stock-issues',
        StockIssueController::class
    )->only(['index', 'store', 'show']);

    Route::apiResource(
        'stock-transfers',
        StockTransferController::class
    )->only(['index', 'store', 'show']);

    // Hóa đơn
    Route::post(
    'invoices/{invoice}/confirm',
    [InvoiceController::class, 'confirm']
    );
    Route::delete(
    'invoices/{invoice}/draft',
    [InvoiceController::class, 'destroyDraft']
);
    Route::post(
    'invoices/{invoice}/confirm',
    [InvoiceController::class, 'confirm']
);

Route::put(
    'invoices/{invoice}/draft',
    [InvoiceController::class, 'updateDraft']
);

Route::delete(
    'invoices/{invoice}/draft',
    [InvoiceController::class, 'destroyDraft']
);

Route::post(
    'invoices/{invoice}/payments',
    [InvoicePaymentController::class, 'store']
);

Route::apiResource('invoices', InvoiceController::class)
    ->only(['index', 'store', 'show']);

    Route::apiResource(
        'invoices',
        InvoiceController::class
    )->only(['index', 'store', 'show']);

    // Chi phí
    Route::apiResource('expenses', ExpenseController::class);
});
