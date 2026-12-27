<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTopic;
use App\Services\EventSetupService;
use App\Services\PathSectionSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        try {
            app(PathSectionSetupService::class)->ensureDefaults();
        } catch (\Throwable $e) {
            // ignore
        }
    }

    public function index(Request $request)
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $typeFilter = trim((string) $request->query('type', ''));
        $topicFilter = trim((string) $request->query('topic', ''));
        $locationFilter = trim((string) $request->query('location', ''));
        $applyFilter = trim((string) $request->query('apply', ''));
        $with = ['topics'];
        if (function_exists('ensure_seo_event_id_column_exists') && ensure_seo_event_id_column_exists()) {
            $with[] = 'seo';
        }
        $query = Event::query()->with($with)->orderByDesc('starts_at')->orderByDesc('id');
        if (in_array($status, ['draft', 'published', 'archived'], true)) {
            $query->where('status', $status);
        }
        if ($typeFilter !== '') {
            $query->where('event_type', $typeFilter);
        }
        if ($topicFilter !== '' && ctype_digit($topicFilter)) {
            $query->whereHas('topics', function ($topics) use ($topicFilter) {
                $topics->where('event_topics.id', (int) $topicFilter);
            });
        }
        if ($locationFilter !== '') {
            $query->where(function ($inner) use ($locationFilter) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $locationFilter) . '%';
                foreach (['city', 'country', 'venue'] as $column) {
                    if (Schema::hasColumn('events', $column)) {
                        $inner->orWhere($column, 'like', $like);
                    }
                }
                if (strcasecmp($locationFilter, 'Online') === 0 || strcasecmp($locationFilter, 'Online Conference') === 0) {
                    $inner->orWhere('event_type', 'online_conference');
                }
            });
        }
        if ($applyFilter !== '' && in_array($applyFilter, \App\Models\EventApplication::TYPES, true) && $applyFilter !== 'special') {
            $column = 'allow_apply_' . $applyFilter;
            if (Schema::hasColumn('events', $column)) {
                $query->where($column, true);
            }
            if (Schema::hasColumn('events', 'registrations_enabled')) {
                $query->where('registrations_enabled', true);
            }
        }
        if ($search !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where(function ($inner) use ($search, $like) {
                $inner->where('title', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhere('event_type', 'like', $like);
                if (ctype_digit($search)) {
                    $inner->orWhere('id', (int) $search);
                }
                foreach (['city', 'country', 'venue', 'venue_address'] as $column) {
                    if (Schema::hasColumn('events', $column)) {
                        $inner->orWhere($column, 'like', $like);
                    }
                }
                $matchedTypes = [];
                foreach (Event::typeRecords() as $slug => $record) {
                    $name = (string) ($record['name'] ?? '');
                    if ($name !== '' && stripos($name, $search) !== false) {
                        $matchedTypes[] = $slug;
                    }
                }
                foreach (Event::TYPES as $slug => $label) {
                    if (stripos((string) $label, $search) !== false) {
                        $matchedTypes[] = $slug;
                    }
                }
                $matchedTypes = array_values(array_unique($matchedTypes));
                if ($matchedTypes !== []) {
                    $inner->orWhereIn('event_type', $matchedTypes);
                }
                $inner->orWhereHas('topics', function ($topics) use ($like) {
                    $topics->where('name', 'like', $like);
                });
            });
        }
        $rows = $query->paginate(30)->withQueryString();
        $analyzer = app(\App\Services\SeoAnalyzerService::class);
        $rows->getCollection()->each(function (Event $row) use ($analyzer) {
            $seo = $row->seoPreviewRecord();
            $row->seo_analysis = $analyzer->analyzeForTables($seo);
            $row->seo_record = $seo;
        });

        $typeOptions = [];
        foreach (Event::typeRecords() as $slug => $record) {
            $typeOptions[$slug] = (string) ($record['name'] ?? $slug);
        }
        foreach (Event::TYPES as $slug => $label) {
            if (! isset($typeOptions[$slug])) {
                $typeOptions[$slug] = (string) $label;
            }
        }
        $topicOptions = EventTopic::query()->orderBy('name')->get(['id', 'name']);
        $locationOptions = Event::query()
            ->orderBy('city')
            ->orderBy('country')
            ->get()
            ->map(fn (Event $event) => $event->locationLabel())
            ->filter()
            ->unique()
            ->values();

        return view('admin.events.index', compact(
            'rows',
            'status',
            'search',
            'typeFilter',
            'topicFilter',
            'locationFilter',
            'applyFilter',
            'typeOptions',
            'topicOptions',
            'locationOptions'
        ));
    }

    public function create()
    {
        return view('admin.events.form', [
            'row' => new Event([
                'status' => 'published',
                'event_type' => 'physical_conference',
                'location_type' => 'venue',
                'timezone' => config('app.timezone'),
                'show_speakers' => true,
                'show_agenda' => true,
                'registrations_enabled' => true,
                'allow_apply_attend' => true,
                'allow_apply_speak' => true,
                'allow_apply_sponsor' => true,
                'allow_apply_exhibit' => true,
                'allow_apply_award' => false,
                'attend_currency' => 'AED',
                'attend_amount' => 0,
                'award_currency' => 'AED',
                'award_amount' => 0,
            ]),
            'topics' => $this->topicOptions(),
            'selectedTopicIds' => old('topic_ids', []),
            'memberChoices' => $this->memberChoices(),
            'contactSpeakerChoices' => $this->speakerChoices(),
            'membershipTypes' => $this->membershipTypeChoices(),
            'ticketTypes' => $this->ticketTypeChoices(),
        ]);
    }

    public function store(Request $request)
    {
        Event::ensureFeatureColumns();
        EventTopic::ensureTable();
        $data = $this->validated($request);
        $topicIds = $this->validatedTopicIds($request);
        $data['slug'] = Event::uniqueSlug($data['title']);
        $data['banner_image'] = $this->resolveBannerImage($request, null, $data['banner_image'] ?? null);
        $row = Event::query()->create($data);
        $this->syncTopics($row, $topicIds);

        return redirect()
            ->route('admin.events.edit', $row->id)
            ->with('success', 'Event created. Add the agenda and choose speakers for each time slot.');
    }

    public function seo(string $id)
    {
        Event::ensureFeatureColumns();
        $row = Event::query()->findOrFail($id);
        $seo = $row->ensureSeoRecord();
        if (! $seo) {
            return redirect()
                ->route('admin.events.edit', $row->id)
                ->with('success', 'SEO storage is not ready yet. Try again after the next page load.');
        }

        return redirect()->route('courses-pages-seo.edit', $seo->id);
    }

    public function edit(string $id)
    {
        \App\Models\EventPartner::ensureTable();
        if (class_exists(\App\Models\EventCompany::class)) {
            \App\Models\EventCompany::ensureTable();
        }
        $with = [
            'speakers',
            'partners',
            'agendaSessions',
            'topics',
            'packages',
            'applications' => fn ($q) => $q->with(['user', 'package'])->orderByDesc('id'),
        ];
        $row = Event::query()->with($with)->findOrFail($id);

        return view('admin.events.form', [
            'row' => $row,
            'topics' => $this->topicOptions(),
            'selectedTopicIds' => old('topic_ids', $row->topics->pluck('id')->all()),
            'speakerChoices' => \App\Models\EventSpeaker::choicesForEvent((int) $row->id),
            'memberChoices' => $this->memberChoices(),
            'contactSpeakerChoices' => $this->speakerChoices(),
            'membershipTypes' => $this->membershipTypeChoices(),
            'ticketTypes' => $this->ticketTypeChoices(),
        ]);
    }

    public function agenda(string $id)
    {
        $row = Event::query()->with(['agendaSessions'])->findOrFail($id);

        return view('admin.events.agenda', [
            'row' => $row,
            'speakerChoices' => \App\Models\EventSpeaker::choicesForEvent((int) $row->id),
        ]);
    }

    public function gallery(string $id)
    {
        $with = ['galleryItems'];
        if (Schema::hasTable('event_gallery_sections')) {
            $with[] = 'gallerySections.items';
            if (Schema::hasColumn('event_gallery_items', 'speaker_id')) {
                $with[] = 'gallerySections.items.speaker';
                $with[] = 'gallerySections.items.member';
            }
        }
        $row = Event::query()->with($with)->findOrFail($id);

        return view('admin.events.gallery', [
            'row' => $row,
            'speakerChoices' => \App\Models\EventSpeaker::choicesForEvent((int) $row->id),
            'memberChoices' => $this->memberChoices(),
        ]);
    }

    public function livestreams(string $id)
    {
        \App\Models\EventLivestream::ensureTable();
        $row = Event::query()->with(['livestreams'])->findOrFail($id);

        return view('admin.events.livestreams', [
            'row' => $row,
        ]);
    }

    public function update(Request $request, string $id)
    {
        Event::ensureFeatureColumns();
        EventTopic::ensureTable();
        $row = Event::query()->findOrFail($id);
        $data = $this->validated($request, $row);
        $topicIds = $this->validatedTopicIds($request);
        $data['slug'] = Event::uniqueSlug($data['title'], (int) $row->id);
        $data['banner_image'] = $this->resolveBannerImage($request, $row->banner_image, $data['banner_image'] ?? null);
        $row->fill($data)->save();
        $this->syncTopics($row, $topicIds);

        return back()->with('success', 'Event saved.');
    }

    public function copy(string $id)
    {
        Event::ensureFeatureColumns();
        EventTopic::ensureTable();
        $copyWith = ['topics', 'packages', 'partners', 'speakers', 'agendaSessions', 'galleryItems', 'livestreams'];
        if (Schema::hasTable('event_gallery_sections')) {
            $copyWith[] = 'gallerySections';
        }
        $source = Event::query()->with($copyWith)->findOrFail($id);
        $copy = $source->replicate();
        $copy->title = trim((string) $source->title) . ' (copy)';
        $copy->slug = Event::uniqueSlug($copy->title);
        $copy->status = 'draft';
        $copy->save();

        if (Schema::hasTable('event_topic_event')) {
            $copy->topics()->sync($source->topics->pluck('id')->all());
        }

        foreach ($source->packages as $package) {
            $packageCopy = $package->replicate();
            $packageCopy->event_id = $copy->id;
            $packageCopy->save();
        }
        foreach ($source->partners as $partner) {
            $partnerCopy = $partner->replicate();
            $partnerCopy->event_id = $copy->id;
            $partnerCopy->save();
        }
        foreach ($source->agendaSessions as $session) {
            $sessionCopy = $session->replicate();
            $sessionCopy->event_id = $copy->id;
            $sessionCopy->speaker_ids = $session->speakerIdList();
            if (\Illuminate\Support\Facades\Schema::hasColumn('event_agenda_sessions', 'speaker_roles')) {
                $sessionCopy->speaker_roles = $session->speakerRoleMap();
            }
            $sessionCopy->save();
        }
        $sectionMap = [];
        if (Schema::hasTable('event_gallery_sections')) {
            foreach ($source->gallerySections as $section) {
                $sectionCopy = $section->replicate();
                $sectionCopy->event_id = $copy->id;
                $sectionCopy->save();
                $sectionMap[(int) $section->id] = (int) $sectionCopy->id;
            }
        }
        foreach ($source->galleryItems as $item) {
            $itemCopy = $item->replicate();
            $itemCopy->event_id = $copy->id;
            if (Schema::hasColumn('event_gallery_items', 'section_id') && $item->section_id) {
                $itemCopy->section_id = $sectionMap[(int) $item->section_id] ?? null;
            }
            $itemCopy->save();
        }
        if (Schema::hasTable('event_livestreams')) {
            foreach ($source->livestreams as $stream) {
                $streamCopy = $stream->replicate();
                $streamCopy->event_id = $copy->id;
                $streamCopy->save();
            }
        }
        $sourceSeo = $source->seoRecord();
        if ($sourceSeo && function_exists('ensure_seo_event_id_column_exists') && ensure_seo_event_id_column_exists()) {
            $seoCopy = $sourceSeo->replicate();
            $seoCopy->event_id = $copy->id;
            $seoCopy->page_id = null;
            $seoCopy->course_id = null;
            $seoCopy->save();
        }

        return redirect()
            ->route('admin.events.edit', $copy->id)
            ->with('success', 'Event copied as a draft. Agenda uses the existing speaker list. Update the title, dates, and SEO, then publish.');
    }

    public function destroy(string $id)
    {
        $row = Event::query()->findOrFail($id);
        $row->speakers()->delete();
        if (Schema::hasTable('event_partners')) {
            $row->partners()->delete();
        }
        $row->agendaSessions()->delete();
        $row->applications()->delete();
        $row->packages()->delete();
        $row->galleryItems()->delete();
        if (Schema::hasTable('event_gallery_sections')) {
            $row->gallerySections()->delete();
        }
        if (Schema::hasTable('event_livestreams')) {
            $row->livestreams()->delete();
        }
        if (Schema::hasTable('event_topic_event')) {
            $row->topics()->detach();
        }
        $row->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted.');
    }

    private function validated(Request $request, ?Event $existing = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:220',
            'subtitle' => 'nullable|string|max:255',
            'summary' => 'nullable|string',
            'body' => 'nullable|string',
            'status' => 'required|in:draft,published,archived',
            'event_type' => 'required|in:' . implode(',', array_keys(Event::typeOptions(false) ?: Event::TYPES)),
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
            'timezone' => 'nullable|timezone',
            'venue' => 'nullable|string|max:255',
            'venue_address' => 'nullable|string|max:500',
            'venue_map_url' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
            'banner_image' => 'nullable|string|max:255',
            'cpd_credits' => 'nullable|string|max:120',
            'featured_image' => function_exists('lms_image_upload_rule') ? lms_image_upload_rule('nullable', false) : 'nullable|image|max:5120',
            'remove_featured_image' => 'nullable|boolean',
            'registration_open_at' => 'nullable|date',
            'registration_close_at' => 'nullable|date',
            'capacity' => 'nullable|integer|min:1',
            'attend_currency' => Event::currencyRule(),
            'attend_amount' => 'nullable|numeric|min:0',
            'award_currency' => Event::currencyRule(),
            'award_amount' => 'nullable|numeric|min:0',
            'apply_rules' => 'nullable|array',
            'special_tickets_enabled' => 'nullable|boolean',
            'special_tickets' => 'nullable|array',
            'contact_name' => 'nullable|string|max:180',
            'contact_email' => 'nullable|email|max:180',
            'contact_phone' => 'nullable|string|max:80',
            'contact_whatsapp' => 'nullable|string|max:80',
            'contact_notes' => 'nullable|string|max:2000',
            'contact_member_ids' => 'nullable|array',
            'contact_member_ids.*' => 'integer',
            'contact_speaker_ids' => 'nullable|array',
            'contact_speaker_ids.*' => 'integer',
        ]);

        unset($data['featured_image'], $data['remove_featured_image']);

        $data['location_type'] = Event::locationModeForType($data['event_type']) === 'online' ? 'online' : 'venue';
        $data['attend_currency'] = $data['attend_currency'] ?? 'AED';
        $data['attend_amount'] = (float) ($data['attend_amount'] ?? 0);
        $data['award_currency'] = $data['award_currency'] ?? 'AED';
        $data['award_amount'] = (float) ($data['award_amount'] ?? 0);
        $data['show_speakers'] = $request->boolean('show_speakers');
        $data['show_agenda'] = $request->boolean('show_agenda');
        $data['show_gallery'] = $request->boolean('show_gallery');
        $registrationsEnabled = $request->boolean('registrations_enabled');
        $data['registrations_enabled'] = $registrationsEnabled;
        $keepRegistrationDetails = $existing && ! $registrationsEnabled;
        if ($keepRegistrationDetails) {
            $data['allow_apply_attend'] = (bool) $existing->allow_apply_attend;
            $data['allow_apply_speak'] = (bool) $existing->allow_apply_speak;
            $data['allow_apply_sponsor'] = (bool) $existing->allow_apply_sponsor;
            $data['allow_apply_exhibit'] = (bool) $existing->allow_apply_exhibit;
            $data['allow_apply_award'] = (bool) $existing->allow_apply_award;
            $data['attend_currency'] = $existing->attend_currency ?: $data['attend_currency'];
            $data['attend_amount'] = (float) ($existing->attend_amount ?? 0);
            $data['award_currency'] = $existing->award_currency ?: $data['award_currency'];
            $data['award_amount'] = (float) ($existing->award_amount ?? 0);
        } else {
            $data['allow_apply_attend'] = $request->boolean('allow_apply_attend');
            $data['allow_apply_speak'] = $request->boolean('allow_apply_speak');
            $data['allow_apply_sponsor'] = $request->boolean('allow_apply_sponsor');
            $data['allow_apply_exhibit'] = $request->boolean('allow_apply_exhibit');
            $data['allow_apply_award'] = $request->boolean('allow_apply_award');
        }
        foreach (['contact_name', 'contact_email', 'contact_phone', 'contact_whatsapp', 'contact_notes'] as $contactField) {
            if (array_key_exists($contactField, $data)) {
                $data[$contactField] = trim((string) ($data[$contactField] ?? '')) ?: null;
            }
        }

        Event::ensureFeatureColumns();
        if (! Schema::hasColumn('events', 'registrations_enabled')) {
            unset($data['registrations_enabled']);
        }
        if (! Schema::hasColumn('events', 'contact_member_ids')) {
            unset($data['contact_member_ids']);
        } else {
            $ids = array_values(array_unique(array_map('intval', $data['contact_member_ids'] ?? [])));
            $allowed = $this->memberChoices()->pluck('id')->map(fn ($id) => (int) $id)->all();
            $data['contact_member_ids'] = array_values(array_intersect($ids, $allowed));
        }

        if (! Schema::hasColumn('events', 'contact_speaker_ids')) {
            unset($data['contact_speaker_ids']);
        } else {
            $ids = array_values(array_unique(array_map('intval', $data['contact_speaker_ids'] ?? [])));
            $allowed = $this->speakerChoices()->pluck('id')->map(fn ($id) => (int) $id)->all();
            $data['contact_speaker_ids'] = array_values(array_intersect($ids, $allowed));
        }

        unset($data['apply_rules']);
        if ($keepRegistrationDetails) {
            unset($data['membership_apply_rules'], $data['special_tickets'], $data['special_tickets_enabled']);
        } else {
            $rules = $this->membershipApplyRulesFromRequest($request, $data);
            if (isset($rules['attend']['fee_mode']) && $rules['attend']['fee_mode'] === 'fixed') {
                $data['attend_currency'] = $rules['attend']['fixed_currency'];
                $data['attend_amount'] = $rules['attend']['fixed_amount'];
            }
            if (isset($rules['award']['fee_mode']) && $rules['award']['fee_mode'] === 'fixed') {
                $data['award_currency'] = $rules['award']['fixed_currency'];
                $data['award_amount'] = $rules['award']['fixed_amount'];
            }

            if (! Schema::hasColumn('events', 'membership_apply_rules')) {
                unset($data['membership_apply_rules']);
            } else {
                $data['membership_apply_rules'] = $rules;
            }

            unset($data['special_tickets_enabled'], $data['special_tickets']);
            if (! Schema::hasColumn('events', 'special_tickets')) {
                unset($data['special_tickets']);
            } else {
                $data['special_tickets'] = $this->specialTicketsFromRequest($request);
            }
        }

        $eventTimezone = $data['timezone'] ?? config('app.timezone');
        foreach (['starts_at', 'ends_at', 'registration_open_at', 'registration_close_at'] as $dateField) {
            if (array_key_exists($dateField, $data)) {
                $data[$dateField] = Event::storageDatetimeFromEventLocal($data[$dateField] ?? null, $eventTimezone);
            }
        }
        if ($registrationsEnabled && ! empty($data['starts_at']) && ! empty($data['registration_close_at'])
            && $data['registration_close_at'] >= $data['starts_at']) {
            throw ValidationException::withMessages([
                'registration_close_at' => 'Registration close time must be earlier than the event start time.',
            ]);
        }
        if ($registrationsEnabled && ! empty($data['registration_open_at']) && ! empty($data['registration_close_at'])
            && $data['registration_open_at'] >= $data['registration_close_at']) {
            throw ValidationException::withMessages([
                'registration_open_at' => 'Registration open date must be earlier than the registration close time.',
            ]);
        }

        foreach (['seo_title', 'meta_description', 'focus_keyword', 'keywords', 'thumbnail_alt', 'robots_index', 'robots_follow'] as $seoField) {
            unset($data[$seoField]);
        }

        return $data;
    }

    private function specialTicketsFromRequest(Request $request): array
    {
        if (! $request->boolean('special_tickets_enabled')) {
            return ['enabled' => false, 'items' => []];
        }

        $input = $request->input('special_tickets', []);
        if (! is_array($input)) {
            $input = [];
        }

        $allowedIds = $this->ticketTypeChoices()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $items = [];
        foreach ($input as $ticketTypeId => $row) {
            $ticketTypeId = (int) $ticketTypeId;
            if ($ticketTypeId <= 0 || ! in_array($ticketTypeId, $allowedIds, true) || ! is_array($row) || empty($row['selected'])) {
                continue;
            }
            $currency = strtoupper((string) ($row['currency'] ?? 'AED')) ?: 'AED';
            if (! in_array($currency, Event::CURRENCIES, true)) {
                $currency = 'AED';
            }
            $items[] = [
                'ticket_type_id' => $ticketTypeId,
                'currency' => $currency,
                'amount' => max(0, (float) ($row['amount'] ?? 0)),
            ];
        }

        return [
            'enabled' => $items !== [],
            'items' => $items,
        ];
    }

    private function membershipApplyRulesFromRequest(Request $request, array $data): array
    {
        $input = $request->input('apply_rules', []);
        if (! is_array($input)) {
            $input = [];
        }

        $typeIds = $this->membershipTypeChoices()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $rules = [];
        foreach (['attend', 'speak', 'award'] as $applyType) {
            $row = is_array($input[$applyType] ?? null) ? $input[$applyType] : [];
            $feeMode = (($row['fee_mode'] ?? 'fixed') === 'membership') ? 'membership' : 'fixed';
            $allowMode = (($row['allow_mode'] ?? 'all') === 'selected') ? 'selected' : 'all';
            $legacyCurrency = $applyType === 'award'
                ? ($data['award_currency'] ?? 'AED')
                : ($data['attend_currency'] ?? 'AED');
            $legacyAmount = $applyType === 'award'
                ? (float) ($data['award_amount'] ?? 0)
                : ($applyType === 'attend' ? (float) ($data['attend_amount'] ?? 0) : 0.0);
            $fixedCurrency = strtoupper((string) ($row['fixed_currency'] ?? $legacyCurrency));
            if (! in_array($fixedCurrency, Event::CURRENCIES, true)) {
                $fixedCurrency = 'AED';
            }
            $fixedAmount = max(0, (float) ($row['fixed_amount'] ?? $legacyAmount));
            $types = [];
            foreach ($typeIds as $typeId) {
                $typeRow = is_array($row['types'][$typeId] ?? null) ? $row['types'][$typeId] : [];
                $currency = strtoupper((string) ($typeRow['currency'] ?? $fixedCurrency));
                if (! in_array($currency, Event::CURRENCIES, true)) {
                    $currency = $fixedCurrency;
                }
                $allowed = $allowMode === 'all' ? true : ! empty($typeRow['allowed']);
                $types[(string) $typeId] = [
                    'allowed' => $allowed,
                    'currency' => $currency,
                    'amount' => max(0, (float) ($typeRow['amount'] ?? 0)),
                ];
            }
            $rules[$applyType] = [
                'fee_mode' => $feeMode,
                'allow_mode' => $allowMode,
                'fixed_currency' => $fixedCurrency,
                'fixed_amount' => $fixedAmount,
                'types' => $types,
            ];
        }

        return $rules;
    }

    private function ticketTypeChoices()
    {
        try {
            \App\Models\EventTicketType::ensureTable();

            return \App\Models\EventTicketType::query()
                ->orderBy('name')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    private function membershipTypeChoices()
    {
        try {
            \App\Models\EventMembershipType::ensureTable();
            if (\App\Models\EventMembershipType::query()->count() === 0) {
                \App\Models\EventMembershipType::seedDefaults();
            }

            return \App\Models\EventMembershipType::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    private function memberChoices()
    {
        $roles = function_exists('event_role_names') ? event_role_names() : ['event_member'];

        return \App\Models\User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'mobile_number']);
    }

    private function speakerChoices()
    {
        try {
            \App\Models\EventSpeaker::ensureTable();

            return \App\Models\EventSpeaker::query()
                ->with('user')
                ->orderBy('name')
                ->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    private function resolveBannerImage(Request $request, ?string $current, ?string $pathInput): ?string
    {
        if ($request->boolean('remove_featured_image') && ! $request->hasFile('featured_image')) {
            return null;
        }

        if ($request->hasFile('featured_image')) {
            $file = $request->file('featured_image');
            $name = 'event-featured-' . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $dir = public_path('images/events');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $dir, $name);
            } else {
                $file->move($dir, $name);
            }

            return 'images/events/' . $name;
        }

        $path = trim((string) $pathInput);

        return $path !== '' ? $path : ($current ?: null);
    }

    /**
     * @return list<int>
     */
    private function validatedTopicIds(Request $request): array
    {
        $data = $request->validate([
            'topic_ids' => 'nullable|array',
            'topic_ids.*' => 'integer|exists:event_topics,id',
        ]);

        return array_values(array_unique(array_map('intval', $data['topic_ids'] ?? [])));
    }

    /**
     * @param list<int> $topicIds
     */
    private function syncTopics(Event $row, array $topicIds): void
    {
        if (! Schema::hasTable('event_topic_event')) {
            return;
        }
        $row->topics()->sync($topicIds);
    }

    private function topicOptions()
    {
        EventTopic::ensureTable();

        return EventTopic::query()->orderBy('sort_order')->orderBy('name')->get();
    }
}
