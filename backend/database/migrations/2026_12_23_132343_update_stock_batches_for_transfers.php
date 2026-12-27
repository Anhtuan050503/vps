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
    Schema::table('stock_batches', function (Blueprint $table) {
        $table->foreignId('stock_transfer_item_id')
            ->nullable()
            ->after('stock_receipt_item_id')
            ->constrained('stock_transfer_items')
            ->nullOnDelete();

        $table->foreignId('stock_receipt_item_id')
            ->nullable()
            ->change();
    });
}

public function down(): void
{
    Schema::table('stock_batches', function (Blueprint $table) {
        $table->dropConstrainedForeignId('stock_transfer_item_id');
    });
}

    
};
