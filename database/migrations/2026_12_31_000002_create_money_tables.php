<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->enum('type', ['bank', 'cash', 'card', 'wallet']);
            $table->bigInteger('opening_balance')->default(0); // paise, may be negative (credit card)
            $table->string('icon', 40);
            $table->string('color', 7);
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });

        // Exactly one of user_id / household_id is set (enforced in Actions).
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('household_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->enum('type', ['expense', 'income']);
            $table->string('icon', 40);
            $table->string('color', 7);
            $table->boolean('is_quick')->default(true);
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['expense', 'income', 'transfer']);
            $table->enum('scope', ['personal', 'family']);
            $table->unsignedBigInteger('amount'); // paise, > 0
            $table->date('date');
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('household_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('description', 120)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['created_by', 'scope', 'date']);
            $table->index(['household_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('accounts');
    }
};
