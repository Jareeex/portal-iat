<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_rates', function (Blueprint $t) {
            $t->id();
            // null = tarif default semua karyawan; isi = tarif khusus karyawan itu
            $t->foreignId('employee_id')->nullable()->constrained('employees')->cascadeOnDelete();
            $t->decimal('meal_rate', 12, 2)->default(0);        // uang makan per hari hadir
            $t->decimal('transport_rate', 12, 2)->default(0);   // transport per hari hadir
            $t->date('effective_from');                         // berlaku mulai
            $t->string('notes', 255)->nullable();
            $t->timestamps();

            $t->index(['employee_id', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_rates');
    }
};
