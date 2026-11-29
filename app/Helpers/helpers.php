<?php

use Illuminate\Support\Facades\Redirect;

if (! function_exists('redirectToLogin')) {
    function redirectToLogin()
    {
        return Redirect::route('admin.login');
    }
}

if (! function_exists('redirectToLoginWithError')) {
    function redirectToLoginWithError($error)
    {
        return Redirect::route('admin.login')->withErrors($error);
    }
}

if (! function_exists('redirectToDashboard')) {
    function redirectToDashboard($user = null)
    {
        return $user ? Redirect::route('money.dashboard') : redirectToLogin();
    }
}
