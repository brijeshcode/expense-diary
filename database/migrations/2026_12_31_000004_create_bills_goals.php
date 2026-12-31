<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Holder: exactly one of user_id (personal) / household_id (family).
        Schema::create('bills', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('household_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->unsignedBigInteger('amount'); // paise
            $t->foreignId('category_id')->constrained();
            $t->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $t->string('frequency', 12); // monthly|quarterly|yearly|once
            $t->unsignedTinyInteger('due_day');
            $t->date('start_date');
            $t->date('end_date')->nullable();
            $t->date('next_due_on');
            $t->boolean('active')->default(true);
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'active', 'next_due_on']);
            $t->index(['household_id', 'active', 'next_due_on']);
        });

        Schema::create('bill_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $t->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $t->date('due_on');
            $t->foreignId('paid_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('goals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('household_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->unsignedBigInteger('target_amount'); // paise
            $t->date('target_date')->nullable();
            $t->string('icon', 40);
            $t->string('color', 7);
            $t->boolean('archived')->default(false);
            $t->timestamps();
        });

        Schema::create('goal_contributions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $t->bigInteger('amount'); // paise, negative = withdrawal
            $t->date('date');
            $t->string('note')->nullable();
            $t->foreignId('added_by')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goal_contributions');
        Schema::dropIfExists('goals');
        Schema::dropIfExists('bill_payments');
        Schema::dropIfExists('bills');
    }
};
