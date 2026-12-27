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
    Schema::create('products', function (Blueprint $table) {
        $table->id();

        $table->string('sku', 50)->unique();
        $table->string('name');

        $table->foreignId('product_category_id')
            ->nullable()
            ->constrained('product_categories')
            ->nullOnDelete();

        $table->foreignId('supplier_id')
            ->nullable()
            ->constrained('suppliers')
            ->nullOnDelete();

        $table->string('unit', 50);
        $table->string('image')->nullable();

        $table->decimal('base_price', 15, 2)->default(0);
        $table->decimal('list_price', 15, 2)->default(0);
        $table->decimal('minimum_stock', 15, 2)->default(0);

        $table->text('description')->nullable();
        $table->boolean('is_active')->default(true);

        $table->timestamps();
        $table->softDeletes();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
