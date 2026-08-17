<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "3K saving" with something to save toward. Progress is read from the linked
 * account's balance when one is set, so putting money in the savings account is
 * all it takes to move the bar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mm_savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('target_amount', 15, 2);
            // Only used when no account is linked; otherwise the account balance wins.
            $table->decimal('saved_amount', 15, 2)->default(0);
            $table->date('target_date')->nullable();
            $table->foreignId('account_id')->nullable()->constrained('mm_accounts')->nullOnDelete();
            $table->enum('status', ['active', 'achieved', 'archived'])->default('active');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mm_savings_goals');
    }
};
