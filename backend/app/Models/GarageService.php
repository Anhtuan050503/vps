<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('garage_services');
    }

    public function down(): void
    {
        // Không khôi phục vì dự án đã bỏ danh mục dịch vụ.
    }
};
