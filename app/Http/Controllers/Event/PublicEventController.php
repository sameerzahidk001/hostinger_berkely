<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class PublicEventController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        remember_path_auth_prefix('events');
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'upcoming') === 'past' ? 'past' : 'upcoming';
        $now = now();

        $query = Event::query()->where('status', 'published');
        if ($tab === 'past') {
            $query->where(function ($q) use ($now) {
                $q->whereNotNull('ends_at')->where('ends_at', '<', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNull('ends_at')->whereNotNull('starts_at')->where('starts_at', '<', $now);
                    });
            })->orderByDesc('starts_at');
        } else {
            $query->where(function ($q) use ($now) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '>=', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                    });
            })->orderBy('starts_at');
        }

        $rows = $query->paginate(12)->withQueryString();

        return view('events.public.index', compact('rows', 'tab'));
    }

    public function show(string $slug)
    {
        $row = Event::query()
            ->with(['publicSpeakers', 'agendaSessions'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $agendaByDay = $row->agendaSessions->groupBy(function ($session) {
            return optional($session->day_date)->format('Y-m-d') ?: 'undated';
        });

        return view('events.public.show', compact('row', 'agendaByDay'));
    }
}
