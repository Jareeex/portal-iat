<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('allowance_period_id')->constrained('allowance_periods')->cascadeOnDelete();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            // Snapshot: angka tidak berubah walau tarif master / absensi diubah setelah final
            $t->unsignedSmallInteger('attendance_days');
            $t->decimal('meal_rate', 12, 2);
            $t->decimal('transport_rate', 12, 2);
            $t->decimal('meal_total', 14, 2);
            $t->decimal('transport_total', 14, 2);
            $t->decimal('total', 14, 2);

            $t->timestamps();

            $t->unique(['allowance_period_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_items');
    }
};
