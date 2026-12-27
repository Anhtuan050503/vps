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
    Schema::create('stock_batches', function (Blueprint $table) {
        $table->id();

        $table->foreignId('stock_receipt_item_id')
            ->constrained('stock_receipt_items');

        $table->foreignId('branch_id')
            ->constrained('branches');

        $table->foreignId('product_id')
            ->constrained('products');

        $table->decimal('initial_quantity', 15, 3);
        $table->decimal('remaining_quantity', 15, 3);
        $table->decimal('unit_cost', 15, 2);
        $table->dateTime('received_at');
        $table->timestamps();

        $table->index([
            'branch_id',
            'product_id',
            'received_at',
        ], 'stock_batches_fifo_index');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_batches');
    }
};
