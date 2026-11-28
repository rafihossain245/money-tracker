<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** The name, phone and address that head every printout. */
class ProfileController extends Controller
{
    public function edit()
    {
        return view('money.profile', ['title' => 'Profile', 'user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $request->user()->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('success', 'Profile saved.');
    }
}
