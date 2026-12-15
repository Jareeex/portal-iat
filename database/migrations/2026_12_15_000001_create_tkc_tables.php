<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('code', 4)->unique();      // 00 - 05
            $t->string('name');                   // EC 155 B1_01
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('package_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('number');
            $t->text('text');
            $t->text('option_a');
            $t->text('option_b');
            $t->text('option_c');
            $t->text('option_d');
            $t->char('correct', 1);               // a/b/c/d  (tidak pernah dikirim ke peserta)
            $t->unique(['package_id', 'number']);
        });

        Schema::create('attempts', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();
            $t->foreignId('package_id')->constrained();
            $t->string('full_name');
            $t->string('license_no');
            $t->enum('position', ['Instructor', 'Line Captain', 'First Officer (FO)']);
            $t->json('answers')->nullable();      // {"1":"d","2":"a",...}
            $t->unsignedSmallInteger('total_questions')->default(0);
            $t->unsignedSmallInteger('correct_count')->nullable();
            $t->decimal('score', 5, 2)->nullable();
            $t->enum('result', ['PASS', 'FAIL'])->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('submitted_at')->nullable()->index();
            // pengesahan instructor
            $t->string('instructor_name')->nullable();
            $t->string('instructor_loa')->nullable();
            $t->longText('instructor_signature')->nullable(); // data URL PNG
            $t->timestamp('signed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('packages');
    }
};
