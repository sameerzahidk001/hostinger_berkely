<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Services\UserAccountDetailsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('journal.profile', [
            'user' => Auth::user(),
        ]);
    }

    public function update(Request $request, UserAccountDetailsService $accounts)
    {
        try {
            $accounts->update(Auth::user(), $request);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Contact details updated.');
    }
}
