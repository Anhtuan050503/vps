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
       Schema::create('stock_transfer_items', function (Blueprint $table) {
    $table->id();

    $table->foreignId('stock_transfer_id')
        ->constrained('stock_transfers');

    $table->foreignId('product_id')
        ->constrained('products');

    $table->decimal('quantity', 15, 3);
    $table->decimal('total_cost', 15, 2)->default(0);
    $table->timestamps();

    $table->unique(
        ['stock_transfer_id', 'product_id'],
        'transfer_product_unique'
    );
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
    }
};
