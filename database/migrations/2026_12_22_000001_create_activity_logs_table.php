<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name');
            $table->enum('actor_type', ['user', 'public']);
            $table->string('action', 255);
            $table->string('description', 255);
            $table->string('method', 10);
            $table->string('path', 255);
            $table->string('ip_address', 45)->nullable();
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'id']);
        });

        DB::table('pages')->where('key', 'reports')->update([
            'name' => 'Log Reports',
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('key', 'reports')->update([
            'name' => 'Reports',
        ]);

        Schema::dropIfExists('activity_logs');
    }
};
