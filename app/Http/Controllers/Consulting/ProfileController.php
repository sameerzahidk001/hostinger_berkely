<?php

namespace App\Http\Controllers\Consulting;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\User;
use App\Services\ConsultingRoleService;
use App\Services\PathSectionSetupService;
use App\Services\UserAccountDetailsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct()
    {
        try {
            app(PathSectionSetupService::class)->ensureDefaults();
        } catch (\Throwable $e) {
            // CMS hub can be finished later; login session still works.
        }
        ConsultingRoleService::ensureRoles();
    }

    public function edit()
    {
        return view('consulting.portal.profile', [
            'user' => Auth::user(),
            'countries' => Country::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, UserAccountDetailsService $accounts)
    {
        $user = Auth::user();
        $hasPhoto = trim((string) ($user->image ?? '')) !== '';

        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'mobile_number' => 'required|string|max:20',
                'gender' => 'required|in:Male,Female,Other',
                'date_of_birth' => 'required|date|before_or_equal:today',
                'nationality' => 'required|string|max:255',
                'image' => ($hasPhoto ? 'nullable' : 'required') . '|file|image|mimes:jpeg,png,jpg,gif,webp|max:300',
                'address' => 'nullable|string|max:255',
                'post_code' => 'nullable|string|max:20',
                'city' => 'nullable|string|max:100',
                'country' => 'nullable|string|max:100',
            ], [
                'image.required' => 'Profile picture is required.',
                'image.max' => 'Profile picture must be less than 300 KB.',
            ]);

            $accounts->update($user, $request);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $user = Auth::user()->fresh() ?? Auth::user();
        $map = [
            'gender' => $request->input('gender'),
            'date_of_birth' => $request->input('date_of_birth'),
            'nationality' => $request->input('nationality'),
            'address' => $request->input('address'),
            'post_code' => $request->input('post_code'),
            'city' => $request->input('city'),
            'country' => $request->input('country'),
        ];
        foreach ($map as $column => $value) {
            if (Schema::hasColumn('users', $column)) {
                $user->{$column} = $value;
            }
        }
        $user->save();
        Auth::setUser($user->fresh() ?? $user);

        return back()->with('success', 'Profile updated.');
    }
}
