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
       Schema::create('stock_transfer_allocations', function (Blueprint $table) {
    $table->id();

    $table->foreignId('stock_transfer_item_id')
        ->constrained('stock_transfer_items');

    $table->foreignId('source_stock_batch_id')
        ->constrained('stock_batches');

    $table->decimal('quantity', 15, 3);
    $table->decimal('unit_cost', 15, 2);
    $table->decimal('subtotal', 15, 2);
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_allocations');
    }
};
