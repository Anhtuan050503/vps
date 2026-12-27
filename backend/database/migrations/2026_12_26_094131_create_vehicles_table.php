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
    Schema::create('vehicles', function (Blueprint $table) {
        $table->id();

        $table->foreignId('customer_id')
            ->constrained('customers');

        $table->string('license_plate', 30)->unique();
        $table->string('brand')->nullable();
        $table->string('model')->nullable();
        $table->unsignedSmallInteger('manufacture_year')->nullable();
        $table->string('color', 50)->nullable();
        $table->string('vin', 100)->nullable()->unique();
        $table->text('notes')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->softDeletes();

        $table->index(['customer_id', 'license_plate']);
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
