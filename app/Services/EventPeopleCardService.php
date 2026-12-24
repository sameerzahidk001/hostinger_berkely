<?php

namespace App\Services;

use App\Models\EventSpeaker;
use App\Models\User;
use Illuminate\Support\Collection;

class EventPeopleCardService
{
    public function speakerChoices(): Collection
    {
        try {
            EventSpeaker::ensureTable();

            return EventSpeaker::query()
                ->with('user')
                ->orderBy('name')
                ->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    public function memberChoices(): Collection
    {
        try {
            User::ensureEventProfileColumn();
            $speakerUserIds = EventSpeaker::query()
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            return User::query()
                ->where('approved', 1)
                ->whereHas('roles', function ($q) {
                    $q->whereIn('name', EventRoleService::names());
                })
                ->orderBy('name')
                ->get()
                ->filter(function (User $user) use ($speakerUserIds) {
                    if (in_array((int) $user->id, $speakerUserIds, true)) {
                        return false;
                    }

                    return $user->eventPublicProfileIsVisible();
                })
                ->values();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<array<string, mixed>>
     */
    public function cardsFromConfig(array $config): array
    {
        $speakerIds = $this->ids($config['speaker_ids'] ?? []);
        $memberIds = $this->ids($config['member_ids'] ?? []);
        $cards = [];

        if ($speakerIds !== []) {
            $speakers = EventSpeaker::query()
                ->with('user')
                ->whereIn('id', $speakerIds)
                ->get()
                ->keyBy('id');
            foreach ($speakerIds as $id) {
                $speaker = $speakers->get($id);
                if ($speaker) {
                    $cards[] = $this->fromSpeaker($speaker);
                }
            }
        }

        if ($memberIds !== []) {
            $members = User::query()
                ->whereIn('id', $memberIds)
                ->get()
                ->keyBy('id');
            foreach ($memberIds as $id) {
                $member = $members->get($id);
                if ($member) {
                    $cards[] = $this->fromMember($member);
                }
            }
        }

        return $cards;
    }

    /**
     * @return array<string, mixed>
     */
    public function fromSpeaker(EventSpeaker $speaker): array
    {
        $user = $speaker->user;
        $website = trim((string) ($speaker->website_url ?: ($user ? $user->eventProfile('website_url', '') : '')));
        $linkedin = trim((string) ($speaker->linkedin_url ?: ($user->linkedin ?? '')));
        $instagram = trim((string) ($speaker->instagram_url ?: ($user ? $user->eventProfile('instagram_url', '') : '')));
        if ($linkedin === '' && $this->urlLooksLike($website, 'linkedin.com')) {
            $linkedin = $website;
        }
        if ($instagram === '' && $this->urlLooksLike($website, 'instagram.com')) {
            $instagram = $website;
        }

        return [
            'name' => function_exists('display_person_name') ? display_person_name((string) $speaker->name) : (string) $speaker->name,
            'photo' => $speaker->photoUrl(),
            'role' => $speaker->featured_role ? str_replace('_', ' ', (string) $speaker->featured_role) : '',
            'job_title' => (string) ($speaker->job_title ?? ''),
            'organisation' => (string) ($speaker->organisation ?? ''),
            'credentials' => (string) ($speaker->credentials ?? ''),
            'bio' => (string) ($speaker->bio ?? ''),
            'linkedin' => $linkedin,
            'instagram' => $instagram,
            'profile_url' => $speaker->publicProfileUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fromMember(User $user): array
    {
        $profile = $user->eventProfile();
        $photo = EventSpeaker::resolvePhotoUrl($user->image);
        if (! $photo) {
            $linkedSpeaker = EventSpeaker::query()->where('user_id', $user->id)->orderByDesc('id')->first();
            $photo = $linkedSpeaker ? $linkedSpeaker->photoUrl() : null;
        }
        $profileUrl = null;
        if ((int) ($user->approved ?? 0) === 1 && $user->eventPublicProfileIsVisible()) {
            $profileUrl = route('events.speakers.show', $user->id);
        }
        $website = trim((string) ($profile['website_url'] ?? ''));
        $linkedin = trim((string) ($user->linkedin ?? ''));
        $instagram = trim((string) ($profile['instagram_url'] ?? ''));
        if ($linkedin === '' && $this->urlLooksLike($website, 'linkedin.com')) {
            $linkedin = $website;
        }
        if ($instagram === '' && $this->urlLooksLike($website, 'instagram.com')) {
            $instagram = $website;
        }

        return [
            'name' => function_exists('display_person_name') ? display_person_name((string) $user->name) : (string) $user->name,
            'photo' => $photo,
            'role' => 'Member',
            'job_title' => (string) ($profile['job_title'] ?? ''),
            'organisation' => (string) ($profile['organisation'] ?? ''),
            'credentials' => '',
            'bio' => (string) ($user->short_description ?? ''),
            'linkedin' => $linkedin,
            'instagram' => $instagram,
            'profile_url' => $profileUrl,
        ];
    }

    private function urlLooksLike(string $url, string $hostPart): bool
    {
        return $url !== '' && str_contains(strtolower($url), strtolower($hostPart));
    }

    /**
     * @param  mixed  $value
     * @return list<int>
     */
    private function ids(mixed $value): array
    {
        if (! is_array($value)) {
            $value = $value === null || $value === '' ? [] : [$value];
        }

        return array_values(array_unique(array_filter(array_map('intval', $value))));
    }
}
