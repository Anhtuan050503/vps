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
    Schema::create('invoice_item_allocations', function (Blueprint $table) {
        $table->id();

        $table->foreignId('invoice_item_id')
            ->constrained('invoice_items');

        $table->foreignId('stock_batch_id')
            ->constrained('stock_batches');

        $table->decimal('quantity', 15, 3);
        $table->decimal('unit_cost', 15, 2);
        $table->decimal('subtotal', 15, 2);
        $table->timestamps();

        $table->index('stock_batch_id');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_item_allocations');
    }
};
