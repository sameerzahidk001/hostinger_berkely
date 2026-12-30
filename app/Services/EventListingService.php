<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventTopic;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;

class EventListingService
{
    /**
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public function resolveFilters(Request $request, array $defaults = []): array
    {
        $scope = strtolower(trim((string) ($defaults['event_scope'] ?? 'upcoming')));
        if (! in_array($scope, ['all', 'upcoming', 'past'], true)) {
            $scope = 'upcoming';
        }

        $showTabs = $this->flag($defaults, 'show_tabs', $scope === 'all');
        $showFilters = $this->flag($defaults, 'show_filters', true);

        $tab = $scope;
        if ($showTabs || $scope === 'all') {
            $requestedTab = strtolower(trim((string) $request->query('tab', '')));
            if (in_array($requestedTab, ['all', 'upcoming', 'past'], true)) {
                $tab = $requestedTab;
            } elseif ($request->routeIs('events.past')) {
                $tab = 'past';
            } elseif ($request->routeIs('events.upcoming')) {
                $tab = 'upcoming';
            }
        }

        $allowedTypes = $this->selectedValues($defaults, 'default_types', 'default_type');
        $allowedTopics = $this->selectedValues($defaults, 'default_topics', 'default_topic');
        $lockedType = count($allowedTypes) === 1 ? $allowedTypes[0] : '';
        $lockedTopic = count($allowedTopics) === 1 ? $allowedTopics[0] : '';
        $lockedLocation = trim((string) ($defaults['default_location'] ?? ''));
        $lockedYear = trim((string) ($defaults['default_year'] ?? 'all')) ?: 'all';
        $lockedFrom = trim((string) ($defaults['default_from'] ?? ''));
        $lockedTo = trim((string) ($defaults['default_to'] ?? ''));

        $showTypeFilter = $this->flag($defaults, 'show_type_filter', $showFilters);
        $showTopicFilter = $this->flag($defaults, 'show_topic_filter', $showFilters);
        $typeFilter = ($showTypeFilter || $request->query->has('type'))
            ? trim((string) $request->query('type', $lockedType))
            : $lockedType;
        $topicSlug = ($showTopicFilter || $request->query->has('topic'))
            ? trim((string) $request->query('topic', $lockedTopic))
            : $lockedTopic;
        if ($typeFilter !== '' && $allowedTypes !== [] && ! in_array($typeFilter, $allowedTypes, true)) {
            $typeFilter = $lockedType;
        }
        if ($topicSlug !== '' && $allowedTopics !== [] && ! in_array($topicSlug, $allowedTopics, true)) {
            $topicSlug = $lockedTopic;
        }
        $location = ($showFilters || $request->query->has('location'))
            ? trim((string) $request->query('location', $lockedLocation))
            : $lockedLocation;
        $yearMode = ($showFilters || $request->query->has('year'))
            ? trim((string) $request->query('year', $lockedYear))
            : $lockedYear;
        $from = $this->normalizeDate(
            ($showFilters || $request->query->has('from'))
                ? ($request->query('from', $lockedFrom) ?: $lockedFrom)
                : $lockedFrom
        );
        $to = $this->normalizeDate(
            ($showFilters || $request->query->has('to'))
                ? ($request->query('to', $lockedTo) ?: $lockedTo)
                : $lockedTo
        );
        $feeFilter = ($showFilters || $request->query->has('fee'))
            ? strtolower(trim((string) $request->query('fee', $defaults['default_fee'] ?? '')))
            : strtolower(trim((string) ($defaults['default_fee'] ?? '')));
        if (! in_array($feeFilter, ['paid', 'free'], true)) {
            $feeFilter = '';
        }

        if (! in_array($yearMode, ['all', 'last', 'this', 'next', 'custom'], true)) {
            $yearMode = 'all';
        }
        if ($from || $to) {
            $yearMode = 'custom';
        }

        $perPage = (int) ($defaults['per_page'] ?? 20);
        if ($perPage < 1) {
            $perPage = 20;
        }
        if ($perPage > 48) {
            $perPage = 48;
        }

        return [
            'scope' => $scope,
            'tab' => $tab,
            'show_tabs' => $showTabs,
            'show_filters' => $showFilters,
            'show_type_filter' => $showTypeFilter,
            'show_topic_filter' => $showTopicFilter,
            'allowed_types' => $allowedTypes,
            'allowed_topics' => $allowedTopics,
            'type' => $typeFilter,
            'topic' => $topicSlug,
            'location' => $location,
            'year' => $yearMode,
            'from' => $from,
            'to' => $to,
            'fee' => $feeFilter,
            'per_page' => $perPage,
            'title' => trim((string) ($defaults['title'] ?? '')),
            'description' => (string) ($defaults['description'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $now = now();
        $tab = (string) ($filters['tab'] ?? 'upcoming');
        $query = Event::query()->with('topics')->where('status', 'published');

        if ($tab === 'past') {
            $query->where(function ($q) use ($now) {
                $q->whereNotNull('ends_at')->where('ends_at', '<', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNull('ends_at')->whereNotNull('starts_at')->where('starts_at', '<', $now);
                    });
            })->orderByDesc('starts_at');
        } elseif ($tab === 'upcoming') {
            $query->where(function ($q) use ($now) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '>=', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                    });
            })->orderBy('starts_at');
        } else {
            $query->orderByDesc('starts_at');
        }

        $allowedTypes = array_values(array_filter((array) ($filters['allowed_types'] ?? [])));
        $typeFilter = (string) ($filters['type'] ?? '');
        if ($typeFilter !== '' && array_key_exists($typeFilter, Event::typeOptions(false))) {
            $this->constrainEventTypes($query, [$typeFilter]);
        } elseif ($allowedTypes !== []) {
            $this->constrainEventTypes($query, $allowedTypes);
        }

        $allowedTopics = array_values(array_filter((array) ($filters['allowed_topics'] ?? [])));
        $topicSlug = trim((string) ($filters['topic'] ?? ''));
        if ($topicSlug !== '') {
            $query->whereHas('topics', fn ($q) => $q->where('event_topics.slug', $topicSlug));
        } elseif ($allowedTopics !== []) {
            $query->whereHas('topics', fn ($q) => $q->whereIn('event_topics.slug', $allowedTopics));
        }

        $location = trim((string) ($filters['location'] ?? ''));
        if ($location !== '') {
            $query->where(function ($q) use ($location) {
                $q->where('city', 'like', '%' . $location . '%')
                    ->orWhere('country', 'like', '%' . $location . '%')
                    ->orWhere('venue', 'like', '%' . $location . '%');
            });
        }

        $year = (int) $now->format('Y');
        $yearMode = (string) ($filters['year'] ?? 'all');
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        if ($yearMode === 'last') {
            $query->whereYear('starts_at', $year - 1);
        } elseif ($yearMode === 'this') {
            $query->where(function ($q) use ($year) {
                $q->whereNull('starts_at')
                    ->orWhereYear('starts_at', $year);
            });
        } elseif ($yearMode === 'next') {
            $query->whereYear('starts_at', $year + 1);
        }
        if ($from) {
            $query->whereDate('starts_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('starts_at', '<=', $to);
        }

        $feeFilter = (string) ($filters['fee'] ?? '');
        $perPage = (int) ($filters['per_page'] ?? 20);
        if (in_array($feeFilter, ['paid', 'free'], true)) {
            $matched = $query->get()->filter(function (Event $event) use ($feeFilter) {
                return $feeFilter === 'free' ? $event->isAttendFree() : ! $event->isAttendFree();
            })->values();
            $page = max(1, (int) request()->query('page', 1));

            return new Paginator(
                $matched->forPage($page, $perPage)->values(),
                $matched->count(),
                $perPage,
                $page,
                [
                    'path' => request()->url(),
                    'query' => request()->query(),
                ]
            );
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function topics(): Collection
    {
        try {
            EventTopic::ensureTable();
            $now = now();

            return EventTopic::query()
                ->where('is_active', true)
                ->withCount([
                    'publishedEvents as upcoming_events_count' => function ($q) use ($now) {
                        $q->where(function ($q2) use ($now) {
                            $q2->whereNull('starts_at')
                                ->orWhere('starts_at', '>=', $now)
                                ->orWhere(function ($q3) use ($now) {
                                    $q3->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                                });
                        });
                    },
                    'publishedEvents as past_events_count' => function ($q) use ($now) {
                        $q->where(function ($q2) use ($now) {
                            $q2->whereNotNull('ends_at')->where('ends_at', '<', $now)
                                ->orWhere(function ($q3) use ($now) {
                                    $q3->whereNull('ends_at')->whereNotNull('starts_at')->where('starts_at', '<', $now);
                                });
                        });
                    },
                ])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    private function normalizeDate($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return '';
    }

    /**
     * Match the type shown on the event card, including older rows with a blank event_type.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Event>  $query
     * @param  list<string>  $types
     */
    private function constrainEventTypes($query, array $types): void
    {
        $types = array_values(array_unique(array_filter(array_map(static fn ($type) => trim((string) $type), $types))));
        if ($types === []) {
            return;
        }

        $known = array_keys(Event::typeOptions(false));
        $hasLocationType = \Illuminate\Support\Facades\Schema::hasColumn('events', 'location_type');
        $query->where(function ($q) use ($types, $known, $hasLocationType) {
            $q->whereIn('event_type', $types);
            if (! $hasLocationType) {
                return;
            }
            foreach ($types as $type) {
                $online = Event::locationModeForType($type) === 'online';
                $q->orWhere(function ($inner) use ($known, $online) {
                    $inner->where(function ($empty) use ($known) {
                        $empty->whereNull('event_type')->orWhere('event_type', '');
                        if ($known !== []) {
                            $empty->orWhereNotIn('event_type', $known);
                        }
                    });
                    if ($online) {
                        $inner->where('location_type', 'online');
                    } else {
                        $inner->where(function ($loc) {
                            $loc->whereNull('location_type')->orWhere('location_type', '!=', 'online');
                        });
                    }
                });
            }
        });
    }

    private function selectedValues(array $defaults, string $listKey, string $singleKey): array
    {
        $raw = $defaults[$listKey] ?? null;
        if (is_string($raw) && $raw !== '') {
            $raw = preg_split('/\s*,\s*/', $raw) ?: [];
        }
        if (! is_array($raw) || $raw === []) {
            $single = trim((string) ($defaults[$singleKey] ?? ''));

            return $single !== '' ? [$single] : [];
        }

        return array_values(array_unique(array_filter(array_map(function ($value) {
            return trim((string) $value);
        }, $raw))));
    }

    private function flag(array $defaults, string $key, bool $default): bool
    {
        if (! array_key_exists($key, $defaults)) {
            return $default;
        }

        $value = $defaults[$key];
        if (is_bool($value)) {
            return $value;
        }

        return in_array((string) $value, ['1', 'true', 'on', 'yes'], true);
    }
}
