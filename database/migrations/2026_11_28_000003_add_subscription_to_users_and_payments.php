<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Free trial and manually verified subscription payments. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('trial_ends_at')->nullable()->after('status');
            $table->dateTime('subscription_ends_at')->nullable()->after('trial_ends_at');
        });

        // People who were here before get the same trial, counted from today.
        DB::table('users')->where('is_super_admin', false)->update([
            'trial_ends_at' => now()->addDays((int) config('billing.trial_days', 14))->endOfDay(),
        ]);

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 20);
            $table->unsignedSmallInteger('months');
            $table->decimal('amount', 10, 2);
            $table->string('method', 20);
            $table->string('sender', 60);
            $table->string('trx_id', 60);
            $table->string('screenshot')->nullable();
            $table->string('status', 10)->default('pending');
            $table->string('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            // One transaction id pays for one thing.
            $table->unique(['method', 'trx_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['trial_ends_at', 'subscription_ends_at']);
        });
    }
};
