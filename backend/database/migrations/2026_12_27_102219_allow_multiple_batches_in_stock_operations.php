<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_issue_items', function (Blueprint $table) {
            $table->index(
                'stock_issue_id',
                'stock_issue_items_issue_index'
            );
            $table->dropUnique('stock_issue_product_unique');
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->index(
                'stock_transfer_id',
                'stock_transfer_items_transfer_index'
            );
            $table->dropUnique('transfer_product_unique');
        });
    }

    public function down(): void
    {
        Schema::table('stock_issue_items', function (Blueprint $table) {
            $table->unique(
                ['stock_issue_id', 'product_id'],
                'stock_issue_product_unique'
            );

            $table->dropIndex(
                'stock_issue_items_issue_index'
            );
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->unique(
                ['stock_transfer_id', 'product_id'],
                'transfer_product_unique'
            );

            $table->dropIndex(
                'stock_transfer_items_transfer_index'
            );
        });
    }
};
