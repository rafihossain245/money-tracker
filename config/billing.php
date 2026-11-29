<?php

return [
    // Public sign-up stays closed until it is switched on deliberately.
    'registration_open' => (bool) env('BILLING_REGISTRATION', false),

    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 14),

    // A plan is offered only once it has a price.
    'plans' => [
        'monthly' => ['label' => 'Monthly', 'months' => 1, 'price' => env('BILLING_PRICE_MONTHLY')],
        'yearly' => ['label' => 'Yearly', 'months' => 12, 'price' => env('BILLING_PRICE_YEARLY')],
    ],

    // Where customers send money. A method is offered only once it has a number.
    'methods' => [
        'bkash' => ['label' => 'bKash', 'account' => env('BILLING_BKASH')],
        'nagad' => ['label' => 'Nagad', 'account' => env('BILLING_NAGAD')],
        'bank' => ['label' => 'Bank', 'account' => env('BILLING_BANK')],
    ],
];
