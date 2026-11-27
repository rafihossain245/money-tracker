<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Money\AccountController;
use App\Http\Controllers\Money\BudgetController;
use App\Http\Controllers\Money\CategoryController;
use App\Http\Controllers\Money\DashboardController;
use App\Http\Controllers\Money\DaySheetController;
use App\Http\Controllers\Money\GoalController;
use App\Http\Controllers\Money\PersonController;
use App\Http\Controllers\Money\ReportController;
use App\Http\Controllers\Money\TransactionController;

/*
|--------------------------------------------------------------------------
| MoneyTracker
|--------------------------------------------------------------------------
| A personal হিসাব: accounts, a daily sheet, who owes whom, budgets, savings
| goals and reports. Everything behind /login is scoped to the signed-in user.
*/

Route::get('/', fn () => redirect()->route('money.dashboard'));

/*
| Sign in.
|
| Both `login` and `admin.login` point at the same screen: `login` is what
| Laravel's own redirects reach for, and `admin.login` is the name the login
| form and the guest redirect in bootstrap/app.php already use.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::get('/admin/login', [LoginController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::post('/admin/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth')->name('money.')->group(function () {
    Route::post('change-password', [LoginController::class, 'updatePassword'])->name('change.password');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // The notebook page. No date means today.
    Route::get('/day/{date?}', [DaySheetController::class, 'show'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('day');

    Route::get('transactions/print', [TransactionController::class, 'print'])->name('transactions.print');
    Route::resource('transactions', TransactionController::class)->except('show');

    // Literal segments are declared before their resource so the model
    // wildcard does not swallow them.
    Route::get('accounts/{account}/ledger', [AccountController::class, 'ledger'])->name('accounts.ledger');
    Route::post('accounts/recalculate', [AccountController::class, 'recalculate'])->name('accounts.recalculate');
    Route::resource('accounts', AccountController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('people/{person}/ledger', [PersonController::class, 'ledger'])->name('people.ledger');
    Route::resource('people', PersonController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::post('budgets/copy-previous', [BudgetController::class, 'copyPrevious'])->name('budgets.copy-previous');
    Route::resource('budgets', BudgetController::class)->only(['index', 'store', 'destroy']);

    Route::resource('goals', GoalController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
});
