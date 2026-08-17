<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every line of the notebook lands here. `type` decides which of the nullable
 * foreign keys are meaningful and which direction the money runs — see
 * App\Services\Money\BalanceService for the one table that defines that.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mm_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // income   money in, from a category      lend    money out, to a person
            // expense  money out, to a category       borrow  money in, from a person
            // transfer account to account             collect a loan coming back in
            //                                         repay   a debt going back out
            $table->enum('type', ['income', 'expense', 'transfer', 'lend', 'borrow', 'collect', 'repay']);
            $table->decimal('amount', 15, 2);
            // Cash-out / send-money charge. Always leaves the source account on
            // top of `amount`, and is never part of what the other side received.
            $table->decimal('fee', 15, 2)->default(0);
            // The account the money left from, or landed in, depending on type.
            $table->foreignId('account_id')->nullable()->constrained('mm_accounts')->nullOnDelete();
            // Destination, transfers only.
            $table->foreignId('to_account_id')->nullable()->constrained('mm_accounts')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('mm_categories')->nullOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('mm_people')->nullOnDelete();
            $table->date('txn_date');
            $table->string('title');
            $table->text('note')->nullable();
            $table->string('reference')->nullable();
            $table->string('attachment')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'txn_date']);
            $table->index(['user_id', 'type']);
            $table->index('person_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mm_transactions');
    }
};
