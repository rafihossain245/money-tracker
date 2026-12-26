<?php

// Every state an account can be in (User::scopeWithState), with the name and dot
// colour it has on each admin screen.
return [
    'subscribed' => ['Subscribed', 'bg-brand-600'],
    'trial' => ['Trial', 'bg-brand-400'],
    'ended' => ['Ended', 'bg-amber-600'],
    'off' => ['Turned off', 'bg-slate-500'],
    'admin' => ['Admin', 'bg-brand-900'],
];
