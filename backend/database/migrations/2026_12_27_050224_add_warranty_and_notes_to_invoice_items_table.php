<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('warranty_months')
                ->nullable()
                ->after('description');

            $table->string('notes')
                ->nullable()
                ->after('total_cost');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn([
                'warranty_months',
                'notes',
            ]);
        });
    }
};
