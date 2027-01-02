<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Event;
use App\Models\EventAgendaSession;
use App\Models\EventCompany;
use App\Models\EventPartner;
use App\Models\EventSpeaker;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class EventDirectoryCardService
{
    /** @var array<string, string>|null */
    private ?array $countryIsoMap = null;

    /**
     * @return array{cards: list<array<string, mixed>>, countries: list<string>, events: list<array{id:int,title:string}>}
     */
    public function speakers(): array
    {
        try {
            EventSpeaker::ensureTable();
            EventSpeaker::ensureExtraColumns();
            $rows = EventSpeaker::query()
                ->with('user')
                ->where('is_public', true)
                ->orderBy('name')
                ->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            return ['cards' => [], 'countries' => [], 'events' => []];
        }

        $library = $rows->filter(fn (EventSpeaker $speaker) => $speaker->event_id === null)->values();
        $ordered = $library->concat($rows->filter(fn (EventSpeaker $speaker) => $speaker->event_id !== null))->values();
        $seen = [];
        $unique = collect();
        foreach ($ordered as $speaker) {
            $key = mb_strtolower(trim((string) $speaker->name));
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique->push($speaker);
        }

        $assigned = $this->assignedEventsBySpeaker($unique->pluck('id')->all());
        $people = app(EventPeopleCardService::class);
        $cards = [];
        $countries = [];
        $events = [];

        foreach ($unique as $speaker) {
            $card = $people->fromSpeaker($speaker);
            $speakerEvents = $assigned[(int) $speaker->id] ?? collect();
            $speakerCountries = $this->speakerCountries($speaker, $speakerEvents);
            $card['countries'] = $speakerCountries;
            $card['country_label'] = implode(', ', $speakerCountries);
            $card['country_flags'] = $this->countryFlags($speakerCountries);
            $card['event_ids'] = $speakerEvents->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            $card['event_titles'] = $speakerEvents->pluck('title')->filter()->values()->all();
            $cards[] = $card;
            foreach ($speakerCountries as $country) {
                $countries[$country] = $country;
            }
            foreach ($speakerEvents as $event) {
                $events[(int) $event->id] = [
                    'id' => (int) $event->id,
                    'title' => (string) $event->title,
                    'starts_at' => (string) ($event->starts_at ?? ''),
                ];
            }
        }

        natcasesort($countries);
        $events = $this->latestEventsFirst($events);

        return [
            'cards' => $cards,
            'countries' => array_values($countries),
            'events' => array_values($events),
        ];
    }

    /**
     * @return array{cards: list<array<string, mixed>>, countries: list<string>, events: list<array{id:int,title:string}>}
     */
    public function companies(): array
    {
        try {
            EventCompany::ensureTable();
            EventCompany::ensureExtraColumns();
            $companies = EventCompany::query()->orderBy('company_name')->orderBy('id')->get();
        } catch (\Throwable $e) {
            return ['cards' => [], 'countries' => [], 'events' => []];
        }

        $assigned = $this->assignedEventsByCompany($companies->pluck('id')->all());
        $cards = [];
        $countries = [];
        $events = [];

        foreach ($companies as $company) {
            $companyEvents = $assigned[(int) $company->id] ?? collect();
            $companyCountries = $this->companyCountries($company, $companyEvents);
            $cards[] = [
                'name' => (string) $company->company_name,
                'logo' => $company->logoUrl(),
                'bio' => $company->bioText(),
                'website' => $company->websiteHref(),
                'countries' => $companyCountries,
                'country_label' => implode(', ', $companyCountries),
                'event_ids' => $companyEvents->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'event_titles' => $companyEvents->pluck('title')->filter()->values()->all(),
            ];
            foreach ($companyCountries as $country) {
                $countries[$country] = $country;
            }
            foreach ($companyEvents as $event) {
                $events[(int) $event->id] = [
                    'id' => (int) $event->id,
                    'title' => (string) $event->title,
                    'starts_at' => (string) ($event->starts_at ?? ''),
                ];
            }
        }

        natcasesort($countries);
        $events = $this->latestEventsFirst($events);

        return [
            'cards' => $cards,
            'countries' => array_values($countries),
            'events' => array_values($events),
        ];
    }

    /**
     * @param  list<int>  $speakerIds
     * @return array<int, Collection<int, Event>>
     */
    private function assignedEventsBySpeaker(array $speakerIds): array
    {
        $speakerIds = array_values(array_unique(array_map('intval', $speakerIds)));
        $map = [];
        foreach ($speakerIds as $speakerId) {
            $map[$speakerId] = [];
        }
        if ($speakerIds === []) {
            return [];
        }

        try {
            EventAgendaSession::ensureTable();
            foreach (EventAgendaSession::query()->get(['event_id', 'speaker_ids']) as $session) {
                foreach ($session->speakerIdList() as $speakerId) {
                    if (isset($map[$speakerId])) {
                        $map[$speakerId][] = (int) $session->event_id;
                    }
                }
            }
            foreach (EventSpeaker::query()->whereIn('id', $speakerIds)->whereNotNull('event_id')->get(['id', 'event_id']) as $speaker) {
                $map[(int) $speaker->id][] = (int) $speaker->event_id;
            }
        } catch (\Throwable $e) {
            // Directory still lists speakers when assignment tables are unavailable.
        }

        return $this->eventsForMap($map);
    }

    /**
     * @param  list<int>  $companyIds
     * @return array<int, Collection<int, Event>>
     */
    private function assignedEventsByCompany(array $companyIds): array
    {
        $companyIds = array_values(array_unique(array_map('intval', $companyIds)));
        $map = [];
        foreach ($companyIds as $companyId) {
            $map[$companyId] = [];
        }
        if ($companyIds === [] || ! EventPartner::ensureTable() || ! Schema::hasColumn('event_partners', 'company_id')) {
            return $this->eventsForMap($map);
        }

        try {
            foreach (EventPartner::query()->whereIn('company_id', $companyIds)->get(['company_id', 'event_id']) as $partner) {
                $companyId = (int) $partner->company_id;
                if (isset($map[$companyId])) {
                    $map[$companyId][] = (int) $partner->event_id;
                }
            }
        } catch (\Throwable $e) {
        }

        return $this->eventsForMap($map);
    }

    /**
     * @param  array<int, list<int>>  $map
     * @return array<int, Collection<int, Event>>
     */
    private function eventsForMap(array $map): array
    {
        $eventIds = collect($map)->flatten()->unique()->filter()->values()->all();
        $columns = ['id', 'title', 'slug', 'status', 'starts_at'];
        if (Schema::hasColumn('events', 'country')) {
            $columns[] = 'country';
        }
        $events = $eventIds === []
            ? collect()
            : Event::query()->whereIn('id', $eventIds)->orderByDesc('starts_at')->get($columns)->keyBy('id');

        $result = [];
        foreach ($map as $id => $ids) {
            $result[$id] = collect(array_unique($ids))
                ->map(fn ($eventId) => $events->get($eventId))
                ->filter()
                ->values();
        }

        return $result;
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return list<string>
     */
    private function speakerCountries(EventSpeaker $speaker, Collection $events): array
    {
        $countries = [];
        if (Schema::hasColumn('event_speakers', 'country')) {
            $country = trim((string) ($speaker->country ?? ''));
            $this->addCountry($countries, $country !== '' ? $country : 'United Arab Emirates');
        }

        return array_values($countries);
    }

    /**
     * @param  array<int, array{id:int,title:string,starts_at:string}>  $events
     * @return list<array{id:int,title:string,starts_at:string}>
     */
    private function latestEventsFirst(array $events): array
    {
        uasort($events, function ($a, $b) {
            $left = (string) ($a['starts_at'] ?? '');
            $right = (string) ($b['starts_at'] ?? '');
            if ($left === $right) {
                return strcasecmp((string) $b['title'], (string) $a['title']);
            }
            if ($left === '') {
                return 1;
            }
            if ($right === '') {
                return -1;
            }

            return strcmp($right, $left);
        });

        return array_values($events);
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return list<string>
     */
    private function companyCountries(EventCompany $company, Collection $events): array
    {
        $countries = [];
        if (Schema::hasColumn('event_companies', 'country')) {
            $this->addCountry($countries, (string) ($company->country ?? ''));
        }
        foreach ($events as $event) {
            $this->addCountry($countries, (string) ($event->country ?? ''));
        }

        return array_values($countries);
    }

    /**
     * @param  array<string, string>  $countries
     */
    /**
     * @param  list<string>  $countries
     * @return list<array{name:string,iso:string,url:string}>
     */
    private function countryFlags(array $countries): array
    {
        $flags = [];
        foreach ($countries as $country) {
            $iso = $this->countryIso((string) $country);
            if ($iso === '') {
                continue;
            }
            $flags[] = [
                'name' => (string) $country,
                'iso' => $iso,
                'url' => 'https://flagcdn.com/w80/' . $iso . '.png',
            ];
        }

        return $flags;
    }

    private function countryIso(string $country): string
    {
        $country = trim($country);
        if ($country === '') {
            return '';
        }

        $aliases = [
            'uae' => 'ae',
            'united arab emirates (uae)' => 'ae',
            'uk' => 'gb',
            'united kingdom' => 'gb',
            'usa' => 'us',
            'united states' => 'us',
            'united states of america' => 'us',
        ];
        $key = mb_strtolower($country);
        if (isset($aliases[$key])) {
            return $aliases[$key];
        }

        $iso = $this->countryIsoMap()[$key] ?? '';

        return preg_match('/^[a-z]{2}$/', $iso) ? $iso : '';
    }

    /**
     * @return array<string, string>
     */
    private function countryIsoMap(): array
    {
        if (is_array($this->countryIsoMap)) {
            return $this->countryIsoMap;
        }

        $this->countryIsoMap = [];
        try {
            foreach (Country::query()->get(['name', 'iso_code']) as $row) {
                $name = mb_strtolower(trim((string) $row->name));
                $iso = strtolower(trim((string) $row->iso_code));
                if ($name !== '' && preg_match('/^[a-z]{2}$/', $iso)) {
                    $this->countryIsoMap[$name] = $iso;
                }
            }
        } catch (\Throwable $e) {
            $this->countryIsoMap = [];
        }

        return $this->countryIsoMap;
    }

    private function addCountry(array &$countries, string $country): void
    {
        $country = trim($country);
        if ($country === '') {
            return;
        }
        if (function_exists('activity_country_display_name')) {
            $country = trim((string) (activity_country_display_name($country) ?: $country));
        }
        if ($country !== '') {
            $countries[$country] = $country;
        }
    }
}
