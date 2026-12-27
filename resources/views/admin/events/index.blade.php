@extends('admin.layout.app')
@section('title', 'Events')
@push('style')
    <style>
        .seo-score-pill {
            display: inline-block;
            min-width: 58px;
            text-align: center;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 4px;
            color: #fff;
        }
        .seo-score-pill.excellent { background: #1ab394; }
        .seo-score-pill.good { background: #f8ac59; }
        .seo-score-pill.poor { background: #ed5565; }
    </style>
@endpush
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Events</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li class="active"><strong>Events</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">+ Add event</a>
        <a href="{{ route('admin.events.topics.index') }}" class="btn btn-white btn-sm">Topics</a>
        <a href="{{ route('events.index') }}" class="btn btn-white btn-sm" target="_blank">Public /events</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @php
        $search = $search ?? '';
        $typeFilter = $typeFilter ?? '';
        $topicFilter = $topicFilter ?? '';
        $locationFilter = $locationFilter ?? '';
        $applyFilter = $applyFilter ?? '';
        $filterQuery = array_filter([
            'q' => $search !== '' ? $search : null,
            'type' => $typeFilter !== '' ? $typeFilter : null,
            'topic' => $topicFilter !== '' ? $topicFilter : null,
            'location' => $locationFilter !== '' ? $locationFilter : null,
            'apply' => $applyFilter !== '' ? $applyFilter : null,
        ]);
        $hasFilters = $search !== '' || $typeFilter !== '' || $topicFilter !== '' || $locationFilter !== '' || $applyFilter !== '' || $status !== '';
    @endphp
    <p style="margin:0 0 12px;">
        <a href="{{ route('admin.events.index', $filterQuery) }}">All</a> |
        <a href="{{ route('admin.events.index', $filterQuery + ['status' => 'published']) }}">Published</a> |
        <a href="{{ route('admin.events.index', $filterQuery + ['status' => 'draft']) }}">Draft</a> |
        <a href="{{ route('admin.events.index', $filterQuery + ['status' => 'archived']) }}">Archived</a>
    </p>
    <div class="ibox">
        <div class="ibox-title"><h5>Filters</h5></div>
        <div class="ibox-content">
            <form method="GET" action="{{ route('admin.events.index') }}" class="form-inline" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search ID, title, date, type, topic, location, status" style="min-width:280px;">
                <select name="type" class="form-control js-type-find" data-placeholder="Type to find type">
                    <option value="">All types</option>
                    @foreach(($typeOptions ?? []) as $typeSlug => $typeName)
                        <option value="{{ $typeSlug }}" @selected($typeFilter === (string) $typeSlug)>{{ $typeName }}</option>
                    @endforeach
                </select>
                <select name="topic" class="form-control js-type-find" data-placeholder="Type to find topic">
                    <option value="">All topics</option>
                    @foreach(($topicOptions ?? []) as $topic)
                        <option value="{{ $topic->id }}" @selected((string) $topicFilter === (string) $topic->id)>{{ $topic->name }}</option>
                    @endforeach
                </select>
                <select name="location" class="form-control js-type-find" data-placeholder="Type to find location">
                    <option value="">All locations</option>
                    @foreach(($locationOptions ?? []) as $locationName)
                        <option value="{{ $locationName }}" @selected($locationFilter === (string) $locationName)>{{ $locationName }}</option>
                    @endforeach
                </select>
                <select name="apply" class="form-control js-type-find" data-placeholder="Type to find registration option">
                    <option value="">All registration options</option>
                    @foreach(\App\Models\EventApplication::TYPES as $applyKey)
                        @continue($applyKey === 'special')
                        <option value="{{ $applyKey }}" @selected($applyFilter === $applyKey)>{{ \App\Models\EventApplication::typeLabel($applyKey) }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-control js-type-find" data-placeholder="Type to find status">
                    <option value="">All statuses</option>
                    <option value="published" @selected($status === 'published')>Published</option>
                    <option value="draft" @selected($status === 'draft')>Draft</option>
                    <option value="archived" @selected($status === 'archived')>Archived</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Search</button>
                @if($hasFilters)
                    <a href="{{ route('admin.events.index') }}" class="btn btn-white btn-sm">Clear</a>
                @endif
            </form>
        </div>
    </div>
    <div class="ibox"><div class="ibox-content table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Dates</th>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Topics</th>
                    <th>Location</th>
                    <th>Registrations</th>
                    <th>Status</th>
                    <th>SEO</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row->id }}</td>
                    <td>{{ $row->dateRangeLabel() }}</td>
                    <td>{{ $row->title }}</td>
                    <td>{{ $row->eventTypeLabel() }}</td>
                    <td class="text-muted" style="font-size:12px;">{{ $row->topics->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td>{{ $row->isPhysical() ? $row->locationLabel() : '' }}</td>
                    <td class="text-muted" style="font-size:12px;">
                        @if(method_exists($row, 'registrationsEnabled') && ! $row->registrationsEnabled())
                            Off
                        @else
                            {{ collect($row->enabledApplyOptions())->keys()->map(fn ($k) => \App\Models\EventApplication::typeLabel($k))->implode(', ') ?: '—' }}
                        @endif
                    </td>
                    <td>{{ ucfirst($row->status) }}</td>
                    @php
                        $seoRecord = $row->seo_record ?? $row->seo ?? null;
                        $seoEditUrl = ($row->seo && $row->seo->id)
                            ? route('courses-pages-seo.edit', $row->seo->id)
                            : route('admin.events.seo', $row->id);
                    @endphp
                    @include('admin.seo.partials.list-seo-cell', [
                        'seo' => $seoRecord,
                        'analysis' => $row->seo_analysis ?? null,
                        'editUrl' => $seoEditUrl,
                        'createUrl' => route('admin.events.seo', $row->id),
                    ])
                    <td>
                        <a href="{{ route('admin.events.edit', $row->id) }}">Edit</a>
                        ·
                        <form method="POST" action="{{ route('admin.events.copy', $row->id) }}" style="display:inline;" onsubmit="return confirm('Copy this event with its options, agenda, and SEO as a draft? Speakers stay on the existing speaker list.');">
                            @csrf
                            <button type="submit" class="btn btn-link btn-xs" style="padding:0;vertical-align:baseline;">Copy</button>
                        </form>
                        @if($row->status === 'published')
                            · <a href="{{ route('events.show', $row->slug) }}" target="_blank">View</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted">{{ !empty($hasFilters) ? 'No events match this search.' : 'No events yet. Click + Add event.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $rows->links() }}
    </div></div>
</div>
@endsection
@include('admin.partials.type-find-selects')
