<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wallets money can sit in: pocket cash, a bank account, bKash, an investment,
 * or a balance parked with a family member. Everything else in the money module
 * hangs off these.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mm_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['cash', 'bank', 'mobile', 'investment', 'savings', 'other'])->default('cash');
            $table->string('account_number')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0);
            // Recomputed from opening_balance + every transaction by BalanceService,
            // never edited by hand. Stored because reading a balance is the single
            // most common query in the app.
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->string('currency', 8)->default('BDT');
            $table->string('color', 20)->nullable();
            $table->string('icon', 40)->nullable();
            // "Invest" and money parked with family are real, but not spendable
            // today, so they stay out of the dashboard's available total.
            $table->boolean('include_in_total')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('note')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mm_accounts');
    }
};
