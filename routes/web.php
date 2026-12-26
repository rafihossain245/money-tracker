<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Money\AccountController;
use App\Http\Controllers\Money\BudgetController;
use App\Http\Controllers\Money\CategoryController;
use App\Http\Controllers\Money\DashboardController;
use App\Http\Controllers\Money\DaySheetController;
use App\Http\Controllers\Money\GoalController;
use App\Http\Controllers\Money\PersonController;
use App\Http\Controllers\Money\ProfileController;
use App\Http\Controllers\Money\RecurringController;
use App\Http\Controllers\Money\ReportController;
use App\Http\Controllers\Money\StatementController;
use App\Http\Controllers\Money\TransactionController;
use App\Http\Controllers\PwaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MoneyTracker
|--------------------------------------------------------------------------
| A personal হিসাব: accounts, a daily sheet, who owes whom, budgets, savings
| goals and reports. Everything behind /login is scoped to the signed-in user.
*/

Route::get('/', HomeController::class)->name('home');

/*
| Sign in.
|
| Customers use /login, the people who run the site use /admin/login. A guest
| who opens any other page is sent to the one that fits (bootstrap/app.php).
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::get('/admin/login', [LoginController::class, 'showLoginForm'])->name('admin.login');
    // The controller limits by email; this limits one address trying many emails.
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1,login')->name('login.attempt');
    Route::post('/admin/login', [LoginController::class, 'login'])->middleware('throttle:20,1,login')->name('admin.login.attempt');

    // Google sends people back to the second one after they pick an account.
    Route::get('auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:20,1,google')->name('google.redirect');
    Route::get('auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1,google')->name('google.callback');

    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

// Public: a phone reads these before anyone has signed in. They stay out of the
// session: a browser fetches sw.js between a form post and the next page, and
// with a session that request would use up the error message meant for the page.
Route::withoutMiddleware('web')->group(function () {
    Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
    Route::get('sw.js', [PwaController::class, 'worker'])->name('pwa.worker');
    Route::get('offline', [PwaController::class, 'offline'])->name('pwa.offline');
    Route::get('logo.svg', [PwaController::class, 'logo'])->name('pwa.logo');
    Route::get('app-icon/{size}', [PwaController::class, 'icon'])->whereIn('size', ['180', '192', '512'])->name('pwa.icon');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'account'])->name('money.')->group(function () {
    Route::post('change-password', [LoginController::class, 'updatePassword'])->name('change.password')->withoutMiddleware('account')->middleware(['account:read', 'throttle:6,1,password']);

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // The notebook page. No date means today.
    Route::get('/day/{date?}', [DaySheetController::class, 'show'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('day');

    Route::post('accounts/{account}/reconcile', [AccountController::class, 'reconcile'])->name('accounts.reconcile');
    Route::post('recurring/{recurring}/post', [RecurringController::class, 'post'])->name('recurring.post');
    Route::post('recurring/{recurring}/skip', [RecurringController::class, 'skip'])->name('recurring.skip');
    Route::resource('recurring', RecurringController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('profile/backup', [ProfileController::class, 'backup'])->name('profile.backup');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update')->withoutMiddleware('account')->middleware('account:read');
    Route::get('transactions/{transaction}/attachment', [TransactionController::class, 'attachment'])->name('transactions.attachment');

    // Printable papers.
    Route::get('day/{date}/print', [StatementController::class, 'day'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('day.print');
    Route::get('transactions/{transaction}/receipt', [StatementController::class, 'receipt'])->name('transactions.receipt');
    Route::get('accounts/{account}/statement', [StatementController::class, 'account'])->name('accounts.statement');
    Route::get('people/{person}/statement', [StatementController::class, 'person'])->name('people.statement');
    Route::get('reports/monthly/print', [ReportController::class, 'printMonthly'])->name('reports.monthly.print');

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
    Route::get('reports/yearly', [ReportController::class, 'yearly'])->name('reports.yearly');
    Route::get('reports/yearly/print', [ReportController::class, 'printYearly'])->name('reports.yearly.print');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
});

// Paying must work after access has ended, so this sits outside the write gate.
Route::middleware(['auth', 'account:read'])->group(function () {
    Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('billing', [BillingController::class, 'store'])->middleware('throttle:10,1')->name('billing.store');
    Route::get('billing/payments/{payment}/screenshot', [BillingController::class, 'screenshot'])->name('billing.screenshot');
});

Route::middleware(['auth', 'account:read', 'super-admin'])->prefix('manage')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'overview'])->name('overview');
    Route::get('payments', [AdminController::class, 'payments'])->name('payments');
    Route::post('payments/{payment}/approve', [AdminController::class, 'approve'])->name('payments.approve');
    Route::post('payments/{payment}/reject', [AdminController::class, 'reject'])->name('payments.reject');
    Route::get('users', [AdminController::class, 'users'])->name('users');
    Route::post('users/{user}/extend', [AdminController::class, 'extend'])->name('users.extend');
    Route::post('users/{user}/toggle', [AdminController::class, 'toggle'])->name('users.toggle');
});
