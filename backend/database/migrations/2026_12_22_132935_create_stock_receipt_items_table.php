<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
  public function up(): void
{
    Schema::create('stock_receipt_items', function (Blueprint $table) {
        $table->id();

        $table->foreignId('stock_receipt_id')
            ->constrained('stock_receipts');

        $table->foreignId('product_id')
            ->constrained('products');

        $table->decimal('quantity', 15, 3);
        $table->decimal('unit_cost', 15, 2);
        $table->decimal('subtotal', 15, 2);
        $table->timestamps();

        $table->index('stock_receipt_id');
        $table->index('product_id');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_receipt_items');
    }
};
