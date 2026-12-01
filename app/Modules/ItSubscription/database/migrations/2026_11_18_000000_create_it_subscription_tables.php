<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->string('subscription_type', 100)->index();
            $table->string('project_name', 150);
            $table->string('vendor', 150);
            $table->date('start_date')->nullable();
            $table->date('end_date')->index();
            $table->decimal('cost', 15, 2)->nullable();
            $table->string('currency', 3)->default('IDR');
            $table->string('notes', 1000)->nullable();
            $table->boolean('reminders_enabled')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('it_subscription_renewals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained('it_subscriptions')->cascadeOnDelete();
            $table->date('previous_end_date');
            $table->date('new_end_date');
            $table->decimal('cost', 15, 2)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('it_subscription_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained('it_subscriptions')->cascadeOnDelete();
            $table->date('end_date');
            $table->string('stage', 10);
            $table->unsignedSmallInteger('recipients')->default(0);
            $table->timestamp('sent_at');
            $table->unique(['subscription_id', 'end_date', 'stage'], 'it_sub_reminder_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_subscription_reminders');
        Schema::dropIfExists('it_subscription_renewals');
        Schema::dropIfExists('it_subscriptions');
    }
};
