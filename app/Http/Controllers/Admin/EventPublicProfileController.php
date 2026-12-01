<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventSpeaker;
use App\Models\User;
use App\Services\EventRoleService;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventPublicProfileController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventRoleService::ensureRoles();
        User::ensureEventProfileColumn();
    }

    public function index(Request $request)
    {
        $filter = strtolower((string) $request->query('status', 'pending'));
        if (! in_array($filter, ['pending', 'approved', 'hidden', 'all'], true)) {
            $filter = 'pending';
        }

        $users = User::query()
            ->with('roles')
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', EventRoleService::names());
            })
            ->orderByDesc('updated_at')
            ->limit(500)
            ->get()
            ->map(function (User $user) {
                $user->setAttribute('public_profile_status', $user->eventPublicProfileStatus());

                return $user;
            })
            ->when($filter !== 'all', fn ($c) => $c->where('public_profile_status', $filter))
            ->values();

        $counts = [
            'pending' => 0,
            'approved' => 0,
            'hidden' => 0,
        ];
        User::query()
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', EventRoleService::names());
            })
            ->limit(500)
            ->get()
            ->each(function (User $user) use (&$counts) {
                $status = $user->eventPublicProfileStatus();
                if (isset($counts[$status])) {
                    $counts[$status]++;
                }
            });

        return view('admin.events.public-profiles', [
            'users' => $users,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function update(Request $request, int $userId)
    {
        $data = $request->validate([
            'public_status' => 'required|in:pending,approved,hidden',
        ]);

        $user = User::query()
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', EventRoleService::names());
            })
            ->findOrFail($userId);

        $user->setEventPublicProfileStatus($data['public_status'], audit_user_id());
        $user->save();

        if ($data['public_status'] === 'approved') {
            $this->syncLinkedSpeakers($user);
        }

        return back()->with('success', $user->name . ' public profile set to ' . $data['public_status'] . '.');
    }

    private function syncLinkedSpeakers(User $user): void
    {
        EventSpeaker::ensureTable();
        EventSpeaker::query()->where('user_id', $user->id)->get()->each(function (EventSpeaker $speaker) use ($user) {
            $speaker->name = $user->name;
            $speaker->job_title = (string) $user->eventProfile('job_title', $speaker->job_title);
            $speaker->organisation = (string) $user->eventProfile('organisation', $speaker->organisation);
            $speaker->bio = Str::limit(trim(strip_tags((string) ($user->short_description ?? ''))), 500, '') ?: $speaker->bio;
            $speaker->linkedin_url = $user->linkedin ?: $speaker->linkedin_url;
            $speaker->instagram_url = (string) $user->eventProfile('instagram_url', $speaker->instagram_url);
            $speaker->website_url = (string) $user->eventProfile('website_url', $speaker->website_url);
            if (filled($user->image)) {
                $speaker->photo = $user->image;
            }
            $speaker->save();
        });
    }
}
