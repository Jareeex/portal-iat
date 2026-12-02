<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendance_work_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meters');
            $table->timestamps();
        });

        $settings = DB::table('attendance_settings')->where('id', 1)->first();
        if ($settings === null) {
            throw new RuntimeException('Default attendance settings are required to create the initial work location.');
        }

        DB::table('attendance_work_locations')->insert([
            'name' => 'Lokasi Kerja',
            'latitude' => $settings->latitude,
            'longitude' => $settings->longitude,
            'radius_meters' => $settings->radius_meters,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_work_locations');
    }
};
