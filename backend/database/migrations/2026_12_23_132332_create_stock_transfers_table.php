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
      Schema::create('stock_transfers', function (Blueprint $table) {
    $table->id();
    $table->string('code', 50)->unique();

    $table->foreignId('source_branch_id')
        ->constrained('branches');

    $table->foreignId('destination_branch_id')
        ->constrained('branches');

    $table->foreignId('created_by')
        ->constrained('users');

    $table->dateTime('transfer_date');
    $table->string('status', 20)->default('completed');
    $table->decimal('total_cost', 15, 2)->default(0);
    $table->text('notes')->nullable();
    $table->timestamps();

    $table->index(['source_branch_id', 'transfer_date']);
    $table->index(['destination_branch_id', 'transfer_date']);
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
