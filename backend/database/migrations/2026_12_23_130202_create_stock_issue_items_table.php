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
    Schema::create('stock_issue_items', function (Blueprint $table) {
        $table->id();

        $table->foreignId('stock_issue_id')
            ->constrained('stock_issues');

        $table->foreignId('product_id')
            ->constrained('products');

        $table->decimal('quantity', 15, 3);
        $table->decimal('total_cost', 15, 2);
        $table->timestamps();

        $table->unique(
            ['stock_issue_id', 'product_id'],
            'stock_issue_product_unique'
        );
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_issue_items');
    }
};
