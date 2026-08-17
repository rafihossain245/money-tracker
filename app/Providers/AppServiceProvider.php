<?php

namespace App\Providers;

use App\Models\Money\Transaction;
use App\Observers\Money\TransactionObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Keeps mm_accounts.current_balance in step with every ledger write.
        Transaction::observe(TransactionObserver::class);
    }
}
