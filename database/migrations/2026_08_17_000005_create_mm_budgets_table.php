<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A spending ceiling for one category in one month. Per-month rather than a
 * single column on the category so raising the food budget for Eid does not
 * rewrite history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mm_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('mm_categories')->cascadeOnDelete();
            // Always stored as the 1st of the month it applies to.
            $table->date('month');
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            $table->unique(['user_id', 'category_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mm_budgets');
    }
};
