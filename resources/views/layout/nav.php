<?php

// Every destination, once. The desktop side menu and the phone "More" sheet are
// both drawn from this, so neither can lose a screen the other has.

$user = auth()->user();

// The admin pages have a short menu of their own.
if ($user->is_super_admin && request()->routeIs('admin.*')) {
    return ['Admin' => [
        ['admin.overview', 'admin.overview', 'fa-inbox', 'Overview'],
        ['admin.payments', 'admin.payments*', 'fa-receipt', 'Payments'],
        ['admin.users', 'admin.users*', 'fa-users', 'Users'],
    ]];
}

$groups = [
    'প্রতিদিন' => [
        ['money.dashboard', 'money.dashboard', 'fa-house', 'Home'],
        ['money.day', 'money.day', 'fa-book-open', 'Day Book'],
        ['money.transactions.index', 'money.transactions.*', 'fa-clock-rotate-left', 'Transactions'],
    ],
    'আমার টাকা' => [
        ['money.accounts.index', 'money.accounts.*', 'fa-wallet', 'Accounts'],
        ['money.people.index', 'money.people.*', 'fa-user-group', 'People'],
    ],
    'পরিকল্পনা' => [
        ['money.recurring.index', 'money.recurring.*', 'fa-repeat', 'Recurring'],
        ['money.budgets.index', 'money.budgets.*', 'fa-bullseye', 'Budgets'],
        ['money.goals.index', 'money.goals.*', 'fa-piggy-bank', 'Savings Goals'],
        ['money.reports.monthly', 'money.reports.*', 'fa-chart-column', 'Reports'],
    ],
    'পছন্দ' => array_values(array_filter([
        ['money.categories.index', 'money.categories.*', 'fa-tags', 'Categories'],
        ['money.profile.edit', 'money.profile.edit', 'fa-user', 'Profile'],
        $user->is_super_admin ? null : ['billing.index', 'billing.*', 'fa-credit-card', 'Subscription'],
        ['money.profile.backup', 'money.profile.backup', 'fa-download', 'Backup'],
    ])),
];

// First, so the badge for waiting payments is seen without scrolling.
if ($user->is_super_admin) {
    $groups = ['Admin' => [['admin.overview', 'admin.*', 'fa-user-shield', 'Admin panel']]] + $groups;
}

return $groups;
