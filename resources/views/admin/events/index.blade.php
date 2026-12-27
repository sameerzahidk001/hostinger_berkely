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
    @endphp
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
        <p style="margin:0;">
            <a href="{{ route('admin.events.index', array_filter(['q' => $search !== '' ? $search : null])) }}">All</a> |
            <a href="{{ route('admin.events.index', array_filter(['status' => 'published', 'q' => $search !== '' ? $search : null])) }}">Published</a> |
            <a href="{{ route('admin.events.index', array_filter(['status' => 'draft', 'q' => $search !== '' ? $search : null])) }}">Draft</a> |
            <a href="{{ route('admin.events.index', array_filter(['status' => 'archived', 'q' => $search !== '' ? $search : null])) }}">Archived</a>
        </p>
        <form method="GET" action="{{ route('admin.events.index') }}" style="display:flex;gap:8px;align-items:center;">
            @if($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search title, ID, type, topic, location" style="min-width:280px;">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            @if($search !== '')
                <a href="{{ route('admin.events.index', array_filter(['status' => $status ?: null])) }}" class="btn btn-white btn-sm">Clear</a>
            @endif
        </form>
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
                    <th>Apply options</th>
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
                    <td>{{ $row->locationLabel() }}</td>
                    <td class="text-muted" style="font-size:12px;">
                        {{ collect($row->enabledApplyOptions())->keys()->map(fn ($k) => \App\Models\EventApplication::typeLabel($k))->implode(', ') ?: '—' }}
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
                <tr><td colspan="10" class="text-center text-muted">{{ ($search ?? '') !== '' ? 'No events match this search.' : 'No events yet. Click + Add event.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $rows->links() }}
    </div></div>
</div>
@endsection
