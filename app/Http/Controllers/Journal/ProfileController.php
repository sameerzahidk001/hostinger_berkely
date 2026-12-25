<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\User;
use App\Services\UserAccountDetailsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit()
    {
        User::ensureInstructorExtraColumns();
        User::ensureLatLngColumns();

        return view('journal.profile', [
            'user' => Auth::user(),
            'countries' => Country::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, UserAccountDetailsService $accounts)
    {
        User::ensureInstructorExtraColumns();
        User::ensureLatLngColumns();

        try {
            $this->validateProfile($request);
            $accounts->update(Auth::user(), $request);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $user = Auth::user()->fresh() ?? Auth::user();
        $this->saveProfileFields($user, $request);
        Auth::setUser($user->fresh() ?? $user);

        return back()->with('success', 'Profile updated.');
    }

    private function validateProfile(Request $request): void
    {
        $plainMax = function (string $label, int $max) {
            return function (string $attribute, $value, $fail) use ($label, $max) {
                if ($this->plainLength($value) > $max) {
                    $fail($label . ' must be ' . $max . ' characters or fewer.');
                }
            };
        };

        $validator = validator($request->all(), [
            'gender' => 'nullable|in:Male,Female,Other',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
            'address' => 'nullable|string|max:255',
            'post_code' => 'nullable|string|max:20',
            'nationality' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'linkedin' => 'nullable|url|string|max:255',
            'short_description' => ['nullable', 'string', $plainMax('Professional Profile', 500)],
            'experience' => ['nullable', 'string', $plainMax('Teaching & Academic Experience', 5000)],
            'executive_experience' => ['nullable', 'string', $plainMax('Executive & Industry Experience', 2000)],
            'training_expertise' => ['nullable', 'string', $plainMax('Professional Training Expertise', 2000)],
            'corporate_training' => ['nullable', 'string', $plainMax('Corporate & Executive Training Experience', 2000)],
            'institutions' => ['nullable', 'string', $plainMax('Institutions & Organisations', 2000)],
            'education' => 'nullable|array',
            'education.*' => 'nullable|string|max:255',
            'professional_qualifications' => 'nullable|array',
            'professional_qualifications.*' => 'nullable|string|max:255',
            'expertise' => 'nullable|array',
            'expertise.*' => 'nullable|string|max:255',
            'teaching_methodology' => 'nullable|array',
            'teaching_methodology.*' => 'nullable|string|max:100',
            'teaching_recognition' => 'nullable|array',
            'teaching_recognition.*' => 'nullable|string|max:100',
            'availability' => 'nullable|array',
            'dbs' => 'nullable|array',
            'dbs.certificate_number' => 'nullable|string|max:100',
            'dbs.name_on_certificate' => 'nullable|string|max:255',
            'dbs_certificate_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'conference.items.*.name' => 'nullable|string|max:255',
            'conference.items.*.venue' => 'nullable|string|max:255',
            'conference.items.*.link' => 'nullable|url|max:500',
            'conference_image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
            'awards.*.name' => 'nullable|string|max:255',
            'awards.*.venue' => 'nullable|string|max:255',
            'awards.*.link' => 'nullable|url|max:500',
            'awards.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
            'books.*.name' => 'nullable|string|max:255',
            'books.*.description' => 'nullable|string|max:500',
            'books.*.link' => 'nullable|url|max:500',
            'books.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
            'articles.description' => 'nullable|string|max:5000',
            'articles.topics.*.title' => 'nullable|string|max:255',
            'articles.topics.*.link' => 'nullable|url|max:500',
            'podcasts.*.name' => 'nullable|string|max:255',
            'podcasts.*.link' => 'nullable|url|max:500',
            'podcasts.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    private function saveProfileFields(User $user, Request $request): void
    {
        $map = [
            'gender' => $request->input('gender'),
            'date_of_birth' => $request->input('date_of_birth'),
            'address' => $request->input('address'),
            'post_code' => $request->input('post_code'),
            'nationality' => $request->input('nationality'),
            'city' => $request->input('city'),
            'country' => $request->input('country'),
            'linkedin' => $request->input('linkedin'),
            'short_description' => $request->input('short_description'),
            'experience' => $request->input('experience'),
        ];

        foreach ($map as $column => $value) {
            if (Schema::hasColumn('users', $column)) {
                $user->{$column} = $value;
            }
        }

        if (Schema::hasColumn('users', 'latitude')) {
            $lat = $request->input('latitude');
            $user->latitude = $lat !== null && $lat !== '' ? (float) $lat : null;
        }
        if (Schema::hasColumn('users', 'longitude')) {
            $lng = $request->input('longitude');
            $user->longitude = $lng !== null && $lng !== '' ? (float) $lng : null;
        }

        $keepAvailability = $user->availability;
        $keepMethodology = $user->teaching_methodology;
        $user->applyInstructorExtraFields($request);
        if (! $request->exists('availability') && Schema::hasColumn('users', 'availability')) {
            $user->availability = $keepAvailability;
        }
        if (! $request->exists('teaching_methodology') && Schema::hasColumn('users', 'teaching_methodology')) {
            $user->teaching_methodology = $keepMethodology;
        }
        $user->save();
    }

    private function plainLength($value): int
    {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        return mb_strlen($text);
    }
}
