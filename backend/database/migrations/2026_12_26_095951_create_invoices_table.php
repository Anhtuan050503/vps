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
    Schema::create('invoices', function (Blueprint $table) {
        $table->id();
        $table->string('code', 50)->unique();

        $table->foreignId('branch_id')->constrained('branches');

        $table->foreignId('customer_id')
            ->nullable()
            ->constrained('customers')
            ->nullOnDelete();

        $table->foreignId('vehicle_id')
            ->nullable()
            ->constrained('vehicles')
            ->nullOnDelete();

        $table->foreignId('created_by')->constrained('users');

        $table->dateTime('invoice_date');
        $table->decimal('subtotal', 15, 2)->default(0);
        $table->decimal('discount_amount', 15, 2)->default(0);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->decimal('paid_amount', 15, 2)->default(0);
        $table->decimal('total_cost', 15, 2)->default(0);

        $table->string('payment_status', 30)
            ->default('unpaid');

        $table->string('status', 20)->default('completed');
        $table->text('notes')->nullable();
        $table->timestamps();

        $table->index(['branch_id', 'invoice_date']);
        $table->index('payment_status');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
