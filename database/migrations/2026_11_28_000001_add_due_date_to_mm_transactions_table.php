<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When a loan given or taken is expected back. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mm_transactions', function (Blueprint $table) {
            $table->date('due_date')->nullable()->after('txn_date');
        });
    }

    public function down(): void
    {
        Schema::table('mm_transactions', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });
    }
};
