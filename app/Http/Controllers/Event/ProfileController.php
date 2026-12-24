<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\EventSpeaker;
use App\Models\User;
use App\Services\EventRoleService;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventRoleService::ensureRoles();
        User::ensureEventProfileColumn();
        User::ensureInstructorExtraColumns(); // education / expertise columns reused (non-teaching)
    }

    public function edit()
    {
        $user = Auth::user();
        $countries = Country::query()->orderBy('name')->get();
        $roleNames = $user->roles()->pluck('name')->map(fn ($n) => normalize_role_key($n))->filter(fn ($n) => is_event_role_name($n))->values()->all();

        return view('events.portal.profile', [
            'user' => $user,
            'countries' => $countries,
            'roleNames' => $roleNames,
            'eventProfile' => $user->eventProfile(),
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'mobile_number' => 'required|string|max:20',
            'gender' => 'nullable|in:Male,Female,Other',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'nationality' => 'nullable|string|max:255',
            'post_code' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'image' => lms_profile_image_upload_rule(trim((string) $user->image) === '' ? 'required' : 'nullable'),
            'short_description' => 'required|string|max:20000',
            'long_description' => 'required|string|max:50000',
            'linkedin' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'executive_experience' => 'required|string|max:50000',
            'professional_qualifications' => 'required|array',
            'professional_qualifications.*' => 'nullable|string|max:255',
            'expertise' => 'required|array',
            'expertise.*' => 'nullable|string|max:255',
            'job_title' => 'required|string|max:180',
            'organisation' => 'required|string|max:180',
            'website_url' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:4|confirmed',
        ]);

        $validator->after(function ($validator) use ($request) {
            $plain = static function (?string $html): int {
                return mb_strlen(trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            };
            if ($plain($request->input('short_description')) < 1) {
                $validator->errors()->add('short_description', 'Short bio is required.');
            } elseif ($plain($request->input('short_description')) > 2000) {
                $validator->errors()->add('short_description', 'Short bio must be 2000 characters or fewer.');
            }
            if ($plain($request->input('long_description')) < 1) {
                $validator->errors()->add('long_description', 'Full profile is required.');
            } elseif ($plain($request->input('long_description')) > 5000) {
                $validator->errors()->add('long_description', 'Full profile must be 5000 characters or fewer.');
            }
            if ($plain($request->input('executive_experience')) < 1) {
                $validator->errors()->add('executive_experience', 'Industry highlights are required.');
            } elseif ($plain($request->input('executive_experience')) > 5000) {
                $validator->errors()->add('executive_experience', 'Industry highlights must be 5000 characters or fewer.');
            }
            $filled = static function ($values): bool {
                foreach ((array) $values as $value) {
                    if (trim((string) $value) !== '') {
                        return true;
                    }
                }

                return false;
            };
            if (! $filled($request->input('professional_qualifications', []))) {
                $validator->errors()->add('professional_qualifications', 'Credentials and certifications are required.');
            }
            if (! $filled($request->input('expertise', []))) {
                $validator->errors()->add('expertise', 'Topics and focus areas are required.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        $user->name = function_exists('display_person_name') ? display_person_name($data['name']) : $data['name'];
        $user->email = $data['email'];
        $user->mobile_number = $data['mobile_number'];
        $user->gender = $data['gender'] ?? $user->gender;
        $user->date_of_birth = $data['date_of_birth'] ?? $user->date_of_birth;
        $user->city = $data['city'] ?? $user->city;
        $user->country = $data['country'] ?? $user->country;
        $user->nationality = $data['nationality'] ?? $user->nationality;
        $user->post_code = $data['post_code'] ?? $user->post_code;
        $user->address = $data['address'] ?? $user->address;
        $user->short_description = $data['short_description'] ?? null;
        $user->long_description = $data['long_description'] ?? null;
        $user->linkedin = $data['linkedin'] ?? null;
        $user->executive_experience = $data['executive_experience'] ?? null;

        if (array_key_exists('professional_qualifications', $data)) {
            $user->professional_qualifications = array_values(array_filter(array_map('strval', $data['professional_qualifications'] ?? [])));
        }
        if (array_key_exists('expertise', $data)) {
            $user->expertise = array_values(array_filter(array_map('strval', $data['expertise'] ?? [])));
        }

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if (! $file || ! $file->isValid()) {
                return back()->withErrors(['image' => 'The profile photo could not be uploaded. Please choose the file again.'])->withInput();
            }
            $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg'));
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $ext = 'jpg';
            }
            $name = 'event-profile-' . $user->id . '-' . time() . '.' . $ext;
            $dir = public_path('images/profiles');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $previousImage = trim((string) $user->image);
            try {
                public_upload_move($file, $dir, $name, lms_profile_image_max_kb());
            } catch (\Throwable $e) {
                return back()->withErrors(['image' => $e->getMessage() ?: 'The profile photo could not be uploaded. Please choose the file again.'])->withInput();
            }
            $saved = $dir . DIRECTORY_SEPARATOR . $name;
            if (! is_file($saved)) {
                if ($previousImage !== '') {
                    $user->image = $previousImage;
                }

                return back()->withErrors(['image' => 'The profile photo was not saved. Please upload it again.'])->withInput();
            }
            $user->image = 'images/profiles/' . $name;
        } else {
            $currentImage = trim((string) $user->image);
            if ($currentImage !== '' && function_exists('restore_public_upload_if_missing')) {
                restore_public_upload_if_missing($currentImage);
            }
            if ($currentImage !== '' && str_starts_with(str_replace('\\', '/', $currentImage), 'uploads/profiles/') && function_exists('local_media_exists') && ! local_media_exists($currentImage)) {
                $moved = 'images/profiles/' . basename($currentImage);
                if (function_exists('restore_public_upload_if_missing')) {
                    restore_public_upload_if_missing($moved);
                }
                if (local_media_exists($moved)) {
                    $user->image = $moved;
                    $currentImage = $moved;
                }
            }
            if ($currentImage === '' || (function_exists('local_media_exists') && ! local_media_exists($currentImage))) {
                EventSpeaker::ensureTable();
                $linkedSpeaker = EventSpeaker::query()->where('user_id', $user->id)->orderByDesc('id')->first();
                $speakerPhoto = trim((string) ($linkedSpeaker->photo ?? ''));
                if ($speakerPhoto !== '') {
                    if (function_exists('restore_public_upload_if_missing')) {
                        restore_public_upload_if_missing($speakerPhoto);
                    }
                    if (! function_exists('local_media_exists') || local_media_exists($speakerPhoto)) {
                        $user->image = $speakerPhoto;
                        $currentImage = $speakerPhoto;
                    }
                }
            }
            if ($currentImage === '') {
                return back()->withErrors(['image' => 'Profile photo is required.'])->withInput();
            }
        }

        User::ensureEventProfileColumn();
        $wasApproved = $user->eventPublicProfileIsVisible();
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'event_profile')) {
            $user->event_profile = array_merge(is_array($user->event_profile) ? $user->event_profile : [], [
                'job_title' => (string) ($data['job_title'] ?? ''),
                'organisation' => (string) ($data['organisation'] ?? ''),
                'website_url' => (string) ($data['website_url'] ?? ''),
                'instagram_url' => (string) ($data['instagram_url'] ?? ''),
            ]);
            // Edits need re-approval before the public profile is visible again.
            $user->setEventPublicProfileStatus('pending');
        }

        $user->save();

        // Keep linked speaker identity in sync; rich bio/photo wait until approval.
        EventSpeaker::ensureTable();
        EventSpeaker::query()->where('user_id', $user->id)->get()->each(function (EventSpeaker $speaker) use ($user) {
            $speaker->name = $user->name;
            $speaker->job_title = (string) $user->eventProfile('job_title', $speaker->job_title);
            $speaker->organisation = (string) $user->eventProfile('organisation', $speaker->organisation);
            $speaker->linkedin_url = $user->linkedin ?: $speaker->linkedin_url;
            $speaker->instagram_url = (string) $user->eventProfile('instagram_url', $speaker->instagram_url);
            $speaker->website_url = (string) $user->eventProfile('website_url', $speaker->website_url);
            if (trim((string) $user->image) !== '') {
                $speaker->photo = $user->image;
            }
            $speaker->save();
        });

        $msg = 'Profile updated.';
        if ($wasApproved) {
            $msg .= ' It is hidden from the public site until an admin or content writer re-approves it.';
        } else {
            $msg .= ' It will appear publicly after admin / content writer approval.';
        }

        return back()->with('success', $msg);
    }
}
