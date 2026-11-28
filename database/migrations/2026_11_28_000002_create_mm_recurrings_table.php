<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Entries that come round again: rent, bills, salary. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mm_recurrings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 15, 2);
            $table->decimal('fee', 15, 2)->default(0);
            $table->decimal('vat', 15, 2)->default(0);
            $table->foreignId('account_id')->nullable()->constrained('mm_accounts')->nullOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('mm_accounts')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('mm_categories')->nullOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('mm_people')->nullOnDelete();
            $table->string('title');
            $table->text('note')->nullable();
            $table->string('frequency', 10);
            // Each due date is counted from the start, so the 31st stays the
            // 31st after a short February.
            $table->date('start_date');
            $table->unsignedInteger('runs')->default(0);
            $table->date('next_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'next_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mm_recurrings');
    }
};
