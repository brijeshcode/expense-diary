<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Overall monthly budget in paise; null = not set. Applies to every month.
        Schema::table('users', fn (Blueprint $t) => $t->unsignedBigInteger('monthly_budget')->nullable());
        Schema::table('households', fn (Blueprint $t) => $t->unsignedBigInteger('monthly_budget')->nullable());

        Schema::create('category_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount'); // paise, > 0
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_budgets');
        Schema::table('households', fn (Blueprint $t) => $t->dropColumn('monthly_budget'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('monthly_budget'));
    }
};
