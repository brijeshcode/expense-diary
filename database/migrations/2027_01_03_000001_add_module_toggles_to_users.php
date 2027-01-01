<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('income_enabled')->default(true);
            $table->boolean('bills_enabled')->default(true);
            $table->boolean('goals_enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['income_enabled', 'bills_enabled', 'goals_enabled']);
        });
    }
};
