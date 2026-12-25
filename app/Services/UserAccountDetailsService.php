<?php

namespace App\Services;

use App\Models\EventSpeaker;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UserAccountDetailsService
{
    /**
     * @return array{name:string,email:string,mobile_number:string}
     */
    public function validate(Request $request, User $user): array
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'mobile_number' => 'required|string|max:20',
            'image' => function_exists('lms_profile_image_upload_rule') ? lms_profile_image_upload_rule() : 'nullable|file|image|max:300',
        ], [
            'image.max' => 'Profile picture must be less than ' . (function_exists('lms_profile_image_max_kb') ? lms_profile_image_max_kb() : 300) . ' KB.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    public function update(User $user, Request $request): User
    {
        $data = $this->validate($request, $user);
        $previousName = trim((string) $user->name);
        $previousImage = trim((string) $user->image);

        $user->name = function_exists('display_person_name') ? display_person_name($data['name']) : $data['name'];
        $user->email = $data['email'];
        $user->mobile_number = $data['mobile_number'];

        if (function_exists('apply_profile_image_from_request')) {
            apply_profile_image_from_request($user, $request);
        }

        $user->save();
        $user = $user->fresh() ?? $user;

        $this->syncSpeakerIdentity($user);

        if (Auth::check() && (int) Auth::id() === (int) $user->id) {
            Auth::setUser($user);
        }

        $this->lastIdentityChanged = $previousName !== trim((string) $user->name)
            || $previousImage !== trim((string) $user->image);

        return $user;
    }

    public bool $lastIdentityChanged = false;

    public function syncSpeakerIdentity(User $user): void
    {
        if (! class_exists(EventSpeaker::class)) {
            return;
        }

        try {
            EventSpeaker::ensureTable();
            EventSpeaker::query()->where('user_id', $user->id)->get()->each(function (EventSpeaker $speaker) use ($user) {
                $speaker->name = $user->name;
                if (trim((string) $user->image) !== '') {
                    $speaker->photo = $user->image;
                }
                $speaker->save();
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
