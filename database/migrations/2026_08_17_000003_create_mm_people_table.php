<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * People money moves to and from outside of a category: "5K given to Arif Bhai",
 * "Abbu SB". Each one gets a running ledger of what is owed in either direction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mm_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('relation')->nullable();
            // Where the ledger started, for balances that predate the app.
            // Positive = they owed me, negative = I owed them.
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('note')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mm_people');
    }
};
